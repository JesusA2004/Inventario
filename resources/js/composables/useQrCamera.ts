import QrScanner from 'qr-scanner';
import QrScannerWorkerPath from 'qr-scanner/qr-scanner-worker.min.js?url';
import { computed, onBeforeUnmount, onMounted, ref, shallowRef } from 'vue';
import type { Ref } from 'vue';

QrScanner.WORKER_PATH = QrScannerWorkerPath;

/**
 * - idle: cámara apagada (aún no se pide o se liberó).
 * - requesting: esperando el permiso o el arranque del video.
 * - live: leyendo.
 * - frozen: imagen congelada tras una lectura; el flujo sigue abierto.
 * - denied: el usuario o el navegador negó el permiso.
 * - unavailable: el equipo no tiene cámara.
 * - insecure: la página no va por https, el navegador no entrega la cámara.
 * - error: la cámara existe pero no abrió (ocupada por otra app, etc.).
 */
export type QrCameraState =
    | 'idle'
    | 'requesting'
    | 'live'
    | 'frozen'
    | 'denied'
    | 'unavailable'
    | 'insecure'
    | 'error';

export type QrCameraNotice = { title: string; text: string; retry: string };

/** Qué decirle al usuario cuando la cámara no está leyendo. */
export const qrCameraNotices: Partial<Record<QrCameraState, QrCameraNotice>> = {
    idle: {
        title: 'Cámara en pausa',
        text: 'Se apagó para no gastar batería.',
        retry: 'Activar cámara',
    },
    denied: {
        title: 'Permiso de cámara denegado',
        text: 'Toca el candado junto a la dirección, permite la cámara y vuelve a intentar. En iPhone: Ajustes › Safari › Cámara.',
        retry: 'Volver a intentar',
    },
    unavailable: {
        title: 'Sin cámara',
        text: 'Este equipo no tiene cámara. Teclea el código de la etiqueta.',
        retry: 'Volver a buscar',
    },
    insecure: {
        title: 'Conexión no segura',
        text: 'La cámara sólo funciona con https. Teclea el código de la etiqueta.',
        retry: 'Volver a intentar',
    },
    error: {
        title: 'No se pudo abrir la cámara',
        text: 'Puede estar en uso por otra aplicación. Ciérrala y vuelve a intentar.',
        retry: 'Volver a intentar',
    },
};

type Options = {
    maxScansPerSecond?: number;
    /** Arranca al montar. */
    autoStart?: boolean;
    /** Tras este tiempo congelada, la cámara se libera sola. */
    releaseFrozenAfterMs?: number;
};

function classify(error: unknown): QrCameraState {
    const name =
        error instanceof Error
            ? error.name
            : typeof error === 'string'
              ? error
              : '';

    if (name === 'NotAllowedError' || name === 'SecurityError') {
        return 'denied';
    }

    if (
        name === 'NotFoundError' ||
        name === 'OverconstrainedError' ||
        /camera not found/i.test(name)
    ) {
        return 'unavailable';
    }

    return 'error';
}

/**
 * Cámara de lectura de QR: permisos, linterna, cambio de cámara y pausa.
 * Libera la cámara al salir de la página y al pasar a segundo plano.
 */
export function useQrCamera(
    video: Readonly<Ref<HTMLVideoElement | null>>,
    onDecode: (text: string) => void,
    options: Options = {},
) {
    const {
        maxScansPerSecond = 8,
        autoStart = true,
        releaseFrozenAfterMs = 45_000,
    } = options;

    const state = ref<QrCameraState>('idle');
    const hasFlash = ref(false);
    const flashOn = ref(false);
    const cameras = shallowRef<QrScanner.Camera[]>([]);
    const cameraId = ref<string | null>(null);

    let scanner: QrScanner | null = null;
    /** El usuario quiere la cámara encendida (para reanudar al volver). */
    let wanted = false;
    let frozenTimer: ReturnType<typeof setTimeout> | undefined;

    const isLive = computed(() => state.value === 'live');
    const canSwitch = computed(() => cameras.value.length > 1);
    const blocked = computed(() =>
        ['denied', 'unavailable', 'insecure', 'error'].includes(state.value),
    );

    async function refreshCapabilities() {
        if (!scanner) {
            return;
        }

        hasFlash.value = await scanner.hasFlash().catch(() => false);
        flashOn.value = hasFlash.value && scanner.isFlashOn();

        if (cameras.value.length === 0) {
            cameras.value = await QrScanner.listCameras(true).catch(() => []);
        }

        // Cuál de la lista es la que está abierta, para saber a cuál saltar.
        const stream = video.value?.srcObject;

        if (stream instanceof MediaStream) {
            cameraId.value =
                stream.getVideoTracks()[0]?.getSettings().deviceId ??
                cameraId.value;
        }
    }

    async function start() {
        wanted = true;
        clearTimeout(frozenTimer);

        if (state.value === 'requesting') {
            return;
        }

        if (!video.value) {
            return;
        }

        if (!window.isSecureContext || !navigator.mediaDevices?.getUserMedia) {
            state.value = 'insecure';

            return;
        }

        state.value = 'requesting';

        try {
            scanner ??= new QrScanner(
                video.value,
                (result) => {
                    if (state.value === 'live') {
                        onDecode(result.data);
                    }
                },
                {
                    preferredCamera: cameraId.value ?? 'environment',
                    maxScansPerSecond,
                    highlightScanRegion: false,
                    highlightCodeOutline: false,
                    returnDetailedScanResult: true,
                },
            );
            await scanner.start();

            // Pudo pasar a segundo plano o salir mientras se pedía el permiso.
            if (!wanted || document.hidden) {
                scanner.stop();
                state.value = 'idle';

                return;
            }

            state.value = 'live';
            void refreshCapabilities();
        } catch (error) {
            state.value = classify(error);
        }
    }

    /** Apaga la cámara y suelta el flujo de video. */
    function stop() {
        wanted = false;
        release();
    }

    function release() {
        clearTimeout(frozenTimer);
        scanner?.stop();
        flashOn.value = false;

        if (!blocked.value) {
            state.value = 'idle';
        }
    }

    /**
     * Congela la imagen sin soltar la cámara: reanudar es instantáneo.
     * Si se queda así mucho tiempo, la cámara se libera para no gastar batería.
     */
    function freeze() {
        if (state.value !== 'live' || !video.value) {
            return;
        }

        video.value.pause();
        state.value = 'frozen';
        clearTimeout(frozenTimer);
        frozenTimer = setTimeout(release, releaseFrozenAfterMs);
    }

    async function resume() {
        clearTimeout(frozenTimer);

        if (state.value === 'frozen' && video.value) {
            try {
                await video.value.play();
                state.value = 'live';

                return;
            } catch {
                release();
            }
        }

        if (state.value !== 'live' && !blocked.value) {
            await start();
        }
    }

    async function toggleFlash() {
        if (!scanner || !hasFlash.value) {
            return;
        }

        await scanner.toggleFlash().catch(() => undefined);
        flashOn.value = scanner.isFlashOn();
    }

    async function switchCamera() {
        if (!scanner || cameras.value.length < 2) {
            return;
        }

        const index = cameras.value.findIndex((c) => c.id === cameraId.value);
        const next = cameras.value[(index + 1) % cameras.value.length];

        try {
            await scanner.setCamera(next.id);
            cameraId.value = next.id;
            hasFlash.value = await scanner.hasFlash().catch(() => false);
            flashOn.value = hasFlash.value && scanner.isFlashOn();
        } catch {
            // Se queda con la cámara actual.
        }
    }

    function onVisibilityChange() {
        if (document.hidden) {
            // `wanted` se conserva: al volver, la cámara se reabre sola.
            if (state.value !== 'idle' && !blocked.value) {
                release();
            }
        } else if (wanted && state.value === 'idle') {
            void start();
        }
    }

    onMounted(() => {
        document.addEventListener('visibilitychange', onVisibilityChange);

        if (autoStart) {
            void start();
        }
    });

    onBeforeUnmount(() => {
        document.removeEventListener('visibilitychange', onVisibilityChange);
        wanted = false;
        clearTimeout(frozenTimer);
        scanner?.stop();
        scanner?.destroy();
        scanner = null;
    });

    return {
        state,
        isLive,
        blocked,
        hasFlash,
        flashOn,
        canSwitch,
        start,
        stop,
        freeze,
        resume,
        toggleFlash,
        switchCamera,
    };
}
