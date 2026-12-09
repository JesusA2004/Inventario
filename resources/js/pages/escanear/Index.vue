<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    CameraOff,
    CircleAlert,
    CircleCheck,
    ClipboardCheck,
    Flashlight,
    FlashlightOff,
    MapPin,
    ScanLine,
    ScanSearch,
    UserRound,
    X,
} from '@lucide/vue';
import QrScanner from 'qr-scanner';
import QrScannerWorkerPath from 'qr-scanner/qr-scanner-worker.min.js?url';
import { onBeforeUnmount, onMounted, ref, useTemplateRef } from 'vue';
import IconTile from '@/components/IconTile.vue';
import PageHeader from '@/components/PageHeader.vue';
import StatCard from '@/components/StatCard.vue';
import { Button } from '@/components/ui/button';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import { getJson, postJson } from '@/lib/http';
import { dashboard } from '@/routes';

QrScanner.WORKER_PATH = QrScannerWorkerPath;

type Audit = { id: number; name: string };
type AssetInfo = {
    public_id: string;
    internal_code: string;
    name: string;
    type: string | null;
    branch: string | null;
    department: string | null;
    responsible: string | null;
};

const props = defineProps<{
    audit: Audit | null;
    activeAudits: Audit[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Escanear', href: '/escanear' }],
    },
});

const videoRef = useTemplateRef<HTMLVideoElement>('video');
let scanner: QrScanner | null = null;

const cameraError = ref<string | null>(null);
const scanning = ref(false);
const foundAsset = ref<AssetInfo | null>(null);
const notFoundCode = ref<string | null>(null);
const marking = ref(false);
const showIssueForm = ref(false);
const issueStatus = ref('ubicacion_incorrecta');
const issueComment = ref('');
const markedCount = ref(0);
const hasFlash = ref(false);
const flashOn = ref(false);

function goToAudit(auditId: string) {
    window.location.href = `/escanear?audit_id=${auditId}`;
}

function close() {
    if (window.history.length > 1) {
        window.history.back();
    } else {
        router.visit(dashboard());
    }
}

function extractPublicId(text: string): string | null {
    const match = text.match(/\/a\/([^/?#]+)/);

    if (match) {
        return match[1];
    }

    if (/^[a-zA-Z0-9]{20,30}$/.test(text.trim())) {
        return text.trim();
    }

    return null;
}

async function onDecoded(text: string) {
    const publicId = extractPublicId(text);

    if (!publicId) {
        return;
    }

    scanner?.pause();
    scanning.value = false;
    navigator.vibrate?.(40);

    try {
        const result = await getJson<{ found: boolean; asset?: AssetInfo }>(
            `/escanear/activo/${publicId}`,
        );

        if (result.found && result.asset) {
            foundAsset.value = result.asset;
            notFoundCode.value = null;
        } else {
            notFoundCode.value = publicId;
            foundAsset.value = null;
        }
    } catch {
        notFoundCode.value = publicId;
    }
}

async function startScanning() {
    cameraError.value = null;

    if (!videoRef.value) {
        return;
    }

    try {
        scanner ??= new QrScanner(
            videoRef.value,
            (result) => onDecoded(result.data),
            {
                highlightScanRegion: false,
                highlightCodeOutline: true,
                maxScansPerSecond: 5,
                preferredCamera: 'environment',
            },
        );
        await scanner.start();
        scanning.value = true;
        hasFlash.value = await scanner.hasFlash().catch(() => false);
    } catch {
        cameraError.value =
            'Permite el uso de la cámara en el navegador y vuelve a intentar.';
    }
}

async function toggleFlash() {
    if (!scanner) {
        return;
    }

    await scanner.toggleFlash().catch(() => undefined);
    flashOn.value = scanner.isFlashOn();
}

function resumeScanning() {
    foundAsset.value = null;
    notFoundCode.value = null;
    showIssueForm.value = false;
    issueComment.value = '';
    scanner?.start();
    scanning.value = true;
}

async function markFound(status: string, comment: string) {
    if (!foundAsset.value || !props.audit) {
        return;
    }

    marking.value = true;

    try {
        await postJson(`/auditorias/${props.audit.id}/marcar`, {
            asset_public_id: foundAsset.value.public_id,
            status,
            comment: comment || null,
        });
        markedCount.value += 1;
        resumeScanning();
    } finally {
        marking.value = false;
    }
}

const steps = [
    { label: 'Apunta al QR', icon: ScanLine, tone: 'sky' },
    { label: 'Revisa el activo', icon: ScanSearch, tone: 'lilac' },
    {
        label: props.audit ? 'Márcalo' : 'Abre su ficha',
        icon: CircleCheck,
        tone: 'mint',
    },
] as const;

onMounted(() => {
    startScanning();
});

onBeforeUnmount(() => {
    scanner?.stop();
    scanner?.destroy();
});
</script>

<template>
    <Head title="Escanear QR" />

    <div class="hidden md:mb-6 md:block">
        <PageHeader title="Escanear" />
    </div>

    <div
        class="lg:grid lg:grid-cols-[minmax(0,34rem)_minmax(0,1fr)] lg:items-start lg:gap-6 2xl:grid-cols-[minmax(0,40rem)_minmax(0,1fr)] 2xl:gap-8"
    >
        <section
            class="scan fixed inset-0 z-50 flex flex-col overflow-hidden bg-black text-white md:relative md:inset-auto md:z-auto md:h-[min(80vh,760px)] md:rounded-[28px] md:shadow-[var(--shadow-lift)]"
            aria-label="Escáner de códigos QR"
        >
            <video
                ref="video"
                class="absolute inset-0 size-full object-cover"
                muted
                playsinline
            ></video>

            <!-- Barra superior -->
            <div
                class="relative z-10 flex items-center gap-2 px-3 pt-[calc(0.75rem+env(safe-area-inset-top))] pb-3"
            >
                <button
                    type="button"
                    class="scan-btn scan-close"
                    aria-label="Cerrar escáner"
                    @click="close"
                >
                    <X class="size-6" />
                </button>

                <div class="min-w-0 flex-1 text-center md:text-left">
                    <p v-if="audit" class="truncate text-sm font-semibold">
                        {{ audit.name }}
                    </p>
                    <p v-if="audit" class="text-xs text-white/70 tabular-nums">
                        {{ markedCount }}
                        {{ markedCount === 1 ? 'registrado' : 'registrados' }}
                    </p>
                    <Select
                        v-else-if="activeAudits.length > 0"
                        @update:model-value="
                            (value) => goToAudit(String(value))
                        "
                    >
                        <SelectTrigger
                            class="mx-auto h-10 max-w-60 rounded-full border-white/20 bg-black/40 text-white backdrop-blur data-[placeholder]:text-white/90 md:mx-0 [&_svg]:text-white/80!"
                            aria-label="Auditoría"
                        >
                            <ClipboardCheck class="size-4" />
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
                    <p v-else class="text-sm font-semibold">Escanear</p>
                </div>

                <button
                    v-if="hasFlash"
                    type="button"
                    class="scan-btn"
                    :aria-pressed="flashOn"
                    :aria-label="
                        flashOn ? 'Apagar linterna' : 'Encender linterna'
                    "
                    @click="toggleFlash"
                >
                    <FlashlightOff v-if="flashOn" class="size-6" />
                    <Flashlight v-else class="size-6" />
                </button>
                <span v-else class="size-11 md:hidden" aria-hidden="true" />
            </div>

            <!-- Visor -->
            <div class="relative z-0 flex flex-1 items-center justify-center">
                <div
                    v-if="!cameraError"
                    class="frame"
                    :class="{ 'is-live': scanning }"
                    aria-hidden="true"
                >
                    <span class="corner tl" />
                    <span class="corner tr" />
                    <span class="corner bl" />
                    <span class="corner br" />
                </div>

                <div
                    v-else
                    class="relative z-10 mx-6 flex max-w-xs flex-col items-center gap-3 text-center"
                    role="alert"
                >
                    <span
                        class="grid size-14 place-items-center rounded-2xl bg-white/10"
                    >
                        <CameraOff class="size-7" />
                    </span>
                    <p class="text-lg font-semibold">Cámara bloqueada</p>
                    <p class="text-sm text-white/75">{{ cameraError }}</p>
                    <Button
                        class="mt-2 h-12 rounded-2xl px-6"
                        @click="startScanning"
                    >
                        Reintentar
                    </Button>
                </div>
            </div>

            <!-- Indicación / resultado -->
            <div
                class="relative z-10 px-3 pb-[calc(1rem+env(safe-area-inset-bottom))] md:pb-4"
            >
                <p
                    v-if="scanning && !cameraError"
                    class="mx-auto mb-4 w-fit rounded-full bg-black/45 px-4 py-2 text-sm backdrop-blur"
                >
                    Apunta al código QR
                </p>

                <Transition name="sheet">
                    <div
                        v-if="notFoundCode"
                        class="result"
                        role="status"
                        aria-live="polite"
                    >
                        <div class="flex items-center gap-3">
                            <IconTile
                                :icon="CircleAlert"
                                tone="rose"
                                size="lg"
                                class="tile-pop"
                            />
                            <div class="min-w-0">
                                <p class="font-semibold">
                                    Código no registrado
                                </p>
                                <p class="text-sm text-muted-foreground">
                                    Sin activo con esta etiqueta.
                                </p>
                            </div>
                        </div>
                        <Button
                            class="mt-4 h-12 w-full rounded-2xl text-base"
                            @click="resumeScanning"
                        >
                            Escanear otro
                        </Button>
                    </div>

                    <div
                        v-else-if="foundAsset"
                        class="result"
                        role="status"
                        aria-live="polite"
                    >
                        <div class="flex items-start gap-3">
                            <IconTile
                                :icon="CircleCheck"
                                tone="mint"
                                size="lg"
                                class="tile-pop"
                            />
                            <div class="min-w-0 flex-1">
                                <p
                                    class="truncate text-lg leading-tight font-semibold tracking-[-0.02em]"
                                >
                                    {{ foundAsset.name }}
                                </p>
                                <p
                                    class="mt-0.5 text-sm text-muted-foreground tabular-nums"
                                >
                                    {{ foundAsset.internal_code }}
                                    <template v-if="foundAsset.type">
                                        &nbsp;&middot;&nbsp;{{
                                            foundAsset.type
                                        }}
                                    </template>
                                </p>
                            </div>
                        </div>

                        <dl class="mt-3 grid gap-2 text-sm">
                            <div class="flex items-center gap-2.5">
                                <dt class="sr-only">Ubicación</dt>
                                <IconTile
                                    :icon="MapPin"
                                    tone="aqua"
                                    size="sm"
                                />
                                <dd class="truncate">
                                    {{ foundAsset.branch ?? 'Sin sucursal'
                                    }}<template v-if="foundAsset.department">
                                        / {{ foundAsset.department }}</template
                                    >
                                </dd>
                            </div>
                            <div class="flex items-center gap-2.5">
                                <dt class="sr-only">Responsable</dt>
                                <IconTile
                                    :icon="UserRound"
                                    tone="peach"
                                    size="sm"
                                />
                                <dd class="truncate">
                                    {{
                                        foundAsset.responsible ??
                                        'Sin responsable'
                                    }}
                                </dd>
                            </div>
                        </dl>

                        <template v-if="audit">
                            <div v-if="!showIssueForm" class="mt-4 grid gap-2">
                                <Button
                                    class="h-12 rounded-2xl text-base"
                                    :disabled="marking"
                                    @click="markFound('encontrado', '')"
                                >
                                    Todo correcto
                                </Button>
                                <Button
                                    variant="ghost"
                                    class="h-11 rounded-2xl"
                                    @click="showIssueForm = true"
                                >
                                    Reportar diferencia
                                </Button>
                            </div>
                            <div v-else class="mt-4 space-y-3">
                                <Select v-model="issueStatus">
                                    <SelectTrigger
                                        class="h-12 w-full rounded-xl"
                                        aria-label="Tipo de diferencia"
                                        ><SelectValue
                                    /></SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="ubicacion_incorrecta"
                                            >Ubicación incorrecta</SelectItem
                                        >
                                        <SelectItem
                                            value="responsable_incorrecto"
                                            >Responsable incorrecto</SelectItem
                                        >
                                        <SelectItem value="requiere_revision"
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
                                    class="rounded-xl"
                                />
                                <div class="grid grid-cols-2 gap-2">
                                    <Button
                                        variant="ghost"
                                        class="h-12 rounded-2xl"
                                        @click="showIssueForm = false"
                                    >
                                        Cancelar
                                    </Button>
                                    <Button
                                        class="h-12 rounded-2xl"
                                        :disabled="marking"
                                        @click="
                                            markFound(issueStatus, issueComment)
                                        "
                                    >
                                        Guardar
                                    </Button>
                                </div>
                            </div>
                        </template>

                        <div
                            v-else
                            class="mt-4 grid grid-cols-[1fr_auto] gap-2"
                        >
                            <Button as-child class="h-12 rounded-2xl text-base">
                                <Link
                                    :href="`/activos/${foundAsset.public_id}`"
                                >
                                    Ver ficha
                                </Link>
                            </Button>
                            <Button
                                variant="ghost"
                                class="h-12 rounded-2xl px-4"
                                @click="resumeScanning"
                            >
                                Escanear otro
                            </Button>
                        </div>
                    </div>
                </Transition>
            </div>
        </section>

        <!-- Escritorio: apoyo visual junto al visor -->
        <aside class="hidden flex-col gap-4 lg:flex" aria-label="Resumen">
            <StatCard
                v-if="audit"
                :title="audit.name"
                :value="markedCount"
                :icon="ClipboardCheck"
                tone="mint"
                hint="Registrados en esta sesión"
            />
            <ol class="grid gap-3 xl:grid-cols-3">
                <li
                    v-for="(step, i) in steps"
                    :key="step.label"
                    class="flex items-center gap-3 rounded-2xl border border-border bg-card p-4 shadow-[var(--shadow-soft)] xl:flex-col xl:items-start"
                >
                    <IconTile :icon="step.icon" :tone="step.tone" size="lg" />
                    <p class="font-medium">
                        <span class="text-muted-foreground tabular-nums"
                            >{{ i + 1 }}.</span
                        >
                        {{ step.label }}
                    </p>
                </li>
            </ol>
        </aside>
    </div>
</template>

<style scoped>
.scan {
    --frame: min(68vw, 46vh, 300px);
}
.scan::before {
    /* Degradados para que los controles se lean sobre la imagen. */
    content: '';
    position: absolute;
    inset: 0;
    z-index: 1;
    pointer-events: none;
    background:
        linear-gradient(to bottom, rgb(0 0 0 / 0.55), transparent 22%),
        linear-gradient(to top, rgb(0 0 0 / 0.55), transparent 28%);
}

.scan-btn {
    display: grid;
    width: 44px;
    height: 44px;
    flex-shrink: 0;
    place-items: center;
    border-radius: 999px;
    background: rgb(0 0 0 / 0.4);
    color: #fff;
    backdrop-filter: blur(8px);
}
@media (min-width: 768px) {
    .scan-close {
        display: none;
    }
}
.scan-btn:focus-visible {
    outline: 2px solid #fff;
    outline-offset: 2px;
}
.scan-btn[aria-pressed='true'] {
    background: #fff;
    color: #0f1b33;
}

/* Marco de enfoque: oscurece alrededor y deja una ventana con esquinas. */
.frame {
    position: relative;
    width: var(--frame);
    height: var(--frame);
    border-radius: 28px;
    box-shadow: 0 0 0 100vmax rgb(4 10 24 / 0.45);
}
.corner {
    position: absolute;
    width: 44px;
    height: 44px;
    border: 4px solid #fff;
    opacity: 0.6;
    transition:
        opacity 300ms var(--ease-out),
        border-color 300ms var(--ease-out);
}
.frame.is-live .corner {
    opacity: 1;
    border-color: var(--brand-sky);
}
.tl {
    top: 0;
    left: 0;
    border-right: 0;
    border-bottom: 0;
    border-top-left-radius: 28px;
}
.tr {
    top: 0;
    right: 0;
    border-left: 0;
    border-bottom: 0;
    border-top-right-radius: 28px;
}
.bl {
    bottom: 0;
    left: 0;
    border-right: 0;
    border-top: 0;
    border-bottom-left-radius: 28px;
}
.br {
    bottom: 0;
    right: 0;
    border-left: 0;
    border-top: 0;
    border-bottom-right-radius: 28px;
}

.result {
    border-radius: 24px;
    background: var(--card);
    color: var(--card-foreground);
    padding: 18px;
    box-shadow: 0 -10px 40px -12px rgb(0 0 0 / 0.5);
}

.sheet-enter-active {
    transition:
        transform 300ms var(--ease-out),
        opacity 200ms var(--ease-out);
}
.sheet-leave-active {
    transition:
        transform 160ms ease-in,
        opacity 160ms ease-in;
}
.sheet-enter-from,
.sheet-leave-to {
    transform: translateY(24px);
    opacity: 0;
}

.scan :deep(.code-outline-highlight) {
    stroke: var(--brand-sky) !important;
}
</style>
