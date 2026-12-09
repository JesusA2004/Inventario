<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    Camera,
    CameraOff,
    ChevronRight,
    ClipboardCheck,
    Flashlight,
    FlashlightOff,
    Keyboard,
    MapPin,
    Package,
    QrCode,
    ShieldAlert,
    SwitchCamera,
    UserRound,
    WifiOff,
    X,
} from '@lucide/vue';
import type { LucideIcon } from '@lucide/vue';
import { useEventListener, useMediaQuery } from '@vueuse/core';
import { computed, nextTick, ref, useTemplateRef, watch } from 'vue';
import { toast } from 'vue-sonner';
import PageHeader from '@/components/PageHeader.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import { haptic } from '@/composables/useHaptics';
import { qrCameraNotices, useQrCamera } from '@/composables/useQrCamera';
import type { QrCameraState } from '@/composables/useQrCamera';
import { postJson } from '@/lib/http';
import { dashboard } from '@/routes';

type Audit = { id: number; name: string };
type AssetInfo = {
    public_id: string;
    internal_code: string;
    name: string;
    type: string | null;
    status: { value: string; label: string; color: string } | null;
    photo_url: string | null;
    branch: string | null;
    department: string | null;
    responsible: string | null;
};

type Outcome =
    | { kind: 'found'; asset: AssetInfo }
    /** `foreign`: un QR que no es una etiqueta de inventario. */
    | { kind: 'unknown'; code: string; foreign: boolean }
    | { kind: 'error'; code: string };

const props = defineProps<{
    audit: Audit | null;
    activeAudits: Audit[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Escanear', href: '/escanear' }],
    },
});

/** Mismo código leído otra vez dentro de esta ventana: se ignora. */
const REPEAT_WINDOW_MS = 3000;

// En el celular el escáner va a pantalla completa (sobre la barra inferior
// de la app, que queda visible); en escritorio es un visor con panel.
const isMobile = useMediaQuery('(max-width: 767.98px)');

const rootRef = useTemplateRef<HTMLDivElement>('root');
const videoRef = useTemplateRef<HTMLVideoElement>('video');
const manualInput = useTemplateRef<InstanceType<typeof Input>>('manualField');

const outcome = ref<Outcome | null>(null);
const looking = ref(false);
const manualOpen = ref(false);
const manualText = ref('');
const history = ref<AssetInfo[]>([]);

const marking = ref(false);
const showIssueForm = ref(false);
const issueStatus = ref('ubicacion_incorrecta');
const issueComment = ref('');
const markedCount = ref(0);

let lastKey = '';
let lastAt = 0;
let lookupSeq = 0;

const camera = useQrCamera(videoRef, onDecoded, { maxScansPerSecond: 8 });

const panelOpen = computed(
    () => outcome.value !== null || looking.value || manualOpen.value,
);

/** URL de la etiqueta (…/a/{id}) o el identificador público tal cual. */
function extractPublicId(text: string): string | null {
    const match = text.match(/\/a\/([^/?#\s]+)/);

    if (match) {
        return match[1];
    }

    if (/^[a-zA-Z0-9]{20,30}$/.test(text.trim())) {
        return text.trim();
    }

    return null;
}

function onDecoded(text: string) {
    if (panelOpen.value) {
        return;
    }

    const publicId = extractPublicId(text);
    const key = (publicId ?? text.trim()).toUpperCase();
    const now = Date.now();

    if (key === lastKey && now - lastAt < REPEAT_WINDOW_MS) {
        return;
    }

    lastKey = key;
    lastAt = now;
    camera.freeze();

    if (!publicId) {
        haptic('error');
        outcome.value = {
            kind: 'unknown',
            code: text.trim().slice(0, 80),
            foreign: true,
        };

        return;
    }

    haptic('success');
    void lookup(publicId, false);
}

async function lookup(code: string, vibrate: boolean) {
    const seq = ++lookupSeq;

    looking.value = true;
    outcome.value = null;

    let next: Outcome;

    try {
        const response = await fetch(
            `/escanear/activo/${encodeURIComponent(code)}`,
            {
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            },
        );

        if (response.status === 404) {
            next = { kind: 'unknown', code, foreign: false };
        } else if (!response.ok) {
            next = { kind: 'error', code };
        } else {
            const data = (await response.json()) as {
                found: boolean;
                asset?: AssetInfo;
            };

            next =
                data.found && data.asset
                    ? { kind: 'found', asset: data.asset }
                    : { kind: 'unknown', code, foreign: false };
        }
    } catch {
        next = { kind: 'error', code };
    }

    // El usuario siguió escaneando antes de que llegara la respuesta.
    if (seq !== lookupSeq) {
        return;
    }

    looking.value = false;
    outcome.value = next;

    if (next.kind === 'found') {
        remember(next.asset);

        if (vibrate) {
            haptic('success');
        }
    } else {
        haptic('error');
    }
}

function remember(asset: AssetInfo) {
    history.value = [
        asset,
        ...history.value.filter((a) => a.public_id !== asset.public_id),
    ].slice(0, 6);
}

function showFromHistory(asset: AssetInfo) {
    lookupSeq++;
    looking.value = false;
    manualOpen.value = false;
    camera.freeze();
    outcome.value = { kind: 'found', asset };
}

function resetIssue() {
    showIssueForm.value = false;
    issueStatus.value = 'ubicacion_incorrecta';
    issueComment.value = '';
}

/** Cierra el resultado y vuelve a leer, sin salir de la pantalla. */
function resumeScanning() {
    lookupSeq++;
    looking.value = false;
    outcome.value = null;
    manualOpen.value = false;
    resetIssue();
    // La cámara sigue apuntando a la misma etiqueta: no la releas enseguida.
    lastAt = Date.now();
    void camera.resume();
}

async function openManual() {
    lookupSeq++;
    looking.value = false;
    outcome.value = null;
    resetIssue();

    if (isMobile.value) {
        manualOpen.value = true;
    } else {
        // En escritorio el campo siempre está a la vista: la cámara sigue.
        lastAt = Date.now();
        void camera.resume();
    }

    await nextTick();
    (manualInput.value?.$el as HTMLInputElement | undefined)?.focus();
}

function closeManual() {
    manualOpen.value = false;
    manualText.value = '';
    lastAt = Date.now();
    void camera.resume();
}

function submitManual() {
    const text = manualText.value.trim();

    if (!text) {
        return;
    }

    manualText.value = '';
    manualOpen.value = false;
    camera.freeze();
    void lookup(extractPublicId(text) ?? text, true);
}

function retryLookup() {
    if (outcome.value?.kind === 'error') {
        void lookup(outcome.value.code, true);
    }
}

async function markFound(status: string, comment: string) {
    if (outcome.value?.kind !== 'found' || !props.audit) {
        return;
    }

    marking.value = true;

    try {
        await postJson(`/auditorias/${props.audit.id}/marcar`, {
            asset_public_id: outcome.value.asset.public_id,
            status,
            comment: comment || null,
        });
        markedCount.value += 1;
        haptic('success');
        resumeScanning();
    } catch (error) {
        haptic('error');
        toast.error(
            (error as { message?: string }).message ??
                'No se pudo registrar. Revisa la conexión e intenta de nuevo.',
        );
    } finally {
        marking.value = false;
    }
}

function goToAudit(auditId: string) {
    router.visit('/escanear', { data: { audit_id: auditId } });
}

function close() {
    if (window.history.length > 1) {
        window.history.back();
    } else {
        router.visit(dashboard());
    }
}

function location(asset: AssetInfo): string {
    return (
        [asset.branch, asset.department].filter(Boolean).join(' · ') ||
        'Sin ubicación'
    );
}

// --- Estados de la cámara ---------------------------------------------------
const noticeIcons: Partial<Record<QrCameraState, LucideIcon>> = {
    idle: Camera,
    insecure: ShieldAlert,
};

const notice = computed(() => {
    const found = qrCameraNotices[camera.state.value];

    return found
        ? { ...found, icon: noticeIcons[camera.state.value] ?? CameraOff }
        : null;
});

const frameState = computed(() => {
    if (outcome.value?.kind === 'found' || looking.value) {
        return 'is-hit';
    }

    if (outcome.value) {
        return 'is-miss';
    }

    return camera.state.value === 'live' ? 'is-live' : '';
});

const hint = computed(() => {
    if (looking.value) {
        return 'Buscando el activo';
    }

    if (camera.state.value === 'requesting') {
        return 'Abriendo cámara';
    }

    return 'Apunta a la etiqueta';
});

// --- Teclado en pantalla (iOS no encoge la página al abrirlo) ---------------
const lift = ref(0);

function updateLift() {
    const viewport = window.visualViewport;

    if (!viewport || !rootRef.value || !isMobile.value || !manualOpen.value) {
        lift.value = 0;

        return;
    }

    const covered = window.innerHeight - (viewport.height + viewport.offsetTop);
    const below =
        window.innerHeight - rootRef.value.getBoundingClientRect().bottom;

    lift.value = Math.max(0, Math.round(covered - below));
}

if (typeof window !== 'undefined' && window.visualViewport) {
    useEventListener(window.visualViewport, 'resize', updateLift);
    useEventListener(window.visualViewport, 'scroll', updateLift);
}

watch(manualOpen, updateLift);

useEventListener('keydown', (event: KeyboardEvent) => {
    if (event.key !== 'Escape') {
        return;
    }

    if (outcome.value || looking.value) {
        resumeScanning();
    } else if (manualOpen.value && isMobile.value) {
        closeManual();
    }
});

// Al cambiar entre vista de celular y de escritorio el video se mueve en el
// documento y el navegador lo detiene: se reabre la cámara.
watch(isMobile, async () => {
    const wasOn = ['live', 'frozen'].includes(camera.state.value);

    await nextTick();

    if (wasOn) {
        camera.stop();
        await camera.start();

        if (panelOpen.value) {
            camera.freeze();
        }
    }
});
</script>

<template>
    <Head title="Escanear" />

    <div class="hidden md:mb-5 md:block">
        <PageHeader
            title="Escanear"
            description="Lee la etiqueta de un equipo para ver quién lo tiene y dónde está."
        />
    </div>

    <Teleport to="body" :disabled="!isMobile">
        <div
            ref="root"
            class="scan-root lg:grid lg:grid-cols-[minmax(0,1fr)_minmax(20rem,24rem)] lg:items-start lg:gap-5"
            :class="isMobile ? 'is-mobile' : ''"
        >
            <!-- Visor -->
            <section
                class="viewer relative overflow-hidden bg-black text-white md:mx-auto md:aspect-[4/3] md:max-h-[calc(100dvh-12rem)] md:w-full md:rounded-xl md:shadow-[var(--shadow-soft)]"
                aria-label="Cámara para leer etiquetas"
            >
                <video
                    ref="video"
                    class="absolute inset-0 size-full object-cover"
                    muted
                    playsinline
                ></video>

                <div class="scrim" aria-hidden="true" />

                <!-- Barra superior -->
                <div
                    class="absolute inset-x-0 top-0 z-10 flex items-center gap-2 px-3 pt-[calc(0.625rem+env(safe-area-inset-top))] md:pt-3"
                >
                    <button
                        type="button"
                        class="cam-btn md:hidden"
                        aria-label="Salir del escáner"
                        @click="close"
                    >
                        <X class="size-5" stroke-width="1.75" />
                    </button>

                    <div class="min-w-0 flex-1">
                        <div v-if="audit" class="text-center md:text-left">
                            <p class="truncate text-sm font-medium">
                                {{ audit.name }}
                            </p>
                            <p class="text-xs text-white/70 tabular-nums">
                                {{ markedCount }}
                                {{
                                    markedCount === 1
                                        ? 'registrado'
                                        : 'registrados'
                                }}
                            </p>
                        </div>
                        <Select
                            v-else-if="activeAudits.length > 0"
                            @update:model-value="
                                (value) => goToAudit(String(value))
                            "
                        >
                            <SelectTrigger
                                class="mx-auto h-10 max-w-56 rounded-full border-white/15 bg-black/45 text-sm text-white data-[placeholder]:text-white/90 md:mx-0 [&_svg]:text-white/70!"
                                aria-label="Auditoría"
                            >
                                <ClipboardCheck
                                    class="size-4"
                                    stroke-width="1.75"
                                />
                                <SelectValue placeholder="Sin auditoría" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="a in activeAudits"
                                    :key="a.id"
                                    :value="String(a.id)"
                                    >{{ a.name }}</SelectItem
                                >
                            </SelectContent>
                        </Select>
                    </div>

                    <button
                        v-if="camera.canSwitch.value"
                        type="button"
                        class="cam-btn"
                        aria-label="Cambiar de cámara"
                        @click="camera.switchCamera"
                    >
                        <SwitchCamera class="size-5" stroke-width="1.75" />
                    </button>
                    <button
                        v-if="camera.hasFlash.value"
                        type="button"
                        class="cam-btn"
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
                    <!-- Mantiene centrado el título cuando no hay controles. -->
                    <span
                        v-if="!camera.canSwitch.value && !camera.hasFlash.value"
                        class="size-11 md:hidden"
                        aria-hidden="true"
                    />
                </div>

                <!-- Centro: marco de lectura o estado de la cámara -->
                <div
                    class="absolute inset-0 flex flex-col items-center justify-center px-6"
                >
                    <div
                        v-if="notice"
                        class="relative z-10 flex max-w-xs flex-col items-center gap-2 text-center"
                        role="alert"
                    >
                        <span
                            class="mb-1 grid size-12 place-items-center rounded-xl bg-white/10"
                        >
                            <component
                                :is="notice.icon"
                                class="size-6"
                                stroke-width="1.75"
                            />
                        </span>
                        <p class="font-medium">{{ notice.title }}</p>
                        <p class="text-sm text-white/70">{{ notice.text }}</p>
                        <div
                            class="mt-3 flex flex-wrap items-center justify-center gap-2"
                        >
                            <Button
                                variant="secondary"
                                class="h-11 px-5"
                                @click="camera.start"
                            >
                                {{ notice.retry }}
                            </Button>
                            <Button
                                variant="ghost"
                                class="h-11 px-4 text-white hover:bg-white/10 hover:text-white md:hidden"
                                @click="openManual"
                            >
                                <Keyboard stroke-width="1.75" />
                                Teclear código
                            </Button>
                        </div>
                    </div>

                    <template v-else>
                        <div
                            class="frame"
                            :class="frameState"
                            aria-hidden="true"
                        >
                            <span class="corner tl" />
                            <span class="corner tr" />
                            <span class="corner bl" />
                            <span class="corner br" />
                        </div>
                        <p
                            class="relative z-10 mt-5 flex h-8 items-center gap-2 rounded-full bg-black/45 px-3.5 text-[13px] text-white/90"
                            role="status"
                        >
                            <Spinner
                                v-if="
                                    looking ||
                                    camera.state.value === 'requesting'
                                "
                                class="size-3.5"
                            />
                            <span
                                v-else
                                class="size-1.5 rounded-full"
                                :class="
                                    camera.state.value === 'live'
                                        ? 'bg-[#4cc38a]'
                                        : 'bg-white/50'
                                "
                            />
                            {{ hint }}
                        </p>
                    </template>
                </div>

                <!-- Control inferior (móvil): entrada manual -->
                <div
                    v-if="!notice"
                    class="absolute inset-x-0 bottom-0 z-10 flex justify-center px-4 pb-5 md:hidden"
                >
                    <button
                        type="button"
                        class="flex h-11 items-center gap-2 rounded-full bg-black/45 px-4 text-sm font-medium text-white active:bg-black/60"
                        @click="openManual"
                    >
                        <Keyboard class="size-[18px]" stroke-width="1.75" />
                        Teclear código
                    </button>
                </div>
            </section>

            <!-- Panel: resultado, entrada manual e historial de la sesión -->
            <Transition name="sheet">
                <aside
                    v-if="!isMobile || panelOpen"
                    class="panel"
                    :style="lift ? { bottom: `${lift}px` } : undefined"
                    aria-label="Resultado de la lectura"
                >
                    <div
                        class="mx-auto mb-3 h-1 w-9 rounded-full bg-input md:hidden"
                        aria-hidden="true"
                    />

                    <Transition name="swap" mode="out-in">
                        <!-- Buscando -->
                        <div
                            v-if="looking"
                            key="looking"
                            class="flex min-h-24 items-center gap-3 text-sm text-muted-foreground"
                            role="status"
                        >
                            <Spinner class="size-4" />
                            Buscando el activo…
                        </div>

                        <!-- Activo encontrado -->
                        <div
                            v-else-if="outcome?.kind === 'found'"
                            :key="`found-${outcome.asset.public_id}`"
                            role="status"
                            aria-live="polite"
                        >
                            <div class="flex items-start gap-3">
                                <img
                                    v-if="outcome.asset.photo_url"
                                    :src="outcome.asset.photo_url"
                                    alt=""
                                    class="size-12 shrink-0 rounded-md object-cover ring-1 ring-border"
                                />
                                <span
                                    v-else
                                    class="grid size-12 shrink-0 place-items-center rounded-md bg-muted text-ink-3"
                                    aria-hidden="true"
                                >
                                    <Package
                                        class="size-5"
                                        stroke-width="1.75"
                                    />
                                </span>
                                <div class="min-w-0 flex-1">
                                    <p
                                        class="line-clamp-2 text-base leading-snug font-semibold tracking-tight"
                                    >
                                        {{ outcome.asset.name }}
                                    </p>
                                    <p
                                        class="mt-0.5 truncate text-[13px] text-muted-foreground tabular-nums"
                                    >
                                        {{ outcome.asset.internal_code }}
                                        <template v-if="outcome.asset.type">
                                            · {{ outcome.asset.type }}
                                        </template>
                                    </p>
                                </div>
                                <StatusBadge
                                    v-if="outcome.asset.status"
                                    :label="outcome.asset.status.label"
                                    :color="outcome.asset.status.color"
                                />
                            </div>

                            <dl
                                class="mt-3 divide-y divide-border rounded-lg border border-border text-sm"
                            >
                                <div
                                    class="flex min-h-11 items-center gap-2.5 px-3"
                                >
                                    <UserRound
                                        class="size-4 shrink-0 text-ink-3"
                                        stroke-width="1.75"
                                        aria-hidden="true"
                                    />
                                    <dt
                                        class="w-24 shrink-0 text-[13px] text-muted-foreground"
                                    >
                                        Responsable
                                    </dt>
                                    <dd class="min-w-0 flex-1 truncate">
                                        {{
                                            outcome.asset.responsible ??
                                            'Sin responsable'
                                        }}
                                    </dd>
                                </div>
                                <div
                                    class="flex min-h-11 items-center gap-2.5 px-3"
                                >
                                    <MapPin
                                        class="size-4 shrink-0 text-ink-3"
                                        stroke-width="1.75"
                                        aria-hidden="true"
                                    />
                                    <dt
                                        class="w-24 shrink-0 text-[13px] text-muted-foreground"
                                    >
                                        Ubicación
                                    </dt>
                                    <dd class="min-w-0 flex-1 truncate">
                                        {{ location(outcome.asset) }}
                                    </dd>
                                </div>
                            </dl>

                            <!-- Con auditoría: se marca aquí mismo -->
                            <template v-if="audit">
                                <div
                                    v-if="!showIssueForm"
                                    class="mt-4 grid grid-cols-2 gap-2"
                                >
                                    <Button
                                        class="col-span-2 h-11"
                                        :disabled="marking"
                                        @click="markFound('encontrado', '')"
                                    >
                                        <Spinner v-if="marking" />
                                        Todo correcto
                                    </Button>
                                    <Button
                                        variant="outline"
                                        class="h-11"
                                        :disabled="marking"
                                        @click="showIssueForm = true"
                                    >
                                        Reportar diferencia
                                    </Button>
                                    <Button
                                        variant="ghost"
                                        class="h-11"
                                        :disabled="marking"
                                        @click="resumeScanning"
                                    >
                                        Omitir
                                    </Button>
                                </div>
                                <div v-else class="mt-4 space-y-2">
                                    <Select v-model="issueStatus">
                                        <SelectTrigger
                                            class="h-11 w-full"
                                            aria-label="Tipo de diferencia"
                                            ><SelectValue
                                        /></SelectTrigger>
                                        <SelectContent>
                                            <SelectItem
                                                value="ubicacion_incorrecta"
                                                >Ubicación
                                                incorrecta</SelectItem
                                            >
                                            <SelectItem
                                                value="responsable_incorrecto"
                                                >Responsable
                                                incorrecto</SelectItem
                                            >
                                            <SelectItem
                                                value="requiere_revision"
                                                >Requiere revisión</SelectItem
                                            >
                                            <SelectItem value="danado"
                                                >Dañado</SelectItem
                                            >
                                            <SelectItem value="no_encontrado"
                                                >No encontrado</SelectItem
                                            >
                                        </SelectContent>
                                    </Select>
                                    <Textarea
                                        v-model="issueComment"
                                        placeholder="Comentario (opcional)"
                                        aria-label="Comentario"
                                        rows="2"
                                    />
                                    <div class="grid grid-cols-2 gap-2">
                                        <Button
                                            variant="ghost"
                                            class="h-11"
                                            :disabled="marking"
                                            @click="showIssueForm = false"
                                        >
                                            Cancelar
                                        </Button>
                                        <Button
                                            class="h-11"
                                            :disabled="marking"
                                            @click="
                                                markFound(
                                                    issueStatus,
                                                    issueComment,
                                                )
                                            "
                                        >
                                            <Spinner v-if="marking" />
                                            Guardar
                                        </Button>
                                    </div>
                                </div>
                                <Link
                                    :href="`/activos/${outcome.asset.public_id}`"
                                    class="mt-3 flex h-10 items-center justify-center gap-1 rounded-md text-sm font-medium text-primary hover:bg-accent"
                                >
                                    Abrir ficha
                                    <ChevronRight
                                        class="size-4"
                                        stroke-width="1.75"
                                    />
                                </Link>
                            </template>

                            <div v-else class="mt-4 grid grid-cols-2 gap-2">
                                <Button
                                    variant="outline"
                                    class="h-11"
                                    @click="resumeScanning"
                                >
                                    Seguir escaneando
                                </Button>
                                <Button as-child class="h-11">
                                    <Link
                                        :href="`/activos/${outcome.asset.public_id}`"
                                    >
                                        Abrir ficha
                                    </Link>
                                </Button>
                            </div>
                        </div>

                        <!-- Código desconocido / sin conexión -->
                        <div
                            v-else-if="outcome"
                            :key="outcome.kind"
                            role="alert"
                        >
                            <div class="flex items-start gap-3">
                                <span
                                    class="grid size-10 shrink-0 place-items-center rounded-lg bg-muted text-muted-foreground"
                                    aria-hidden="true"
                                >
                                    <WifiOff
                                        v-if="outcome.kind === 'error'"
                                        class="size-5"
                                        stroke-width="1.75"
                                    />
                                    <QrCode
                                        v-else
                                        class="size-5"
                                        stroke-width="1.75"
                                    />
                                </span>
                                <div class="min-w-0 flex-1">
                                    <p
                                        class="flex items-center gap-2 font-semibold"
                                    >
                                        <span
                                            class="size-1.5 shrink-0 rounded-full"
                                            :class="
                                                outcome.kind === 'error'
                                                    ? 'bg-destructive'
                                                    : 'bg-warning'
                                            "
                                        />
                                        <template
                                            v-if="outcome.kind === 'error'"
                                            >No se pudo consultar</template
                                        >
                                        <template v-else-if="outcome.foreign"
                                            >No es una etiqueta de
                                            inventario</template
                                        >
                                        <template v-else
                                            >Código no registrado</template
                                        >
                                    </p>
                                    <p
                                        class="mt-0.5 text-sm text-muted-foreground"
                                    >
                                        <template
                                            v-if="outcome.kind === 'error'"
                                            >Revisa la conexión y vuelve a
                                            intentar.</template
                                        >
                                        <template v-else-if="outcome.foreign"
                                            >Ese QR pertenece a otra
                                            cosa.</template
                                        >
                                        <template v-else
                                            >Ningún activo tiene este
                                            código.</template
                                        >
                                    </p>
                                    <p
                                        class="mt-2 truncate rounded-md bg-muted px-2 py-1 font-mono text-xs text-muted-foreground"
                                    >
                                        {{ outcome.code }}
                                    </p>
                                </div>
                            </div>
                            <div class="mt-4 grid grid-cols-2 gap-2">
                                <Button
                                    v-if="outcome.kind === 'error'"
                                    variant="outline"
                                    class="h-11"
                                    @click="retryLookup"
                                >
                                    Reintentar
                                </Button>
                                <Button
                                    v-else
                                    variant="outline"
                                    class="h-11"
                                    @click="openManual"
                                >
                                    Teclear código
                                </Button>
                                <Button class="h-11" @click="resumeScanning">
                                    Seguir escaneando
                                </Button>
                            </div>
                        </div>

                        <!-- Entrada manual + historial -->
                        <div v-else key="manual">
                            <div class="flex items-center justify-between">
                                <p class="text-sm font-medium">
                                    Teclear código
                                </p>
                                <button
                                    type="button"
                                    class="-mr-2 grid size-11 place-items-center rounded-md text-ink-3 hover:bg-accent hover:text-foreground md:hidden"
                                    aria-label="Cerrar"
                                    @click="closeManual"
                                >
                                    <X class="size-4" stroke-width="1.75" />
                                </button>
                            </div>
                            <p
                                class="mb-3 text-[13px] text-muted-foreground md:mt-0.5"
                            >
                                El código impreso bajo el QR de la etiqueta.
                            </p>
                            <form
                                class="flex gap-2"
                                @submit.prevent="submitManual"
                            >
                                <Input
                                    ref="manualField"
                                    v-model="manualText"
                                    class="h-11 text-base md:text-sm"
                                    placeholder="CML-LAP-0012"
                                    autocomplete="off"
                                    autocapitalize="characters"
                                    spellcheck="false"
                                    enterkeyhint="search"
                                    aria-label="Código del activo"
                                />
                                <Button
                                    type="submit"
                                    class="h-11 px-5"
                                    :disabled="!manualText.trim()"
                                >
                                    Buscar
                                </Button>
                            </form>

                            <template v-if="history.length > 0">
                                <p
                                    class="mt-5 mb-1 text-xs font-medium text-muted-foreground"
                                >
                                    Leídos en esta sesión
                                </p>
                                <ul
                                    class="-mx-2 max-h-56 overflow-y-auto md:max-h-none"
                                >
                                    <li
                                        v-for="asset in history"
                                        :key="asset.public_id"
                                    >
                                        <button
                                            type="button"
                                            class="flex min-h-12 w-full items-center gap-3 rounded-md px-2 py-1.5 text-left hover:bg-accent"
                                            @click="showFromHistory(asset)"
                                        >
                                            <img
                                                v-if="asset.photo_url"
                                                :src="asset.photo_url"
                                                alt=""
                                                class="size-9 shrink-0 rounded-md object-cover ring-1 ring-border"
                                            />
                                            <span
                                                v-else
                                                class="grid size-9 shrink-0 place-items-center rounded-md bg-muted text-ink-3"
                                                aria-hidden="true"
                                            >
                                                <Package
                                                    class="size-4"
                                                    stroke-width="1.75"
                                                />
                                            </span>
                                            <span class="min-w-0 flex-1">
                                                <span
                                                    class="block truncate text-sm"
                                                    >{{ asset.name }}</span
                                                >
                                                <span
                                                    class="block truncate text-xs text-muted-foreground tabular-nums"
                                                    >{{
                                                        asset.internal_code
                                                    }}</span
                                                >
                                            </span>
                                            <ChevronRight
                                                class="size-4 shrink-0 text-ink-3"
                                                stroke-width="1.75"
                                            />
                                        </button>
                                    </li>
                                </ul>
                            </template>
                            <p
                                v-else
                                class="mt-5 hidden text-[13px] text-ink-3 md:block"
                            >
                                Lo que leas aparecerá aquí, sin salir de la
                                pantalla.
                            </p>
                        </div>
                    </Transition>
                </aside>
            </Transition>
        </div>
    </Teleport>
</template>

<style scoped>
/* Alto de la barra inferior de la app (MobileTabBar): 60px + borde. */
.scan-root {
    --tabbar: calc(61px + env(safe-area-inset-bottom));
    --frame: min(64vw, 40vh, 260px);
    --ok: #4cc38a;
    --warn: #e0a23a;
}

/* Móvil: cámara a sangre, por debajo de la barra inferior (z-40). */
.scan-root.is-mobile {
    position: fixed;
    inset: 0 0 var(--tabbar) 0;
    z-index: 30;
    background: #000;
}
.scan-root.is-mobile .viewer {
    position: absolute;
    inset: 0;
}

/* Velo para leer los controles sobre la imagen. */
.scrim {
    position: absolute;
    inset: 0;
    pointer-events: none;
    background:
        linear-gradient(to bottom, rgb(0 0 0 / 0.45), transparent 20%),
        linear-gradient(to top, rgb(0 0 0 / 0.45), transparent 24%);
}

.cam-btn {
    display: grid;
    width: 44px;
    height: 44px;
    flex-shrink: 0;
    place-items: center;
    border-radius: 999px;
    background: rgb(0 0 0 / 0.45);
    color: #fff;
}
.cam-btn:active {
    transform: scale(0.94);
}
.cam-btn:focus-visible {
    outline: 2px solid #fff;
    outline-offset: 2px;
}
.cam-btn[aria-pressed='true'] {
    background: #fff;
    color: #0e1726;
}

/* Marco: esquinas finas; atenúa apenas lo que queda fuera. */
.frame {
    position: relative;
    width: var(--frame);
    height: var(--frame);
    border-radius: 18px;
    box-shadow: 0 0 0 100vmax rgb(0 0 0 / 0.28);
    transition: transform var(--dur-panel) var(--ease-spring);
}
.frame.is-hit,
.frame.is-miss {
    transform: scale(0.94);
}
.corner {
    position: absolute;
    width: 26px;
    height: 26px;
    border: 2px solid #fff;
    opacity: 0.55;
    transition:
        opacity var(--dur-control) var(--ease-out),
        border-color var(--dur-control) var(--ease-out);
}
.frame.is-live .corner {
    opacity: 0.95;
}
.frame.is-hit .corner {
    opacity: 1;
    border-color: var(--ok);
}
.frame.is-miss .corner {
    opacity: 1;
    border-color: var(--warn);
}
.tl {
    top: 0;
    left: 0;
    border-right: 0;
    border-bottom: 0;
    border-top-left-radius: 18px;
}
.tr {
    top: 0;
    right: 0;
    border-left: 0;
    border-bottom: 0;
    border-top-right-radius: 18px;
}
.bl {
    bottom: 0;
    left: 0;
    border-right: 0;
    border-top: 0;
    border-bottom-left-radius: 18px;
}
.br {
    right: 0;
    bottom: 0;
    border-left: 0;
    border-top: 0;
    border-bottom-right-radius: 18px;
}

/* Panel: hoja inferior en móvil, tarjeta al lado en escritorio. */
.panel {
    border: 1px solid var(--border);
    border-radius: var(--radius-xl);
    background: var(--card);
    color: var(--card-foreground);
    padding: 1.25rem;
    box-shadow: var(--shadow-soft);
}
@media (min-width: 768px) and (max-width: 1023.98px) {
    .panel {
        margin-top: 1rem;
    }
}
.scan-root.is-mobile .panel {
    position: absolute;
    inset: auto 0 0 0;
    z-index: 20;
    max-height: 86%;
    overflow-y: auto;
    overscroll-behavior: contain;
    border-width: 0;
    border-radius: 18px 18px 0 0;
    padding: 0.625rem 1rem 1rem;
    box-shadow: var(--shadow-overlay);
}

.scan-root.is-mobile .sheet-enter-active {
    transition:
        transform var(--dur-panel) var(--ease-spring),
        opacity var(--dur-control) var(--ease-out);
}
.scan-root.is-mobile .sheet-leave-active {
    transition:
        transform var(--dur-nav) var(--ease-out),
        opacity var(--dur-nav) var(--ease-out);
}
.scan-root.is-mobile .sheet-enter-from,
.scan-root.is-mobile .sheet-leave-to {
    transform: translateY(100%);
    opacity: 0;
}

.swap-enter-active {
    transition:
        transform var(--dur-control) var(--ease-out),
        opacity var(--dur-control) var(--ease-out);
}
.swap-leave-active {
    transition: opacity var(--dur-micro) var(--ease-out);
}
.swap-enter-from {
    transform: translateY(6px);
    opacity: 0;
}
.swap-leave-to {
    opacity: 0;
}
</style>
