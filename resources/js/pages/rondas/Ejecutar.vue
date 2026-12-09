<script setup lang="ts">
import { Head, Link, router, setLayoutProps } from '@inertiajs/vue3';
import {
    Camera,
    ChevronLeft,
    CircleCheck,
    CircleSlash,
    Flag,
    Hourglass,
    Keyboard,
    LocateFixed,
    MapPin,
    MapPinned,
    MapPinOff,
    PartyPopper,
    QrCode,
    RefreshCw,
    Route as RouteIcon,
    Volume2,
    VolumeX,
} from '@lucide/vue';
import QrScanner from 'qr-scanner';
import QrScannerWorkerPath from 'qr-scanner/qr-scanner-worker.min.js?url';
import {
    computed,
    onBeforeUnmount,
    onMounted,
    ref,
    useTemplateRef,
    watch,
} from 'vue';
import { toast } from 'vue-sonner';
import IconTile from '@/components/IconTile.vue';
import {
    beep,
    scanKey,
    unlockAudio,
    vibrate,
} from '@/components/rondas/feedback';
import { formatHora } from '@/components/rondas/format';
import PendientesList from '@/components/rondas/PendientesList.vue';
import ProgressRing from '@/components/rondas/ProgressRing.vue';
import ScanFeedback from '@/components/rondas/ScanFeedback.vue';
import type {
    Feedback,
    FeedbackKind,
} from '@/components/rondas/ScanFeedback.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import {
    AlertDialog,
    AlertDialogAction,
    AlertDialogCancel,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogFooter,
    AlertDialogHeader,
    AlertDialogTitle,
} from '@/components/ui/alert-dialog';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetHeader,
    SheetTitle,
} from '@/components/ui/sheet';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import type { ApiValidationError } from '@/lib/http';
import { postJson } from '@/lib/http';
import { cn } from '@/lib/utils';
import type {
    EnumValue,
    RespuestaActivo,
    ResultadoEscaneo,
    RondaActivo,
    RondaEscaneo,
    RondaResumen,
} from '@/types/rondas';

QrScanner.WORKER_PATH = QrScannerWorkerPath;

const props = defineProps<{
    ronda: RondaResumen;
    activos: RondaActivo[];
    recientes: RondaEscaneo[];
    condiciones: EnumValue[];
}>();

setLayoutProps({
    breadcrumbs: [
        { title: 'Rondas de escaneo', href: '/rondas' },
        { title: props.ronda.folio, href: `/rondas/${props.ronda.id}` },
        { title: 'Ejecutar', href: `/rondas/${props.ronda.id}/ejecutar` },
    ],
});

const DEBOUNCE_MS = 2500;

// --- Estado local (se actualiza con cada respuesta del servidor) ---------
const activos = ref<RondaActivo[]>([...props.activos]);
const recientes = ref<RondaEscaneo[]>([...props.recientes]);
const totales = ref({ ...props.ronda.totales });
const estado = ref<EnumValue>(props.ronda.estado);

const pendientes = computed(() =>
    activos.value.filter(
        (a) =>
            a.esperado &&
            (a.estado.value === 'pendiente' ||
                a.estado.value === 'no_localizado'),
    ),
);
const registrados = computed(() =>
    activos.value
        .filter((a) => a.escaneado_en && a.estado.value !== 'no_localizado')
        .sort((a, b) =>
            (b.escaneado_en ?? '').localeCompare(a.escaneado_en ?? ''),
        ),
);

function upsertActivo(activo: RondaActivo) {
    const index = activos.value.findIndex((a) => a.id === activo.id);

    if (index === -1) {
        activos.value.push(activo);
    } else {
        activos.value.splice(index, 1, activo);
    }
}

// --- Preferencias ---------------------------------------------------------
function storedFlag(key: string, fallback: boolean): boolean {
    try {
        const value = localStorage.getItem(key);

        return value === null ? fallback : value === '1';
    } catch {
        return fallback;
    }
}

const soundOn = ref(storedFlag('rondas.sonido', true));
const geoOn = ref(storedFlag('rondas.ubicacion', false));

watch(soundOn, (v) => localStorage.setItem('rondas.sonido', v ? '1' : '0'));
watch(geoOn, (v) => {
    localStorage.setItem('rondas.ubicacion', v ? '1' : '0');

    if (v) {
        startGeo();
    } else {
        stopGeo();
    }
});

// --- Ubicación -------------------------------------------------------------
type Position = { lat: number; lng: number; precision: number };
const position = ref<Position | null>(null);
let geoWatch: number | null = null;

function startGeo() {
    if (!('geolocation' in navigator)) {
        toast.error('Este dispositivo no permite obtener la ubicación.');
        geoOn.value = false;

        return;
    }

    geoWatch = navigator.geolocation.watchPosition(
        (pos) => {
            position.value = {
                lat: pos.coords.latitude,
                lng: pos.coords.longitude,
                precision: Math.round(pos.coords.accuracy),
            };
        },
        (error) => {
            if (error.code === error.PERMISSION_DENIED) {
                toast.error(
                    'Sin permiso de ubicación. Las lecturas se guardan sin coordenadas.',
                );
                geoOn.value = false;
            }
        },
        { enableHighAccuracy: true, maximumAge: 15000, timeout: 20000 },
    );
}

function stopGeo() {
    if (geoWatch !== null) {
        navigator.geolocation.clearWatch(geoWatch);
        geoWatch = null;
    }

    position.value = null;
}

function geoPayload(): Record<string, number> {
    if (!geoOn.value || !position.value) {
        return {};
    }

    return {
        lat: position.value.lat,
        lng: position.value.lng,
        precision: position.value.precision,
    };
}

// --- Cámara ---------------------------------------------------------------
const videoRef = useTemplateRef<HTMLVideoElement>('video');
let scanner: QrScanner | null = null;
const cameraState = ref<'idle' | 'starting' | 'on' | 'error'>('idle');
const cameraError = ref<string | null>(null);

async function startCamera() {
    unlockAudio();

    if (!videoRef.value) {
        return;
    }

    cameraState.value = 'starting';
    cameraError.value = null;

    try {
        scanner ??= new QrScanner(
            videoRef.value,
            (result) => onDecoded(result.data),
            {
                preferredCamera: 'environment',
                maxScansPerSecond: 8,
                highlightScanRegion: false,
                highlightCodeOutline: false,
            },
        );
        await scanner.start();
        cameraState.value = 'on';
    } catch {
        cameraState.value = 'error';
        cameraError.value = window.isSecureContext
            ? 'No se pudo abrir la cámara. Revisa el permiso del navegador para este sitio.'
            : 'La cámara requiere una conexión segura (https). Usa la búsqueda por código.';
    }
}

function onVisibilityChange() {
    if (!scanner || cameraState.value === 'error') {
        return;
    }

    if (document.hidden) {
        scanner.stop();
        cameraState.value = 'idle';
    } else {
        void startCamera();
    }
}

// --- Lecturas -------------------------------------------------------------
type Pending = { valor: string; origen: 'camara' | 'manual' };
const queue: Pending[] = [];
const busy = ref(false);
let lastKey = '';
let lastAt = 0;
let lastFailed: Pending | null = null;

const feedback = ref<Feedback | null>(null);
let feedbackSeq = 0;
const flash = ref<FeedbackKind | null>(null);
let flashTimer: ReturnType<typeof setTimeout> | undefined;

function onDecoded(text: string) {
    const key = scanKey(text);
    const now = Date.now();

    // La cámara lee varias veces por segundo: ignora el mismo código por 2.5 s.
    if (key === lastKey && now - lastAt < DEBOUNCE_MS) {
        return;
    }

    lastKey = key;
    lastAt = now;
    enqueue({ valor: text, origen: 'camara' });
}

function enqueue(item: Pending) {
    if (queue.some((q) => scanKey(q.valor) === scanKey(item.valor))) {
        return;
    }

    queue.push(item);
    void drain();
}

async function drain() {
    if (busy.value) {
        return;
    }

    const next = queue.shift();

    if (!next) {
        return;
    }

    busy.value = true;

    try {
        const result = await postJson<ResultadoEscaneo>(
            `/rondas/${props.ronda.id}/escanear`,
            {
                valor: next.valor,
                origen: next.origen,
                condicion: 'bueno',
                ...geoPayload(),
            },
        );
        lastFailed = null;
        handleResult(result);
    } catch (error) {
        lastFailed = next;
        handleError(error);
    } finally {
        busy.value = false;
        void drain();
    }
}

function signal(kind: FeedbackKind) {
    if (soundOn.value) {
        beep(kind);
    }

    vibrate(kind);
    flash.value = kind;
    clearTimeout(flashTimer);
    flashTimer = setTimeout(() => (flash.value = null), 700);
}

function handleResult(result: ResultadoEscaneo) {
    totales.value = result.ronda.totales;
    estado.value = result.ronda.estado;

    if (result.activo) {
        upsertActivo(result.activo);
    }

    recientes.value = [result.escaneo, ...recientes.value].slice(0, 30);

    feedback.value = {
        id: ++feedbackSeq,
        kind: result.resultado,
        title: result.etiqueta,
        message: result.mensaje,
        activo: result.activo,
        valor: result.escaneo.valor_leido,
    };

    // El selector de condición aparece tras una lectura nueva y se descarta con la siguiente.
    const isNew =
        result.resultado === 'verificado' ||
        result.resultado === 'fuera_de_ruta';
    condicionTarget.value = isNew ? result.activo : null;
    condicionSel.value = 'bueno';
    condicionComentario.value = '';
    condicionError.value = null;

    signal(result.resultado);
}

function handleError(error: unknown) {
    const api = error as Partial<ApiValidationError>;
    let message = 'Sin conexión. La lectura no se guardó.';
    let retryable = true;

    if (api && typeof api.status === 'number') {
        retryable = api.status >= 500 || api.status === 429;
        message =
            api.status === 403
                ? 'No tienes permiso para registrar lecturas en esta ronda.'
                : api.status === 419
                  ? 'Tu sesión expiró. Recarga la página para continuar.'
                  : api.status === 429
                    ? 'Demasiadas lecturas seguidas. Espera un momento y reintenta.'
                    : (api.message ?? 'No se pudo registrar la lectura.');
    }

    feedback.value = {
        id: ++feedbackSeq,
        kind: 'error',
        title: 'Lectura no registrada',
        message,
        activo: null,
        retryable,
    };
    signal('error');
}

function retry() {
    if (lastFailed) {
        const item = lastFailed;
        lastFailed = null;
        enqueue(item);
    }
}

// --- Condición tras la lectura -------------------------------------------
const condicionTarget = ref<RondaActivo | null>(null);
const condicionSel = ref('bueno');
const condicionComentario = ref('');
const condicionError = ref<string | null>(null);
const savingCondicion = ref(false);

async function guardarCondicion(valor: string) {
    if (!condicionTarget.value) {
        return;
    }

    condicionSel.value = valor;
    condicionError.value = null;

    if (valor === 'danado' && !condicionComentario.value.trim()) {
        // Se pide el comentario antes de guardar el daño.
        return;
    }

    savingCondicion.value = true;

    try {
        const response = await postJson<RespuestaActivo>(
            `/rondas/${props.ronda.id}/activos/${condicionTarget.value.id}/condicion`,
            {
                condicion: valor,
                comentario: condicionComentario.value.trim() || null,
            },
        );
        upsertActivo(response.activo);
        totales.value = response.totales;
        toast.success(
            `${response.activo.asset?.internal_code}: condición ${response.activo.condicion?.label.toLowerCase()}.`,
        );
        condicionTarget.value = null;
    } catch (error) {
        const api = error as Partial<ApiValidationError>;
        condicionError.value =
            api.errors?.comentario?.[0] ??
            api.message ??
            'No se pudo guardar la condición.';
    } finally {
        savingCondicion.value = false;
    }
}

// --- Marcas manuales ------------------------------------------------------
const marcaTarget = ref<RondaActivo | null>(null);
const marcaEstado = ref<'no_localizado' | 'con_incidencia'>('con_incidencia');
const marcaComentario = ref('');
const marcaError = ref<string | null>(null);
const marcando = ref(false);

function abrirMarca(
    activo: RondaActivo,
    estadoMarca: 'no_localizado' | 'con_incidencia',
) {
    marcaTarget.value = activo;
    marcaEstado.value = estadoMarca;
    marcaComentario.value = '';
    marcaError.value = null;
}

async function confirmarMarca() {
    if (!marcaTarget.value) {
        return;
    }

    marcando.value = true;
    marcaError.value = null;

    try {
        const response = await postJson<RespuestaActivo>(
            `/rondas/${props.ronda.id}/activos/${marcaTarget.value.id}/marcar`,
            {
                estado: marcaEstado.value,
                comentario: marcaComentario.value.trim() || null,
                ...geoPayload(),
            },
        );
        upsertActivo(response.activo);
        totales.value = response.totales;
        toast.success(
            `${response.activo.asset?.internal_code} marcado como ${response.activo.estado.label.toLowerCase()}.`,
        );
        marcaTarget.value = null;
    } catch (error) {
        const api = error as Partial<ApiValidationError>;
        marcaError.value =
            api.errors?.comentario?.[0] ??
            api.message ??
            'No se pudo guardar la marca.';
    } finally {
        marcando.value = false;
    }
}

// --- Búsqueda manual ------------------------------------------------------
const searchOpen = ref(false);
const searchText = ref('');

const sugerencias = computed(() => {
    const q = searchText.value.trim().toLowerCase();

    if (q.length < 2) {
        return [];
    }

    return activos.value
        .filter(
            (a) =>
                a.asset &&
                (a.asset.internal_code.toLowerCase().includes(q) ||
                    a.asset.name.toLowerCase().includes(q)),
        )
        .slice(0, 8);
});

function registrarManual(valor: string) {
    if (!valor.trim()) {
        return;
    }

    unlockAudio();
    enqueue({ valor: valor.trim(), origen: 'manual' });
    searchText.value = '';
    searchOpen.value = false;
}

// --- Terminar -------------------------------------------------------------
const terminarOpen = ref(false);
const terminando = ref(false);

function terminar() {
    terminando.value = true;
    router.post(
        `/rondas/${props.ronda.id}/completar`,
        {},
        {
            onFinish: () => {
                terminando.value = false;
                terminarOpen.value = false;
            },
        },
    );
}

// --- Ciclo de vida --------------------------------------------------------
function unlockOnce() {
    unlockAudio();
    document.removeEventListener('pointerdown', unlockOnce);
}

onMounted(() => {
    document.addEventListener('pointerdown', unlockOnce);
    document.addEventListener('visibilitychange', onVisibilityChange);
    void startCamera();

    if (geoOn.value) {
        startGeo();
    }
});

onBeforeUnmount(() => {
    document.removeEventListener('pointerdown', unlockOnce);
    document.removeEventListener('visibilitychange', onVisibilityChange);
    scanner?.stop();
    scanner?.destroy();
    scanner = null;
    stopGeo();
    clearTimeout(flashTimer);
});

const tab = ref<'pendientes' | 'registrados' | 'bitacora'>('pendientes');

const flashRing: Record<FeedbackKind, string> = {
    verificado: 'ring-emerald-500',
    duplicado: 'ring-slate-400',
    fuera_de_ruta: 'ring-sky-500',
    no_reconocido: 'ring-red-500',
    ronda_cerrada: 'ring-slate-400',
    error: 'ring-red-500',
};

const resultadoText: Record<string, string> = {
    green: 'text-p-mint-ink',
    blue: 'text-p-sky-ink',
    red: 'text-p-rose-ink',
    amber: 'text-p-lemon-ink',
    slate: 'text-muted-foreground',
    gray: 'text-muted-foreground',
};

/** Color del botón de condición elegido (bueno, regular, dañado…). */
const condicionTone: Record<string, string> = {
    green: 'border-transparent bg-p-mint text-p-mint-ink',
    blue: 'border-transparent bg-p-sky text-p-sky-ink',
    amber: 'border-transparent bg-p-lemon text-p-lemon-ink',
    orange: 'border-transparent bg-p-peach text-p-peach-ink',
    red: 'border-transparent bg-p-rose text-p-rose-ink',
};
</script>

<template>
    <Head :title="`Ronda ${ronda.folio}`" />

    <div
        class="fixed inset-0 z-40 flex flex-col bg-background lg:static lg:z-auto lg:w-full lg:bg-transparent"
    >
        <!-- Barra superior -->
        <header
            class="flex shrink-0 items-center gap-1 border-b border-border bg-card px-1 pt-[env(safe-area-inset-top)] lg:mb-5 lg:rounded-2xl lg:border lg:px-2 lg:shadow-[var(--shadow-soft)]"
        >
            <Button
                variant="ghost"
                size="icon-lg"
                class="size-12"
                as-child
                aria-label="Salir de la ronda"
            >
                <Link :href="`/rondas/${ronda.id}`">
                    <ChevronLeft class="size-5" />
                </Link>
            </Button>
            <IconTile
                :icon="RouteIcon"
                tone="lemon"
                size="sm"
                class="mr-1.5 hidden sm:grid"
            />
            <div class="min-w-0 flex-1 py-2">
                <p class="truncate text-sm leading-tight font-semibold">
                    {{ ronda.branch
                    }}<span v-if="ronda.department" class="font-normal">
                        · {{ ronda.department }}</span
                    >
                </p>
                <p class="truncate text-xs text-muted-foreground">
                    <span class="font-mono">{{ ronda.folio }}</span> ·
                    {{ estado.label }}
                    <span v-if="ronda.fuera_de_plazo" class="text-p-peach-ink">
                        · fuera de plazo</span
                    >
                </p>
            </div>
            <Button
                variant="ghost"
                size="icon-lg"
                class="size-12"
                :aria-pressed="soundOn"
                :aria-label="soundOn ? 'Silenciar sonido' : 'Activar sonido'"
                @click="soundOn = !soundOn"
            >
                <Volume2 v-if="soundOn" class="size-5" />
                <VolumeX v-else class="size-5 text-muted-foreground" />
            </Button>
            <Button
                variant="ghost"
                size="icon-lg"
                class="size-12"
                :aria-pressed="geoOn"
                :aria-label="
                    geoOn
                        ? 'Dejar de registrar ubicación'
                        : 'Registrar ubicación'
                "
                @click="geoOn = !geoOn"
            >
                <MapPin v-if="geoOn" class="size-5 text-p-mint-ink" />
                <MapPinOff v-else class="size-5 text-muted-foreground" />
            </Button>
        </header>

        <!-- Contenido -->
        <div
            class="min-h-0 flex-1 overflow-y-auto overscroll-contain lg:overflow-visible"
        >
            <div
                class="lg:grid lg:grid-cols-[minmax(0,26rem)_minmax(0,1fr)] lg:items-start lg:gap-6 2xl:grid-cols-[minmax(0,32rem)_minmax(0,1fr)]"
            >
                <div class="space-y-3 lg:sticky lg:top-4">
                    <!-- Cámara -->
                    <div
                        :class="
                            cn(
                                'relative overflow-hidden bg-black ring-0 transition-shadow ring-inset motion-reduce:transition-none lg:rounded-2xl',
                                flash && ['ring-8', flashRing[flash]],
                            )
                        "
                    >
                        <video
                            ref="video"
                            class="aspect-[4/3] max-h-[42dvh] w-full object-cover lg:aspect-square lg:max-h-none"
                            muted
                            playsinline
                        ></video>

                        <!-- Marco de lectura -->
                        <div
                            v-if="cameraState === 'on'"
                            class="pointer-events-none absolute inset-0 flex items-center justify-center"
                            aria-hidden="true"
                        >
                            <div class="relative size-[55%] max-w-64">
                                <span
                                    class="absolute top-0 left-0 size-7 rounded-tl-lg border-t-4 border-l-4 border-white/90"
                                />
                                <span
                                    class="absolute top-0 right-0 size-7 rounded-tr-lg border-t-4 border-r-4 border-white/90"
                                />
                                <span
                                    class="absolute bottom-0 left-0 size-7 rounded-bl-lg border-b-4 border-l-4 border-white/90"
                                />
                                <span
                                    class="absolute right-0 bottom-0 size-7 rounded-br-lg border-r-4 border-b-4 border-white/90"
                                />
                            </div>
                        </div>

                        <div
                            v-if="cameraState !== 'on'"
                            class="absolute inset-0 flex flex-col items-center justify-center gap-3 bg-black/70 p-6 text-center text-white"
                        >
                            <template v-if="cameraState === 'error'">
                                <p class="max-w-xs text-sm">
                                    {{ cameraError }}
                                </p>
                                <Button
                                    variant="secondary"
                                    class="h-11"
                                    @click="startCamera"
                                >
                                    <RefreshCw />
                                    Reintentar cámara
                                </Button>
                            </template>
                            <template v-else-if="cameraState === 'starting'">
                                <Camera
                                    class="size-8 animate-pulse motion-reduce:animate-none"
                                />
                                <p class="text-sm">Abriendo cámara…</p>
                            </template>
                            <Button
                                v-else
                                variant="secondary"
                                class="h-12"
                                @click="startCamera"
                            >
                                <Camera />
                                Activar cámara
                            </Button>
                        </div>

                        <div
                            v-if="busy"
                            class="absolute top-2 right-2 flex items-center gap-1.5 rounded-full bg-black/60 px-2.5 py-1 text-xs text-white"
                        >
                            <Spinner class="size-3" /> Registrando
                        </div>
                    </div>

                    <div class="space-y-3 px-3 pt-1 lg:px-0">
                        <!-- Progreso -->
                        <div class="flex items-center gap-4">
                            <ProgressRing
                                :value="totales.escaneados"
                                :max="totales.esperados"
                                :size="96"
                                :stroke="8"
                            />
                            <dl class="grid flex-1 grid-cols-2 gap-2 text-sm">
                                <div
                                    class="rounded-xl bg-p-lemon/70 px-2.5 py-1.5"
                                >
                                    <dt
                                        class="flex items-center gap-1 text-xs text-p-lemon-ink"
                                    >
                                        <Hourglass class="size-3.5" />
                                        Pendientes
                                    </dt>
                                    <dd
                                        class="text-lg leading-tight font-semibold tabular-nums"
                                    >
                                        {{ totales.pendientes }}
                                    </dd>
                                </div>
                                <div
                                    class="rounded-xl bg-p-sky/70 px-2.5 py-1.5"
                                >
                                    <dt
                                        class="flex items-center gap-1 text-xs text-p-sky-ink"
                                    >
                                        <MapPinned class="size-3.5" />
                                        Fuera de ruta
                                    </dt>
                                    <dd
                                        class="text-lg leading-tight font-semibold tabular-nums"
                                    >
                                        {{ totales.fuera_de_ruta }}
                                    </dd>
                                </div>
                                <div
                                    class="rounded-xl bg-p-rose/70 px-2.5 py-1.5"
                                >
                                    <dt
                                        class="flex items-center gap-1 truncate text-xs text-p-rose-ink"
                                    >
                                        <CircleSlash
                                            class="size-3.5 shrink-0"
                                        />
                                        No están
                                    </dt>
                                    <dd
                                        class="text-lg leading-tight font-semibold tabular-nums"
                                    >
                                        {{ totales.no_localizados }}
                                    </dd>
                                </div>
                                <div
                                    class="rounded-xl bg-p-mint/70 px-2.5 py-1.5"
                                >
                                    <dt
                                        class="flex items-center gap-1 text-xs text-p-mint-ink"
                                    >
                                        <LocateFixed class="size-3.5" />
                                        GPS
                                    </dt>
                                    <dd
                                        class="truncate pt-1 text-xs font-medium"
                                    >
                                        <template v-if="!geoOn"
                                            >Desactivada</template
                                        >
                                        <template v-else-if="position"
                                            >±{{
                                                position.precision
                                            }}
                                            m</template
                                        >
                                        <template v-else>Buscando…</template>
                                    </dd>
                                </div>
                            </dl>
                        </div>

                        <!-- Resultado de la última lectura -->
                        <ScanFeedback
                            v-if="feedback"
                            :key="feedback.id"
                            :feedback="feedback"
                            @retry="retry"
                        />
                        <p
                            v-else
                            class="flex items-center gap-3 rounded-2xl border border-dashed border-border p-3 text-sm text-muted-foreground"
                        >
                            <IconTile :icon="QrCode" tone="lemon" size="sm" />
                            Apunta al QR; se guarda solo.
                        </p>

                        <!-- Condición (opcional) -->
                        <div
                            v-if="condicionTarget"
                            class="space-y-2 rounded-2xl border border-border bg-card p-3 shadow-[var(--shadow-soft)]"
                        >
                            <div
                                class="flex items-center justify-between gap-2"
                            >
                                <p
                                    class="text-xs font-medium text-muted-foreground"
                                >
                                    Condición de
                                    <span class="font-mono text-foreground">{{
                                        condicionTarget.asset?.internal_code
                                    }}</span>
                                </p>
                                <button
                                    type="button"
                                    class="h-11 px-2 text-xs text-muted-foreground underline-offset-2 hover:underline"
                                    @click="condicionTarget = null"
                                >
                                    Omitir
                                </button>
                            </div>
                            <div
                                class="grid grid-cols-3 gap-2"
                                role="radiogroup"
                                aria-label="Condición del activo"
                            >
                                <button
                                    v-for="c in condiciones"
                                    :key="c.value"
                                    type="button"
                                    role="radio"
                                    :aria-checked="condicionSel === c.value"
                                    :disabled="savingCondicion"
                                    :class="
                                        cn(
                                            'h-12 rounded-xl border text-sm font-medium transition-colors disabled:opacity-60',
                                            condicionSel === c.value
                                                ? (condicionTone[c.color] ??
                                                      'border-primary bg-accent text-accent-foreground')
                                                : 'border-border bg-background hover:bg-muted',
                                        )
                                    "
                                    @click="guardarCondicion(c.value)"
                                >
                                    {{ c.label }}
                                </button>
                            </div>
                            <template v-if="condicionSel === 'danado'">
                                <Textarea
                                    v-model="condicionComentario"
                                    rows="2"
                                    maxlength="1000"
                                    placeholder="Describe el daño (obligatorio)"
                                    aria-label="Descripción del daño"
                                />
                                <Button
                                    class="h-11 w-full rounded-xl"
                                    :disabled="
                                        savingCondicion ||
                                        !condicionComentario.trim()
                                    "
                                    @click="guardarCondicion('danado')"
                                >
                                    <Spinner v-if="savingCondicion" />
                                    Guardar incidencia
                                </Button>
                            </template>
                            <p
                                v-if="condicionError"
                                class="text-xs text-destructive"
                            >
                                {{ condicionError }}
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Listas -->
                <section
                    class="mt-4 overflow-hidden border-t border-border bg-card lg:mt-0 lg:rounded-2xl lg:border lg:shadow-[var(--shadow-soft)]"
                >
                    <div
                        class="flex border-b border-border"
                        role="tablist"
                        aria-label="Activos de la ronda"
                    >
                        <button
                            v-for="t in [
                                {
                                    key: 'pendientes',
                                    label: 'Pendientes',
                                    count: totales.pendientes,
                                },
                                {
                                    key: 'registrados',
                                    label: 'Registrados',
                                    count: registrados.length,
                                },
                                {
                                    key: 'bitacora',
                                    label: 'Lecturas',
                                    count: null,
                                },
                            ] as const"
                            :key="t.key"
                            type="button"
                            role="tab"
                            :aria-selected="tab === t.key"
                            :class="
                                cn(
                                    '-mb-px flex h-12 flex-1 items-center justify-center gap-1.5 border-b-2 text-sm transition-colors',
                                    tab === t.key
                                        ? 'border-p-lemon-ink font-medium text-foreground'
                                        : 'border-transparent text-muted-foreground hover:text-foreground',
                                )
                            "
                            @click="tab = t.key"
                        >
                            {{ t.label }}
                            <span
                                v-if="t.count !== null"
                                :class="
                                    cn(
                                        'rounded-full px-2 text-xs tabular-nums',
                                        tab === t.key
                                            ? 'bg-p-lemon text-p-lemon-ink'
                                            : 'bg-muted',
                                    )
                                "
                                >{{ t.count }}</span
                            >
                        </button>
                    </div>

                    <div v-if="tab === 'pendientes'">
                        <div
                            v-if="pendientes.length === 0"
                            class="flex flex-col items-center gap-2 p-8 text-sm text-muted-foreground"
                        >
                            <IconTile
                                :icon="PartyPopper"
                                tone="mint"
                                size="lg"
                                class="tile-pop"
                            />
                            No quedan pendientes
                        </div>
                        <PendientesList
                            v-else
                            :activos="pendientes"
                            :disabled="marcando"
                            @marcar="abrirMarca"
                        />
                    </div>

                    <ul
                        v-else-if="tab === 'registrados'"
                        class="divide-y divide-border"
                    >
                        <li
                            v-if="registrados.length === 0"
                            class="p-8 text-center text-sm text-muted-foreground"
                        >
                            Aún no hay registrados
                        </li>
                        <li
                            v-for="a in registrados"
                            :key="a.id"
                            class="flex items-center gap-3 px-3 py-2.5"
                        >
                            <IconTile
                                :icon="CircleCheck"
                                tone="mint"
                                size="sm"
                            />
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm">
                                    <span class="font-mono text-xs">{{
                                        a.asset?.internal_code
                                    }}</span>
                                    · {{ a.asset?.name }}
                                </p>
                                <p
                                    class="truncate text-xs text-muted-foreground"
                                >
                                    {{ formatHora(a.escaneado_en) }} ·
                                    {{ a.escaneado_por }}
                                    <span v-if="a.condicion">
                                        · {{ a.condicion.label }}</span
                                    >
                                </p>
                            </div>
                            <StatusBadge
                                :label="a.estado.label"
                                :color="a.estado.color"
                            />
                        </li>
                    </ul>

                    <ol v-else class="divide-y divide-border">
                        <li
                            v-if="recientes.length === 0"
                            class="p-8 text-center text-sm text-muted-foreground"
                        >
                            Sin lecturas todavía
                        </li>
                        <li
                            v-for="e in recientes"
                            :key="e.id"
                            class="flex items-start gap-3 px-3 py-2.5 text-sm"
                        >
                            <span
                                class="w-16 shrink-0 pt-0.5 font-mono text-xs text-muted-foreground tabular-nums"
                                >{{ formatHora(e.created_at, true) }}</span
                            >
                            <div class="min-w-0 flex-1">
                                <p
                                    :class="
                                        cn(
                                            'text-xs font-medium',
                                            resultadoText[e.resultado.color],
                                        )
                                    "
                                >
                                    {{ e.resultado.label }}
                                </p>
                                <p class="truncate">
                                    <template v-if="e.asset"
                                        ><span class="font-mono text-xs">{{
                                            e.asset.internal_code
                                        }}</span>
                                        · {{ e.asset.name }}</template
                                    >
                                    <span
                                        v-else
                                        class="font-mono text-xs text-muted-foreground"
                                        >{{ e.valor_leido }}</span
                                    >
                                </p>
                                <p class="text-xs text-muted-foreground">
                                    {{ e.usuario }} ·
                                    {{
                                        e.origen === 'manual'
                                            ? 'manual'
                                            : 'cámara'
                                    }}
                                </p>
                            </div>
                        </li>
                    </ol>
                </section>
            </div>
        </div>

        <!-- Acciones -->
        <footer
            class="flex shrink-0 gap-2 border-t border-border bg-card px-3 pt-2 pb-[max(0.5rem,env(safe-area-inset-bottom))] lg:mt-5 lg:rounded-2xl lg:border lg:pb-2 lg:shadow-[var(--shadow-soft)]"
        >
            <Button
                variant="outline"
                class="h-12 flex-1 rounded-xl"
                @click="searchOpen = true"
            >
                <Keyboard />
                Por código
            </Button>
            <Button class="h-12 flex-1 rounded-xl" @click="terminarOpen = true">
                <Flag />
                Terminar ronda
            </Button>
        </footer>
    </div>

    <!-- Búsqueda manual -->
    <Sheet v-model:open="searchOpen">
        <SheetContent side="bottom" class="max-h-[85dvh] gap-0 rounded-t-3xl">
            <SheetHeader>
                <SheetTitle>Registrar por código</SheetTitle>
                <SheetDescription>
                    Código interno o nombre, si la etiqueta no se lee.
                </SheetDescription>
            </SheetHeader>
            <form
                class="space-y-2 px-4 pb-[max(1rem,env(safe-area-inset-bottom))]"
                @submit.prevent="registrarManual(searchText)"
            >
                <div class="flex gap-2">
                    <Input
                        v-model="searchText"
                        class="h-12 text-base"
                        placeholder="Ejemplo: CML-LAP-0012"
                        autocomplete="off"
                        autocapitalize="characters"
                        enterkeyhint="go"
                        aria-label="Código del activo"
                    />
                    <Button
                        type="submit"
                        class="h-12"
                        :disabled="!searchText.trim()"
                        >Registrar</Button
                    >
                </div>
                <ul
                    v-if="sugerencias.length > 0"
                    class="max-h-72 divide-y divide-border overflow-y-auto rounded-2xl border border-border"
                >
                    <li v-for="s in sugerencias" :key="s.id">
                        <button
                            type="button"
                            class="flex min-h-12 w-full items-center gap-3 px-3 py-2 text-left transition-colors hover:bg-p-lemon/50"
                            @click="registrarManual(s.asset!.public_id)"
                        >
                            <div class="min-w-0 flex-1">
                                <p class="font-mono text-xs">
                                    {{ s.asset?.internal_code }}
                                </p>
                                <p class="truncate text-sm">
                                    {{ s.asset?.name }}
                                    <span class="text-muted-foreground"
                                        >·
                                        {{ s.asset?.area ?? 'Sin área' }}</span
                                    >
                                </p>
                            </div>
                            <StatusBadge
                                :label="s.estado.label"
                                :color="s.estado.color"
                            />
                        </button>
                    </li>
                </ul>
            </form>
        </SheetContent>
    </Sheet>

    <!-- Marca manual -->
    <Dialog
        :open="marcaTarget !== null"
        @update:open="(v) => !v && (marcaTarget = null)"
    >
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>{{
                    marcaEstado === 'no_localizado'
                        ? 'Marcar como no localizado'
                        : 'Reportar incidencia'
                }}</DialogTitle>
                <DialogDescription>
                    <span class="font-mono">{{
                        marcaTarget?.asset?.internal_code
                    }}</span>
                    · {{ marcaTarget?.asset?.name }}
                </DialogDescription>
            </DialogHeader>
            <Textarea
                v-model="marcaComentario"
                rows="3"
                maxlength="1000"
                :placeholder="
                    marcaEstado === 'con_incidencia'
                        ? 'Describe la incidencia (obligatorio)'
                        : 'Comentario (opcional)'
                "
                aria-label="Comentario"
            />
            <p v-if="marcaError" class="text-sm text-destructive">
                {{ marcaError }}
            </p>
            <DialogFooter class="gap-2">
                <Button
                    variant="outline"
                    class="h-11"
                    @click="marcaTarget = null"
                    >Cancelar</Button
                >
                <Button
                    class="h-11"
                    :variant="
                        marcaEstado === 'no_localizado'
                            ? 'destructive'
                            : 'default'
                    "
                    :disabled="
                        marcando ||
                        (marcaEstado === 'con_incidencia' &&
                            !marcaComentario.trim())
                    "
                    @click="confirmarMarca"
                >
                    <Spinner v-if="marcando" />
                    {{
                        marcaEstado === 'no_localizado'
                            ? 'Marcar no localizado'
                            : 'Guardar incidencia'
                    }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>

    <!-- Terminar -->
    <AlertDialog v-model:open="terminarOpen">
        <AlertDialogContent>
            <AlertDialogHeader>
                <AlertDialogTitle>¿Terminar la ronda?</AlertDialogTitle>
                <AlertDialogDescription>
                    Ya no se podrán registrar lecturas en {{ ronda.folio }}.
                </AlertDialogDescription>
            </AlertDialogHeader>
            <dl class="grid grid-cols-2 gap-2 text-sm">
                <div class="rounded-xl bg-p-mint p-3">
                    <dt class="text-xs text-muted-foreground">Localizados</dt>
                    <dd class="text-lg font-semibold tabular-nums">
                        {{ totales.escaneados }} / {{ totales.esperados }}
                    </dd>
                </div>
                <div class="rounded-xl bg-p-sky p-3">
                    <dt class="text-xs text-muted-foreground">Fuera de ruta</dt>
                    <dd class="text-lg font-semibold tabular-nums">
                        {{ totales.fuera_de_ruta }}
                    </dd>
                </div>
                <div class="col-span-2 rounded-xl bg-p-rose/60 p-3">
                    <dt class="text-xs text-muted-foreground">
                        Quedarán como no localizados
                    </dt>
                    <dd
                        :class="
                            cn(
                                'text-lg font-semibold tabular-nums',
                                totales.pendientes + totales.no_localizados >
                                    0 && 'text-p-rose-ink',
                            )
                        "
                    >
                        {{ totales.pendientes + totales.no_localizados }}
                    </dd>
                </div>
            </dl>
            <AlertDialogFooter>
                <AlertDialogCancel class="h-11" :disabled="terminando"
                    >Seguir escaneando</AlertDialogCancel
                >
                <AlertDialogAction
                    class="h-11"
                    :disabled="terminando"
                    @click.prevent="terminar"
                >
                    <Spinner v-if="terminando" />
                    Terminar ronda
                </AlertDialogAction>
            </AlertDialogFooter>
        </AlertDialogContent>
    </AlertDialog>
</template>
