<script setup lang="ts">
import { Head, Link, router, setLayoutProps } from '@inertiajs/vue3';
import {
    Camera,
    CameraOff,
    ChevronLeft,
    CircleCheck,
    Flag,
    Flashlight,
    FlashlightOff,
    Keyboard,
    MapPin,
    MapPinOff,
    Package,
    SwitchCamera,
    Volume2,
    VolumeX,
} from '@lucide/vue';
import { useMediaQuery, useOnline } from '@vueuse/core';
import {
    computed,
    nextTick,
    onBeforeUnmount,
    onMounted,
    ref,
    useTemplateRef,
    watch,
} from 'vue';
import { toast } from 'vue-sonner';
import {
    beep,
    scanKey,
    unlockAudio,
    vibrate,
} from '@/components/rondas/feedback';
import { formatHora } from '@/components/rondas/format';
import PendientesList from '@/components/rondas/PendientesList.vue';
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
import { qrCameraNotices, useQrCamera } from '@/composables/useQrCamera';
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
/** Espera antes de reintentar una lectura que no salió por falta de red. */
const RETRY_MS = 4000;

// En celular y tableta la ronda ocupa toda la pantalla (modo de campo).
const isMobile = useMediaQuery('(max-width: 1023.98px)');

// --- Estado local (se actualiza con cada respuesta del servidor) ---------
const activos = ref<RondaActivo[]>([...props.activos]);
const recientes = ref<RondaEscaneo[]>([...props.recientes]);
const totales = ref({ ...props.ronda.totales });
const estado = ref<EnumValue>(props.ronda.estado);

const porLeer = computed(() =>
    activos.value.filter((a) => a.esperado && a.estado.value === 'pendiente'),
);
const faltantes = computed(() =>
    activos.value.filter(
        (a) => a.esperado && a.estado.value === 'no_localizado',
    ),
);
const porHora = (a: RondaActivo, b: RondaActivo) =>
    (b.escaneado_en ?? '').localeCompare(a.escaneado_en ?? '');
const encontrados = computed(() =>
    activos.value
        .filter(
            (a) =>
                a.esperado &&
                (a.estado.value === 'verificado' ||
                    a.estado.value === 'con_incidencia'),
        )
        .sort(porHora),
);
/** Lo que no cuadra: equipos de otra ubicación y equipos con incidencia. */
const diferencias = computed(() =>
    activos.value
        .filter((a) => !a.esperado || a.estado.value === 'con_incidencia')
        .sort(porHora),
);

const avance = computed(() =>
    totales.value.esperados > 0
        ? Math.min(1, totales.value.escaneados / totales.value.esperados)
        : 0,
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
const camera = useQrCamera(videoRef, onDecoded, { maxScansPerSecond: 8 });
const cameraNotice = computed(() => qrCameraNotices[camera.state.value]);

// Al pasar de pantalla completa a escritorio el video cambia de lugar en el
// documento y el navegador lo detiene: se reabre la cámara.
watch(isMobile, async () => {
    const wasOn = camera.state.value === 'live';

    await nextTick();

    if (wasOn) {
        camera.stop();
        await camera.start();
    }
});

// --- Lecturas -------------------------------------------------------------
type Pending = { valor: string; origen: 'camara' | 'manual' };
/** Lecturas por enviar. Sin red se quedan aquí y salen al volver. */
const queue = ref<Pending[]>([]);
const busy = ref(false);
const online = useOnline();
/** El último envío no salió (sin red aunque el equipo diga tener conexión). */
const stalled = ref(false);
const avisados = new Set<string>();
let retryTimer: ReturnType<typeof setTimeout> | undefined;
let lastKey = '';
let lastAt = 0;
let lastFailed: Pending | null = null;

const feedback = ref<Feedback | null>(null);
const feedbackOpen = ref(false);
let feedbackSeq = 0;
let feedbackTimer: ReturnType<typeof setTimeout> | undefined;
const flash = ref<FeedbackKind | null>(null);
let flashTimer: ReturnType<typeof setTimeout> | undefined;

const sync = computed<{ label: string; dot: string; busy: boolean }>(() => {
    const enCola = queue.value.length;

    if (!online.value || stalled.value) {
        return {
            label:
                enCola > 0
                    ? `Sin conexión · ${enCola} en cola`
                    : 'Sin conexión',
            dot: 'bg-[#f06464]',
            busy: false,
        };
    }

    if (busy.value || enCola > 0) {
        return { label: 'Guardando', dot: '', busy: true };
    }

    return { label: 'Sincronizado', dot: 'bg-[#4cc38a]', busy: false };
});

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
    if (queue.value.some((q) => scanKey(q.valor) === scanKey(item.valor))) {
        return;
    }

    queue.value.push(item);

    if (!online.value) {
        avisarEnCola(item);
    }

    void drain();
}

async function drain() {
    clearTimeout(retryTimer);

    if (busy.value || !online.value) {
        return;
    }

    const next = queue.value[0];

    if (!next) {
        return;
    }

    busy.value = true;

    let esperar = false;

    try {
        const result = await postJson<ResultadoEscaneo | null>(
            `/rondas/${props.ronda.id}/escanear`,
            {
                valor: next.valor,
                origen: next.origen,
                condicion: 'bueno',
                ...geoPayload(),
            },
        );

        queue.value.shift();
        stalled.value = false;
        avisados.delete(scanKey(next.valor));

        if (result?.resultado) {
            lastFailed = null;
            handleResult(result);
        } else {
            lastFailed = next;
            handleError({ status: 500, errors: {} });
        }
    } catch (error) {
        if (typeof (error as Partial<ApiValidationError>).status === 'number') {
            // El servidor respondió: la lectura no vuelve sola a la cola.
            queue.value.shift();
            stalled.value = false;
            avisados.delete(scanKey(next.valor));
            lastFailed = next;
            handleError(error);
        } else {
            // No hubo respuesta: se conserva y se reintenta.
            esperar = true;
            stalled.value = true;
            avisarEnCola(next);
        }
    } finally {
        busy.value = false;

        if (esperar) {
            retryTimer = setTimeout(() => void drain(), RETRY_MS);
        } else {
            void drain();
        }
    }
}

watch(online, (value) => {
    if (value) {
        void drain();
    }
});

function showFeedback(next: Omit<Feedback, 'id'>) {
    feedback.value = { ...next, id: ++feedbackSeq };
    feedbackOpen.value = true;
    clearTimeout(feedbackTimer);

    // Los que piden una acción (reintentar) se quedan hasta la siguiente lectura.
    if (!next.retryable) {
        feedbackTimer = setTimeout(
            () => (feedbackOpen.value = false),
            next.kind === 'verificado' ? 2200 : 3600,
        );
    }

    signal(next.kind);
}

function signal(kind: FeedbackKind) {
    if (soundOn.value) {
        beep(kind);
    }

    vibrate(kind);
    flash.value = kind;
    clearTimeout(flashTimer);
    flashTimer = setTimeout(() => (flash.value = null), 600);
}

/** Avisa una sola vez por lectura que quedó en espera de conexión. */
function avisarEnCola(item: Pending) {
    const key = scanKey(item.valor);

    if (avisados.has(key)) {
        return;
    }

    avisados.add(key);
    showFeedback({
        kind: 'en_cola',
        title: 'En cola',
        message: 'Sin conexión. Se envía sola al volver la red.',
        activo: null,
        valor: key,
    });
}

function handleResult(result: ResultadoEscaneo) {
    totales.value = result.ronda.totales;
    estado.value = result.ronda.estado;

    if (result.activo) {
        upsertActivo(result.activo);
    }

    recientes.value = [result.escaneo, ...recientes.value].slice(0, 30);

    // El selector de condición aparece tras una lectura nueva y se descarta con la siguiente.
    const isNew =
        result.resultado === 'verificado' ||
        result.resultado === 'fuera_de_ruta';
    condicionTarget.value = isNew ? result.activo : null;
    condicionSel.value = 'bueno';
    condicionComentario.value = '';
    condicionError.value = null;

    showFeedback({
        kind: result.resultado,
        title: result.etiqueta,
        message: result.mensaje,
        activo: result.activo,
        valor: result.escaneo.valor_leido,
    });
}

function handleError(error: unknown) {
    const api = error as Partial<ApiValidationError>;
    const status = api.status ?? 0;

    showFeedback({
        kind: 'error',
        title: 'Lectura no registrada',
        message:
            status === 403
                ? 'No tienes permiso para registrar lecturas en esta ronda.'
                : status === 419
                  ? 'Tu sesión expiró. Recarga la página para continuar.'
                  : status === 429
                    ? 'Demasiadas lecturas seguidas. Espera un momento y reintenta.'
                    : (api.message ?? 'No se pudo registrar la lectura.'),
        activo: null,
        retryable: status >= 500 || status === 429,
    });
}

function retry() {
    if (lastFailed) {
        const item = lastFailed;
        lastFailed = null;
        feedbackOpen.value = false;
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

    if (geoOn.value) {
        startGeo();
    }
});

onBeforeUnmount(() => {
    document.removeEventListener('pointerdown', unlockOnce);
    stopGeo();
    clearTimeout(flashTimer);
    clearTimeout(feedbackTimer);
    clearTimeout(retryTimer);
});

// --- Listas ---------------------------------------------------------------
type Tab =
    'pendientes' | 'encontrados' | 'faltantes' | 'diferencias' | 'lecturas';
const tab = ref<Tab>('pendientes');

const tabs = computed<Array<{ key: Tab; label: string; count: number | null }>>(
    () => [
        { key: 'pendientes', label: 'Pendientes', count: porLeer.value.length },
        {
            key: 'encontrados',
            label: 'Encontrados',
            count: encontrados.value.length,
        },
        { key: 'faltantes', label: 'Faltantes', count: faltantes.value.length },
        {
            key: 'diferencias',
            label: 'Diferencias',
            count: diferencias.value.length,
        },
        { key: 'lecturas', label: 'Lecturas', count: null },
    ],
);

const resumen = computed<
    Array<{ key: Tab; label: string; value: number; dot: string }>
>(() => [
    {
        key: 'encontrados',
        label: 'Encontrados',
        value: totales.value.escaneados,
        dot: 'bg-success',
    },
    {
        key: 'pendientes',
        label: 'Pendientes',
        value: totales.value.pendientes,
        dot: 'bg-ink-3',
    },
    {
        key: 'faltantes',
        label: 'Faltantes',
        value: totales.value.no_localizados,
        dot: 'bg-destructive',
    },
    {
        key: 'diferencias',
        label: 'Diferencias',
        value: diferencias.value.length,
        dot: 'bg-warning',
    },
]);

const ultima = computed(() => recientes.value[0] ?? null);

/** Borde del visor al registrar: confirma sin tapar la imagen. */
const flashBorder: Record<FeedbackKind, string> = {
    verificado: 'border-[#4cc38a]',
    duplicado: 'border-white/70',
    fuera_de_ruta: 'border-[#4c7dff]',
    no_reconocido: 'border-[#f06464]',
    ronda_cerrada: 'border-white/70',
    error: 'border-[#f06464]',
    en_cola: 'border-[#e0a23a]',
};

const dots: Record<string, string> = {
    green: 'bg-success',
    blue: 'bg-primary',
    red: 'bg-destructive',
    amber: 'bg-warning',
    orange: 'bg-warning',
    slate: 'bg-ink-3',
    gray: 'bg-ink-3',
};

function detalleDiferencia(a: RondaActivo): string {
    if (!a.esperado) {
        const lugar = [a.asset?.sucursal, a.asset?.area]
            .filter(Boolean)
            .join(' · ');

        return lugar ? `Asignado a ${lugar}` : 'No se esperaba en esta ronda';
    }

    return a.comentario ?? 'Con incidencia';
}
</script>

<template>
    <Head :title="`Ronda ${ronda.folio}`" />

    <Teleport to="body" :disabled="!isMobile">
        <div
            :class="
                isMobile
                    ? 'fixed inset-0 z-50 flex flex-col bg-background'
                    : 'flex flex-col gap-5'
            "
        >
            <!-- Encabezado -->
            <header
                class="flex shrink-0 items-center gap-1 border-b border-border bg-card px-1 pt-[env(safe-area-inset-top)] lg:rounded-xl lg:border lg:px-2 lg:py-1 lg:shadow-[var(--shadow-soft)]"
            >
                <Button
                    variant="ghost"
                    size="icon-lg"
                    class="size-11"
                    as-child
                    aria-label="Salir de la ronda"
                >
                    <Link :href="`/rondas/${ronda.id}`">
                        <ChevronLeft class="size-5" stroke-width="1.75" />
                    </Link>
                </Button>
                <div class="min-w-0 flex-1 py-2">
                    <p class="truncate text-sm leading-tight font-semibold">
                        {{ ronda.branch ?? ronda.nombre
                        }}<span
                            v-if="ronda.department"
                            class="font-normal text-muted-foreground"
                        >
                            · {{ ronda.department }}</span
                        >
                    </p>
                    <p
                        class="truncate text-xs text-muted-foreground tabular-nums"
                    >
                        {{ ronda.folio }} · {{ estado.label }}
                        <span v-if="ronda.fuera_de_plazo" class="text-warning">
                            · fuera de plazo</span
                        >
                    </p>
                </div>
                <Button
                    variant="ghost"
                    size="icon-lg"
                    class="size-11"
                    :aria-pressed="soundOn"
                    :aria-label="
                        soundOn ? 'Silenciar sonido' : 'Activar sonido'
                    "
                    @click="soundOn = !soundOn"
                >
                    <Volume2
                        v-if="soundOn"
                        class="size-5"
                        stroke-width="1.75"
                    />
                    <VolumeX
                        v-else
                        class="size-5 text-ink-3"
                        stroke-width="1.75"
                    />
                </Button>
                <Button
                    variant="ghost"
                    size="icon-lg"
                    class="size-11"
                    :aria-pressed="geoOn"
                    :aria-label="
                        geoOn
                            ? 'Dejar de registrar ubicación'
                            : 'Registrar ubicación'
                    "
                    @click="geoOn = !geoOn"
                >
                    <MapPin
                        v-if="geoOn"
                        class="size-5 text-primary"
                        stroke-width="1.75"
                    />
                    <MapPinOff
                        v-else
                        class="size-5 text-ink-3"
                        stroke-width="1.75"
                    />
                </Button>
                <div class="hidden items-center gap-2 pr-1 pl-2 lg:flex">
                    <Button variant="outline" @click="searchOpen = true">
                        <Keyboard stroke-width="1.75" />
                        Por código
                    </Button>
                    <Button @click="terminarOpen = true">
                        <Flag stroke-width="1.75" />
                        Terminar ronda
                    </Button>
                </div>
            </header>

            <div
                class="flex min-h-0 flex-1 flex-col lg:grid lg:grid-cols-[minmax(0,26rem)_minmax(0,1fr)] lg:items-start lg:gap-5 2xl:grid-cols-[minmax(0,30rem)_minmax(0,1fr)]"
            >
                <div
                    :class="
                        isMobile
                            ? 'contents'
                            : 'sticky top-4 flex flex-col gap-4'
                    "
                >
                    <!-- Cámara: siempre a la vista -->
                    <div
                        class="relative h-[30dvh] min-h-44 shrink-0 overflow-hidden bg-black text-white lg:aspect-[4/3] lg:h-auto lg:rounded-xl lg:shadow-[var(--shadow-soft)]"
                    >
                        <video
                            ref="video"
                            class="absolute inset-0 size-full object-cover"
                            muted
                            playsinline
                        ></video>

                        <!-- Marco de lectura -->
                        <div
                            v-if="camera.state.value === 'live'"
                            class="pointer-events-none absolute inset-0 flex items-center justify-center"
                            aria-hidden="true"
                        >
                            <div
                                class="relative aspect-square h-[58%] max-h-52"
                            >
                                <span
                                    class="absolute top-0 left-0 size-5 rounded-tl-xl border-t-2 border-l-2 border-white/90"
                                />
                                <span
                                    class="absolute top-0 right-0 size-5 rounded-tr-xl border-t-2 border-r-2 border-white/90"
                                />
                                <span
                                    class="absolute bottom-0 left-0 size-5 rounded-bl-xl border-b-2 border-l-2 border-white/90"
                                />
                                <span
                                    class="absolute right-0 bottom-0 size-5 rounded-br-xl border-r-2 border-b-2 border-white/90"
                                />
                            </div>
                        </div>

                        <!-- Confirmación en el borde -->
                        <div
                            class="pointer-events-none absolute inset-0 border-[3px] transition-opacity duration-(--dur-control) ease-(--ease-out) lg:rounded-xl"
                            :class="
                                flash
                                    ? [flashBorder[flash], 'opacity-100']
                                    : 'border-transparent opacity-0'
                            "
                            aria-hidden="true"
                        />

                        <!-- Estado de la cámara -->
                        <div
                            v-if="camera.state.value !== 'live'"
                            class="absolute inset-0 flex flex-col items-center justify-center gap-2 bg-black/80 px-6 pt-10 text-center"
                        >
                            <template
                                v-if="camera.state.value === 'requesting'"
                            >
                                <Spinner class="size-5" />
                                <p class="text-sm text-white/80">
                                    Abriendo cámara
                                </p>
                            </template>
                            <template v-else-if="cameraNotice">
                                <p
                                    class="flex items-center gap-2 text-sm font-medium"
                                >
                                    <component
                                        :is="
                                            camera.state.value === 'idle'
                                                ? Camera
                                                : CameraOff
                                        "
                                        class="size-[18px] text-white/80"
                                        stroke-width="1.75"
                                    />
                                    {{ cameraNotice.title }}
                                </p>
                                <p
                                    class="line-clamp-3 max-w-xs text-xs text-white/70"
                                >
                                    {{ cameraNotice.text }}
                                </p>
                                <div class="mt-1 flex gap-2">
                                    <Button
                                        variant="secondary"
                                        class="h-10"
                                        @click="camera.start"
                                    >
                                        {{ cameraNotice.retry }}
                                    </Button>
                                    <Button
                                        variant="ghost"
                                        class="h-10 text-white hover:bg-white/10 hover:text-white"
                                        @click="searchOpen = true"
                                    >
                                        Por código
                                    </Button>
                                </div>
                            </template>
                        </div>

                        <!-- Sincronización y controles de cámara -->
                        <div
                            class="absolute inset-x-0 top-0 flex items-start gap-2 p-2"
                        >
                            <p
                                class="flex h-7 min-w-0 items-center gap-1.5 rounded-full bg-black/55 px-2.5 text-xs text-white/90"
                                role="status"
                            >
                                <Spinner v-if="sync.busy" class="size-3" />
                                <span
                                    v-else
                                    class="size-1.5 shrink-0 rounded-full"
                                    :class="sync.dot"
                                />
                                <span class="truncate">{{ sync.label }}</span>
                            </p>
                            <p
                                v-if="geoOn"
                                class="flex h-7 shrink-0 items-center rounded-full bg-black/55 px-2.5 text-xs text-white/90 tabular-nums"
                            >
                                {{
                                    position
                                        ? `GPS ±${position.precision} m`
                                        : 'Buscando GPS'
                                }}
                            </p>
                            <span class="flex-1" />
                            <button
                                v-if="camera.canSwitch.value"
                                type="button"
                                class="grid size-11 shrink-0 place-items-center rounded-full bg-black/55 text-white outline-none focus-visible:ring-2 focus-visible:ring-white active:scale-95"
                                aria-label="Cambiar de cámara"
                                @click="camera.switchCamera"
                            >
                                <SwitchCamera
                                    class="size-5"
                                    stroke-width="1.75"
                                />
                            </button>
                            <button
                                v-if="camera.hasFlash.value"
                                type="button"
                                class="grid size-11 shrink-0 place-items-center rounded-full outline-none focus-visible:ring-2 focus-visible:ring-white active:scale-95"
                                :class="
                                    camera.flashOn.value
                                        ? 'bg-white text-[#0e1726]'
                                        : 'bg-black/55 text-white'
                                "
                                :aria-pressed="camera.flashOn.value"
                                :aria-label="
                                    camera.flashOn.value
                                        ? 'Apagar linterna'
                                        : 'Encender linterna'
                                "
                                @click="camera.toggleFlash"
                            >
                                <Flashlight
                                    v-if="camera.flashOn.value"
                                    class="size-5"
                                    stroke-width="1.75"
                                />
                                <FlashlightOff
                                    v-else
                                    class="size-5"
                                    stroke-width="1.75"
                                />
                            </button>
                        </div>

                        <!-- Aviso de cada lectura: aparece y se va solo -->
                        <div class="absolute inset-x-2 bottom-2">
                            <Transition name="aviso">
                                <ScanFeedback
                                    v-if="feedback && feedbackOpen"
                                    :key="feedback.id"
                                    :feedback="feedback"
                                    @retry="retry"
                                />
                            </Transition>
                        </div>
                    </div>

                    <!-- Avance (escritorio: tarjeta bajo la cámara) -->
                    <section
                        v-if="!isMobile"
                        class="rounded-xl border border-border bg-card p-4 shadow-[var(--shadow-soft)]"
                        aria-label="Avance de la ronda"
                    >
                        <div class="flex items-baseline justify-between gap-3">
                            <p class="text-sm text-muted-foreground">
                                <span
                                    class="text-2xl font-semibold tracking-tight text-foreground tabular-nums"
                                    >{{ totales.escaneados }}</span
                                >
                                de {{ totales.esperados }} encontrados
                            </p>
                            <p
                                class="text-sm font-medium text-muted-foreground tabular-nums"
                            >
                                {{ totales.porcentaje }}%
                            </p>
                        </div>
                        <!-- La barra avanza con transform (scaleX), no con el ancho. -->
                        <div
                            class="mt-2 h-1.5 overflow-hidden rounded-full bg-muted"
                            role="progressbar"
                            :aria-valuenow="totales.escaneados"
                            :aria-valuemin="0"
                            :aria-valuemax="totales.esperados"
                            aria-label="Avance de la ronda"
                        >
                            <div
                                class="h-full origin-left bg-primary transition-transform duration-(--dur-panel) ease-(--ease-out)"
                                :style="{ transform: `scaleX(${avance})` }"
                            />
                        </div>
                        <div
                            class="mt-3 grid grid-cols-4 divide-x divide-border rounded-lg border border-border"
                        >
                            <button
                                v-for="r in resumen"
                                :key="r.key"
                                type="button"
                                class="min-w-0 px-2 py-2 text-left first:rounded-l-lg last:rounded-r-lg hover:bg-accent"
                                :aria-label="`${r.label}: ${r.value}. Ver lista`"
                                @click="tab = r.key"
                            >
                                <span
                                    class="flex items-center gap-1 text-[11px] text-muted-foreground"
                                >
                                    <span
                                        class="size-1.5 shrink-0 rounded-full"
                                        :class="r.dot"
                                    />
                                    <span class="truncate">{{ r.label }}</span>
                                </span>
                                <span
                                    class="mt-0.5 block text-base leading-tight font-semibold tabular-nums"
                                    >{{ r.value }}</span
                                >
                            </button>
                        </div>
                    </section>
                </div>

                <!-- Listas. En móvil, todo lo que va bajo la cámara se desplaza junto. -->
                <section
                    class="min-h-0 flex-1 overflow-y-auto overscroll-contain bg-card lg:overflow-hidden lg:rounded-xl lg:border lg:border-border lg:shadow-[var(--shadow-soft)]"
                >
                    <div
                        v-if="isMobile"
                        class="border-b border-border px-4 py-3"
                    >
                        <div class="flex items-baseline justify-between gap-3">
                            <p class="text-sm text-muted-foreground">
                                <span
                                    class="text-2xl font-semibold tracking-tight text-foreground tabular-nums"
                                    >{{ totales.escaneados }}</span
                                >
                                de {{ totales.esperados }} encontrados
                            </p>
                            <p
                                class="text-sm font-medium text-muted-foreground tabular-nums"
                            >
                                {{ totales.porcentaje }}%
                            </p>
                        </div>
                        <!-- La barra avanza con transform (scaleX), no con el ancho. -->
                        <div
                            class="mt-2 h-1.5 overflow-hidden rounded-full bg-muted"
                            role="progressbar"
                            :aria-valuenow="totales.escaneados"
                            :aria-valuemin="0"
                            :aria-valuemax="totales.esperados"
                            aria-label="Avance de la ronda"
                        >
                            <div
                                class="h-full origin-left bg-primary transition-transform duration-(--dur-panel) ease-(--ease-out)"
                                :style="{ transform: `scaleX(${avance})` }"
                            />
                        </div>
                        <div
                            class="mt-3 grid grid-cols-4 divide-x divide-border rounded-lg border border-border"
                        >
                            <button
                                v-for="r in resumen"
                                :key="r.key"
                                type="button"
                                class="min-w-0 px-2 py-2 text-left first:rounded-l-lg last:rounded-r-lg hover:bg-accent"
                                :aria-label="`${r.label}: ${r.value}. Ver lista`"
                                @click="tab = r.key"
                            >
                                <span
                                    class="flex items-center gap-1 text-[11px] text-muted-foreground"
                                >
                                    <span
                                        class="size-1.5 shrink-0 rounded-full"
                                        :class="r.dot"
                                    />
                                    <span class="truncate">{{ r.label }}</span>
                                </span>
                                <span
                                    class="mt-0.5 block text-base leading-tight font-semibold tabular-nums"
                                    >{{ r.value }}</span
                                >
                            </button>
                        </div>
                    </div>

                    <!-- Última lectura -->
                    <div
                        class="flex min-h-14 items-center gap-3 border-b border-border px-3 py-2"
                    >
                        <span
                            class="grid size-9 shrink-0 place-items-center rounded-md bg-muted text-ink-3"
                            aria-hidden="true"
                        >
                            <Package class="size-4" stroke-width="1.75" />
                        </span>
                        <div v-if="ultima" class="min-w-0 flex-1">
                            <p class="truncate text-sm">
                                <template v-if="ultima.asset">{{
                                    ultima.asset.name
                                }}</template>
                                <span
                                    v-else
                                    class="font-mono text-xs text-muted-foreground"
                                    >{{ ultima.valor_leido }}</span
                                >
                            </p>
                            <p
                                class="flex items-center gap-1.5 text-xs text-muted-foreground tabular-nums"
                            >
                                <span
                                    class="size-1.5 shrink-0 rounded-full"
                                    :class="
                                        dots[ultima.resultado.color] ??
                                        dots.gray
                                    "
                                />
                                <span class="truncate">
                                    {{ ultima.resultado.label }}
                                    <template v-if="ultima.asset">
                                        · {{ ultima.asset.internal_code }}
                                    </template>
                                    · {{ formatHora(ultima.created_at, true) }}
                                </span>
                            </p>
                        </div>
                        <p v-else class="flex-1 text-sm text-muted-foreground">
                            Apunta a una etiqueta; se guarda sola.
                        </p>
                        <span
                            v-if="ultima"
                            class="shrink-0 text-[11px] text-ink-3"
                            >Última lectura</span
                        >
                    </div>

                    <!-- Condición (opcional, tras una lectura nueva) -->
                    <div
                        v-if="condicionTarget"
                        class="space-y-2 border-b border-border px-3 py-3"
                    >
                        <div class="flex items-center gap-2">
                            <p
                                class="min-w-0 flex-1 truncate text-xs text-muted-foreground tabular-nums"
                            >
                                Condición de
                                {{ condicionTarget.asset?.internal_code }}
                            </p>
                            <button
                                type="button"
                                class="-my-2 h-11 shrink-0 rounded-md px-2 text-xs text-muted-foreground hover:text-foreground"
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
                                        'flex h-11 items-center justify-center gap-1.5 rounded-md border text-sm font-medium disabled:opacity-60',
                                        condicionSel === c.value
                                            ? 'border-primary bg-primary-soft text-foreground'
                                            : 'border-border bg-card text-muted-foreground hover:bg-accent',
                                    )
                                "
                                @click="guardarCondicion(c.value)"
                            >
                                <span
                                    class="size-1.5 rounded-full"
                                    :class="dots[c.color] ?? dots.gray"
                                />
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
                                class="h-11 w-full"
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

                    <!-- Segmentos -->
                    <div
                        class="sticky top-0 z-10 flex [scrollbar-width:none] overflow-x-auto border-b border-border bg-card px-1"
                        role="tablist"
                        aria-label="Activos de la ronda"
                    >
                        <button
                            v-for="t in tabs"
                            :key="t.key"
                            type="button"
                            role="tab"
                            :aria-selected="tab === t.key"
                            :class="
                                cn(
                                    '-mb-px flex h-11 shrink-0 items-center gap-1.5 border-b-2 px-2.5 text-sm whitespace-nowrap',
                                    tab === t.key
                                        ? 'border-primary font-medium text-foreground'
                                        : 'border-transparent text-muted-foreground hover:text-foreground',
                                )
                            "
                            @click="tab = t.key"
                        >
                            {{ t.label }}
                            <span
                                v-if="t.count !== null"
                                class="text-xs font-normal text-ink-3 tabular-nums"
                                >{{ t.count }}</span
                            >
                        </button>
                    </div>

                    <!-- Pendientes / Faltantes -->
                    <template
                        v-if="tab === 'pendientes' || tab === 'faltantes'"
                    >
                        <p
                            v-if="
                                (tab === 'pendientes' ? porLeer : faltantes)
                                    .length === 0
                            "
                            class="flex flex-col items-center gap-2 px-6 py-10 text-center text-sm text-muted-foreground"
                        >
                            <CircleCheck
                                class="size-5 text-ink-3"
                                stroke-width="1.75"
                            />
                            {{
                                tab === 'pendientes'
                                    ? 'No quedan pendientes'
                                    : 'Nada marcado como no localizado'
                            }}
                        </p>
                        <PendientesList
                            v-else
                            :activos="
                                tab === 'pendientes' ? porLeer : faltantes
                            "
                            :disabled="marcando"
                            @marcar="abrirMarca"
                        />
                    </template>

                    <!-- Encontrados / Diferencias -->
                    <template
                        v-else-if="
                            tab === 'encontrados' || tab === 'diferencias'
                        "
                    >
                        <p
                            v-if="
                                (tab === 'encontrados'
                                    ? encontrados
                                    : diferencias
                                ).length === 0
                            "
                            class="px-6 py-10 text-center text-sm text-muted-foreground"
                        >
                            {{
                                tab === 'encontrados'
                                    ? 'Aún no hay encontrados'
                                    : 'Sin diferencias'
                            }}
                        </p>
                        <TransitionGroup
                            v-else
                            :key="tab"
                            tag="ul"
                            name="fila"
                            class="divide-y divide-border"
                        >
                            <li
                                v-for="a in tab === 'encontrados'
                                    ? encontrados
                                    : diferencias"
                                :key="a.id"
                                class="flex min-h-14 items-center gap-3 px-3 py-1.5"
                            >
                                <span
                                    class="grid size-9 shrink-0 place-items-center rounded-md bg-muted text-ink-3"
                                    aria-hidden="true"
                                >
                                    <Package
                                        class="size-4"
                                        stroke-width="1.75"
                                    />
                                </span>
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm">
                                        {{ a.asset?.name }}
                                    </p>
                                    <p
                                        class="truncate text-xs text-muted-foreground tabular-nums"
                                    >
                                        {{ a.asset?.internal_code }}
                                        <template v-if="a.escaneado_en">
                                            ·
                                            {{ formatHora(a.escaneado_en) }}
                                        </template>
                                        <template v-if="a.condicion">
                                            · {{ a.condicion.label }}
                                        </template>
                                    </p>
                                    <p
                                        v-if="tab === 'diferencias'"
                                        class="truncate text-xs text-ink-3"
                                    >
                                        {{ detalleDiferencia(a) }}
                                    </p>
                                </div>
                                <StatusBadge
                                    :label="a.estado.label"
                                    :color="a.estado.color"
                                />
                            </li>
                        </TransitionGroup>
                    </template>

                    <!-- Lecturas -->
                    <template v-else>
                        <p
                            v-if="recientes.length === 0"
                            class="px-6 py-10 text-center text-sm text-muted-foreground"
                        >
                            Sin lecturas todavía
                        </p>
                        <ol v-else class="divide-y divide-border">
                            <li
                                v-for="e in recientes"
                                :key="e.id"
                                class="flex min-h-14 items-center gap-3 px-3 py-1.5"
                            >
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm">
                                        <template v-if="e.asset">{{
                                            e.asset.name
                                        }}</template>
                                        <span
                                            v-else
                                            class="font-mono text-xs text-muted-foreground"
                                            >{{ e.valor_leido }}</span
                                        >
                                    </p>
                                    <p
                                        class="truncate text-xs text-muted-foreground tabular-nums"
                                    >
                                        {{ formatHora(e.created_at, true) }}
                                        <template v-if="e.asset">
                                            · {{ e.asset.internal_code }}
                                        </template>
                                        · {{ e.usuario }} ·
                                        {{
                                            e.origen === 'manual'
                                                ? 'manual'
                                                : 'cámara'
                                        }}
                                    </p>
                                </div>
                                <StatusBadge
                                    :label="e.resultado.label"
                                    :color="e.resultado.color"
                                />
                            </li>
                        </ol>
                    </template>
                </section>
            </div>

            <!-- Acciones (móvil) -->
            <footer
                v-if="isMobile"
                class="flex shrink-0 gap-2 border-t border-border bg-card px-3 pt-2 pb-[max(0.5rem,env(safe-area-inset-bottom))]"
            >
                <Button
                    variant="outline"
                    class="h-11 flex-1"
                    @click="searchOpen = true"
                >
                    <Keyboard stroke-width="1.75" />
                    Por código
                </Button>
                <Button class="h-11 flex-1" @click="terminarOpen = true">
                    <Flag stroke-width="1.75" />
                    Terminar ronda
                </Button>
            </footer>
        </div>
    </Teleport>

    <!-- Búsqueda manual -->
    <Sheet v-model:open="searchOpen">
        <SheetContent side="bottom" class="max-h-[85dvh] gap-0">
            <SheetHeader>
                <SheetTitle>Registrar por código</SheetTitle>
                <SheetDescription>
                    Código interno o nombre, si la etiqueta no se lee.
                </SheetDescription>
            </SheetHeader>
            <form
                class="space-y-2 px-4 pb-4"
                @submit.prevent="registrarManual(searchText)"
            >
                <div class="flex gap-2">
                    <Input
                        v-model="searchText"
                        class="h-11 text-base"
                        placeholder="CML-LAP-0012"
                        autocomplete="off"
                        autocapitalize="characters"
                        spellcheck="false"
                        enterkeyhint="go"
                        aria-label="Código del activo"
                    />
                    <Button
                        type="submit"
                        class="h-11"
                        :disabled="!searchText.trim()"
                        >Registrar</Button
                    >
                </div>
                <ul
                    v-if="sugerencias.length > 0"
                    class="max-h-72 divide-y divide-border overflow-y-auto rounded-lg border border-border"
                >
                    <li v-for="s in sugerencias" :key="s.id">
                        <button
                            type="button"
                            class="flex min-h-12 w-full items-center gap-3 px-3 py-2 text-left hover:bg-accent"
                            @click="registrarManual(s.asset!.public_id)"
                        >
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm">
                                    {{ s.asset?.name }}
                                </p>
                                <p
                                    class="truncate text-xs text-muted-foreground tabular-nums"
                                >
                                    {{ s.asset?.internal_code }} ·
                                    {{ s.asset?.area ?? 'Sin área' }}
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
            <dl
                class="grid grid-cols-3 divide-x divide-border rounded-lg border border-border text-sm"
            >
                <div class="px-3 py-2.5">
                    <dt class="text-xs text-muted-foreground">Encontrados</dt>
                    <dd class="mt-0.5 text-lg font-semibold tabular-nums">
                        {{ totales.escaneados
                        }}<span class="text-sm font-normal text-ink-3">
                            / {{ totales.esperados }}</span
                        >
                    </dd>
                </div>
                <div class="px-3 py-2.5">
                    <dt class="text-xs text-muted-foreground">Fuera de ruta</dt>
                    <dd class="mt-0.5 text-lg font-semibold tabular-nums">
                        {{ totales.fuera_de_ruta }}
                    </dd>
                </div>
                <div class="px-3 py-2.5">
                    <dt class="text-xs text-muted-foreground">
                        No localizados
                    </dt>
                    <dd
                        :class="
                            cn(
                                'mt-0.5 text-lg font-semibold tabular-nums',
                                totales.pendientes + totales.no_localizados >
                                    0 && 'text-destructive',
                            )
                        "
                    >
                        {{ totales.pendientes + totales.no_localizados }}
                    </dd>
                </div>
            </dl>
            <p
                v-if="totales.pendientes > 0"
                class="text-sm text-muted-foreground"
            >
                Los pendientes ({{ totales.pendientes }}) quedarán como no
                localizados.
            </p>
            <p v-if="queue.length > 0" class="text-sm text-warning">
                Hay {{ queue.length }}
                {{ queue.length === 1 ? 'lectura' : 'lecturas' }} por enviar.
                Espera a tener conexión para terminar.
            </p>
            <AlertDialogFooter>
                <AlertDialogCancel class="h-11" :disabled="terminando"
                    >Seguir escaneando</AlertDialogCancel
                >
                <AlertDialogAction
                    class="h-11"
                    :disabled="terminando || queue.length > 0"
                    @click.prevent="terminar"
                >
                    <Spinner v-if="terminando" />
                    Terminar ronda
                </AlertDialogAction>
            </AlertDialogFooter>
        </AlertDialogContent>
    </AlertDialog>
</template>

<style scoped>
/* Aviso de lectura: entra desde abajo; el anterior se desvanece en su sitio. */
.aviso-enter-active {
    transition:
        transform var(--dur-panel) var(--ease-spring),
        opacity var(--dur-control) var(--ease-out);
}
.aviso-leave-active {
    position: absolute;
    inset: auto 0 0 0;
    transition: opacity var(--dur-micro) var(--ease-out);
}
.aviso-enter-from {
    transform: translateY(12px);
    opacity: 0;
}
.aviso-leave-to {
    opacity: 0;
}

/* Filas que entran o cambian de lugar al registrar. */
.fila-enter-active {
    transition:
        transform var(--dur-panel) var(--ease-out),
        opacity var(--dur-panel) var(--ease-out);
}
.fila-move {
    transition: transform var(--dur-panel) var(--ease-out);
}
.fila-enter-from {
    transform: translateY(-6px);
    opacity: 0;
}
</style>
