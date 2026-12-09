<script setup lang="ts">
import { Head, Link, router, setLayoutProps, useForm } from '@inertiajs/vue3';
import {
    Ban,
    Barcode,
    Box,
    Building2,
    CalendarPlus,
    Camera,
    ClipboardCheck,
    Cpu,
    Download,
    Edit,
    FileText,
    FileUp,
    History,
    Images,
    LayoutGrid,
    LayoutList,
    MapPinned,
    MoreHorizontal,
    Printer,
    QrCode,
    RotateCcw,
    Shapes,
    Tag,
    UserCog,
    UserRound,
    UserRoundCheck,
    Wrench,
} from '@lucide/vue';
import type { LucideIcon } from '@lucide/vue';
import { computed, onMounted, ref } from 'vue';
import { toast } from 'vue-sonner';
import AssetHistory from '@/components/assets/AssetHistory.vue';
import ChangeLocationDialog from '@/components/assets/ChangeLocationDialog.vue';
import ChangeResponsibleDialog from '@/components/assets/ChangeResponsibleDialog.vue';
import DecommissionDialog from '@/components/assets/DecommissionDialog.vue';
import AssetPhotoGallery from '@/components/assets/photos/AssetPhotoGallery.vue';
import { takePendingPhotos } from '@/components/assets/photos/pendingPhotos';
import PhotoCaptureInputs from '@/components/assets/photos/PhotoCaptureInputs.vue';
import PhotoLightbox from '@/components/assets/photos/PhotoLightbox.vue';
import type { LightboxPhoto } from '@/components/assets/photos/PhotoLightbox.vue';
import PhotoUploadTray from '@/components/assets/photos/PhotoUploadTray.vue';
import { usePhotoUploads } from '@/components/assets/photos/usePhotoUploads';
import RegisterReviewDialog from '@/components/assets/RegisterReviewDialog.vue';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import EmptyState from '@/components/EmptyState.vue';
import IconTile from '@/components/IconTile.vue';
import LabelSizeDialog from '@/components/labels/LabelSizeDialog.vue';
import AssetFinancieroPanel from '@/components/mantenimiento/AssetFinancieroPanel.vue';
import MantenimientoList from '@/components/mantenimiento/MantenimientoList.vue';
import MantenimientoSheet from '@/components/mantenimiento/MantenimientoSheet.vue';
import type { ResponsibilitySummary } from '@/components/responsibilities/ResponsibilitiesTab.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { useCan } from '@/composables/useCan';
import type { LabelSizeKey, LabelSizesConfig } from '@/lib/labelSizes';
import type { Tone } from '@/lib/tones';
import type { FinancieroResumen } from '@/types/asset-financials';
import type {
    Mantenimiento,
    MantenimientoOptions,
} from '@/types/mantenimiento';

type Person = { id: number; full_name: string } | null;

type AssetDetail = {
    id: number;
    public_id: string;
    internal_code: string;
    name: string;
    model: string | null;
    serial_number: string | null;
    status: { value: string; label: string; color: string } | null;
    in_inventory: boolean;
    photo_url: string | null;
    company: { id: number; name: string; code: string } | null;
    branch: { id: number; name: string } | null;
    department: { id: number; name: string } | null;
    brand: { id: number; name: string } | null;
    assetType: { id: number; name: string } | null;
    currentResponsible: Person;
    deliveredByResponsible: Person;
    creator: { id: number; name: string } | null;
    components: string | null;
    specifications: string | null;
    notes: string | null;
    invoice_url: string | null;
    purchase_date: string | null;
    acquired_at: string | null;
    last_reviewed_at: string | null;
    decommissioned_at: string | null;
    decommission_reason: string | null;
    decommission_notes: string | null;
    files: {
        id: number;
        type: string;
        type_label: string;
        url: string;
        original_name: string;
        uploader: string | null;
        created_at: string;
    }[];
    movements: {
        id: number;
        type_label: string;
        field: string | null;
        old_value: string | null;
        new_value: string | null;
        comment: string | null;
        user: string | null;
        created_at: string;
    }[];
    reviews: {
        id: number;
        reviewed_at: string;
        physical_status: string;
        location_ok: boolean;
        responsible_ok: boolean;
        notes: string | null;
        user: string | null;
    }[];
    loans: {
        id: number;
        status: { value: string; label: string; color: string };
        loan_date: string;
        expected_return_date: string | null;
        actual_return_date: string | null;
        assigned_to: string | null;
        reason: string | null;
    }[];
    parts: {
        id: number;
        public_id: string;
        name: string;
        internal_code: string;
        brand: string | null;
        part_number: string | null;
        serial_number: string | null;
        assembled: boolean;
        quantity: number;
        status: { value: string; label: string; color: string };
    }[];
    // Se sigue recibiendo, pero las responsivas ahora se gestionan en People.
    responsibilities?: ResponsibilitySummary[];
};

const props = defineProps<{
    asset: AssetDetail;
    qrUrl: string;
    justCreated: boolean;
    decommissionReasons: { value: string; label: string }[];
    actionOptions: {
        branches: { id: number; name: string }[];
        departments: { id: number; name: string }[];
        responsiblePeople: { id: number; full_name: string }[];
        documentSettings: {
            default_grantor_name: string | null;
            default_grantor_position: string | null;
            auto_generate_on_assignment: boolean;
        };
        canOverrideGrantor: boolean;
        needsResponsibilityForCurrentResponsible: boolean;
        canGenerateResponsibility: boolean;
    };
    labelSizes: LabelSizesConfig;
    financiero: FinancieroResumen;
    // null cuando el usuario no tiene permiso para ver / gestionar mantenimiento.
    mantenimientos: Mantenimiento[] | null;
    mantenimientoOptions: MantenimientoOptions | null;
}>();

setLayoutProps({
    breadcrumbs: [
        { title: 'Activos', href: '/activos' },
        {
            title: props.asset.internal_code,
            href: `/activos/${props.asset.public_id}`,
        },
    ],
});

const { can } = useCan();
const canEditPhotos = computed(() => can('editar-activos'));

const tab = ref('resumen');

// ── Fotos ────────────────────────────────────────────────────────────────
// La más reciente primero: es la misma que se usa como miniatura en el
// listado (Asset::latestPhoto).
const photos = computed<LightboxPhoto[]>(() =>
    props.asset.files
        .filter((file) => file.type === 'foto')
        .sort(
            (a, b) =>
                new Date(b.created_at).getTime() -
                    new Date(a.created_at).getTime() || b.id - a.id,
        ),
);
const documents = computed(() =>
    props.asset.files.filter((file) => file.type !== 'foto'),
);

const heroPhoto = computed(
    () => photos.value[0]?.url ?? props.asset.photo_url ?? null,
);
const stripPhotos = computed(() => photos.value.slice(1, 5));
const stripExtra = computed(() => Math.max(0, photos.value.length - 5));

const capture = ref<InstanceType<typeof PhotoCaptureInputs> | null>(null);
const uploads = usePhotoUploads(() => props.asset.public_id);

function takePhotos() {
    capture.value?.openCamera();
}

const lightboxIndex = ref<number | null>(null);
const deletingPhoto = ref(false);

function deletePhoto(photo: LightboxPhoto) {
    deletingPhoto.value = true;
    router.delete(`/activos/${props.asset.public_id}/archivos/${photo.id}`, {
        preserveScroll: true,
        only: ['asset'],
        onFinish: () => (deletingPhoto.value = false),
    });
}

// ── Acción principal ─────────────────────────────────────────────────────
// Sin responsable (y todavía en inventario) lo urgente es asignarlo; si ya
// tiene, lo más común en campo es documentarlo con fotos.
const primaryIsAssign = computed(
    () => !props.asset.currentResponsible && props.asset.in_inventory,
);
const assignLabel = computed(() =>
    props.asset.currentResponsible ? 'Cambiar responsable' : 'Asignar',
);

const responsibleDialogOpen = ref(false);
const locationDialogOpen = ref(false);
const reviewDialogOpen = ref(false);
const decommissionDialogOpen = ref(false);
const reactivateConfirmOpen = ref(false);
const reactivating = ref(false);
const labelSizeDialogOpen = ref(false);
const mantenimientoSheetOpen = ref(false);

function reactivate() {
    reactivating.value = true;
    router.post(
        `/activos/${props.asset.public_id}/reactivar`,
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                reactivating.value = false;
                reactivateConfirmOpen.value = false;
            },
        },
    );
}

// Factura: se sigue pudiendo adjuntar desde la ficha sin entrar a Editar.
const invoiceInput = ref<HTMLInputElement | null>(null);
const invoiceForm = useForm<{ type: 'factura'; file: File | null }>({
    type: 'factura',
    file: null,
});

function uploadInvoice(event: Event) {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0] ?? null;

    if (!file) {
        return;
    }

    invoiceForm.file = file;
    invoiceForm.post(`/activos/${props.asset.public_id}/archivos`, {
        preserveScroll: true,
        forceFormData: true,
        onError: (errors) =>
            toast.error(errors.file ?? 'No se pudo subir la factura.'),
        onFinish: () => {
            invoiceForm.reset();
            input.value = '';
        },
    });
}

// ── Etiqueta ─────────────────────────────────────────────────────────────
const labelPreviewAsset = computed(() => ({
    type_name: (props.asset.assetType?.name ?? '').toUpperCase(),
    name: props.asset.name,
    internal_code: props.asset.internal_code,
    serial_number: props.asset.serial_number,
    company_name: props.asset.company?.name ?? '',
    qr_image_url: `/activos/${props.asset.public_id}/qr`,
}));

function printLabel(payload: {
    size: LabelSizeKey;
    widthMm: number;
    heightMm: number;
}) {
    const params = new URLSearchParams({ size: payload.size });

    if (payload.size === 'custom') {
        params.set('width_mm', String(payload.widthMm));
        params.set('height_mm', String(payload.heightMm));
    }

    window.open(
        `/activos/${props.asset.public_id}/etiqueta?${params.toString()}`,
        '_blank',
    );
}

// ── Datos para la vista ─────────────────────────────────────────────────
const mantenimientosAbiertos = computed(
    () =>
        (props.mantenimientos ?? []).filter(
            (m) =>
                m.estado.value === 'programado' ||
                m.estado.value === 'en_proceso',
        ).length,
);

const historyCount = computed(
    () =>
        props.asset.movements.length +
        props.asset.reviews.length +
        props.asset.loans.length,
);

const initials = computed(() =>
    (props.asset.currentResponsible?.full_name ?? '')
        .split(/\s+/)
        .filter(Boolean)
        .slice(0, 2)
        .map((word) => word[0]?.toUpperCase())
        .join(''),
);

const decommissionReasonLabel = computed(
    () =>
        props.decommissionReasons.find(
            (reason) => reason.value === props.asset.decommission_reason,
        )?.label ?? props.asset.decommission_reason,
);

function formatDate(value: string | null): string {
    if (!value) {
        return '—';
    }

    return new Intl.DateTimeFormat('es-MX', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
    }).format(new Date(`${value.slice(0, 10)}T00:00:00`));
}

type Fact = {
    label: string;
    value: string | null | undefined;
    icon: LucideIcon;
    tone: Tone;
    mono?: boolean;
};

const facts = computed(() =>
    (
        [
            {
                label: 'Tipo',
                value: props.asset.assetType?.name,
                icon: Shapes,
                tone: 'lilac',
            },
            {
                label: 'Marca',
                value: props.asset.brand?.name,
                icon: Tag,
                tone: 'peach',
            },
            {
                label: 'Modelo',
                value: props.asset.model,
                icon: Box,
                tone: 'sky',
            },
            {
                label: 'Serie',
                value: props.asset.serial_number,
                icon: Barcode,
                tone: 'slate',
                mono: true,
            },
            {
                label: 'Área',
                value: props.asset.department?.name,
                icon: LayoutGrid,
                tone: 'aqua',
            },
            {
                label: 'Entregó',
                value: props.asset.deliveredByResponsible?.full_name,
                icon: UserRoundCheck,
                tone: 'mint',
            },
            {
                label: 'Alta',
                value: formatDate(props.asset.acquired_at),
                icon: CalendarPlus,
                tone: 'sky',
            },
            {
                label: 'Última revisión',
                value: props.asset.last_reviewed_at
                    ? formatDate(props.asset.last_reviewed_at)
                    : 'Nunca',
                icon: ClipboardCheck,
                tone: 'lemon',
            },
        ] satisfies Fact[]
    ).map((fact) => ({ ...fact, value: fact.value || '—' })),
);

const notes = computed(() =>
    [
        { label: 'Especificaciones', value: props.asset.specifications },
        { label: 'Incluye', value: props.asset.components },
        { label: 'Observaciones', value: props.asset.notes },
    ].filter((note) => note.value),
);

onMounted(() => {
    if (props.justCreated) {
        toast.success('Activo registrado.');

        // Fotos tomadas en el formulario de alta: se suben ahora que el
        // activo ya existe.
        const pending = takePendingPhotos();

        if (pending.length) {
            void uploads.add(pending);
        }
    }
});
</script>

<template>
    <Head :title="`${asset.internal_code} · ${asset.name}`" />

    <div class="flex flex-col gap-6">
        <!-- Encabezado con la foto como protagonista -->
        <section
            class="grid gap-5 lg:grid-cols-[minmax(0,1.15fr)_minmax(0,1fr)] lg:gap-8 2xl:grid-cols-[minmax(0,1fr)_minmax(0,1fr)]"
        >
            <div class="flex min-w-0 flex-col gap-2">
                <button
                    v-if="heroPhoto"
                    type="button"
                    class="group relative block aspect-[4/3] w-full overflow-hidden rounded-[20px] bg-muted shadow-[var(--shadow-soft)] focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:ring-offset-background focus-visible:outline-none lg:aspect-[16/10]"
                    :aria-label="`Ver fotos de ${asset.name}`"
                    @click="photos.length ? (lightboxIndex = 0) : undefined"
                >
                    <img
                        :src="heroPhoto"
                        :alt="asset.name"
                        class="size-full object-cover transition-transform duration-500 ease-out group-hover:scale-[1.02] motion-reduce:transition-none"
                    />
                    <span
                        v-if="photos.length > 1"
                        class="absolute right-3 bottom-3 inline-flex items-center gap-1.5 rounded-full bg-[#0F1B33]/70 px-3 py-1.5 text-xs font-medium text-white tabular-nums backdrop-blur"
                    >
                        <Images class="size-3.5" />
                        {{ photos.length }}
                    </span>
                </button>
                <button
                    v-else
                    type="button"
                    class="hero-empty group relative flex aspect-[4/3] w-full flex-col items-center justify-center gap-3 overflow-hidden rounded-[20px] border border-dashed border-border text-muted-foreground transition-colors focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none enabled:hover:border-primary/50 enabled:hover:text-primary lg:aspect-[16/10]"
                    :disabled="!canEditPhotos"
                    @click="takePhotos"
                >
                    <IconTile
                        :icon="Camera"
                        tone="sky"
                        size="xl"
                        class="transition-transform duration-300 group-enabled:group-hover:scale-110 group-enabled:group-hover:-rotate-3"
                    />
                    <span class="text-sm font-medium">
                        {{ canEditPhotos ? 'Agregar fotos' : 'Sin fotos' }}
                    </span>
                </button>

                <ul
                    v-if="stripPhotos.length"
                    class="grid grid-cols-4 gap-2"
                    aria-label="Más fotos"
                >
                    <li v-for="(photo, i) in stripPhotos" :key="photo.id">
                        <button
                            type="button"
                            class="group relative block aspect-square w-full overflow-hidden rounded-xl bg-muted focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                            :aria-label="`Ver foto ${i + 2}`"
                            @click="lightboxIndex = i + 1"
                        >
                            <img
                                :src="photo.url"
                                alt=""
                                loading="lazy"
                                class="size-full object-cover transition-transform duration-300 group-hover:scale-105 motion-reduce:transition-none"
                            />
                            <span
                                v-if="
                                    i === stripPhotos.length - 1 &&
                                    stripExtra > 0
                                "
                                class="absolute inset-0 flex items-center justify-center bg-[#0F1B33]/55 text-lg font-semibold text-white tabular-nums"
                            >
                                +{{ stripExtra }}
                            </span>
                        </button>
                    </li>
                </ul>
            </div>

            <div class="flex min-w-0 flex-col gap-5 lg:justify-center">
                <div class="space-y-3">
                    <div class="flex flex-wrap items-center gap-2">
                        <StatusBadge
                            v-if="asset.status"
                            :label="asset.status.label"
                            :color="asset.status.color"
                            class="rounded-full px-2.5 py-0.5"
                        />
                        <span
                            v-if="!asset.in_inventory"
                            class="rounded-full bg-muted px-2.5 py-0.5 text-xs font-medium text-muted-foreground"
                        >
                            Fuera de inventario
                        </span>
                    </div>
                    <h1
                        class="text-3xl leading-[1.1] font-semibold tracking-[-0.03em] text-balance text-foreground sm:text-4xl"
                    >
                        {{ asset.name }}
                    </h1>
                    <p
                        class="font-mono text-[15px] tracking-tight text-muted-foreground"
                    >
                        {{ asset.internal_code }}
                    </p>
                </div>

                <dl class="grid gap-3">
                    <div class="flex items-center gap-3">
                        <dt class="sr-only">Responsable</dt>
                        <span
                            v-if="asset.currentResponsible"
                            class="flex size-12 shrink-0 items-center justify-center rounded-2xl bg-p-peach text-sm font-semibold text-p-peach-ink"
                            aria-hidden="true"
                            >{{ initials }}</span
                        >
                        <IconTile
                            v-else
                            :icon="UserRound"
                            tone="slate"
                            size="lg"
                        />
                        <dd class="min-w-0">
                            <p
                                class="truncate font-medium"
                                :class="
                                    asset.currentResponsible
                                        ? 'text-foreground'
                                        : 'text-muted-foreground'
                                "
                            >
                                {{
                                    asset.currentResponsible?.full_name ??
                                    'Sin responsable'
                                }}
                            </p>
                            <p class="text-sm text-muted-foreground">
                                {{
                                    asset.currentResponsible
                                        ? 'Responsable'
                                        : 'En almacén'
                                }}
                            </p>
                        </dd>
                    </div>
                    <div class="flex items-center gap-3">
                        <dt class="sr-only">Ubicación</dt>
                        <IconTile :icon="Building2" tone="aqua" size="lg" />
                        <dd class="min-w-0">
                            <p class="truncate font-medium text-foreground">
                                {{ asset.branch?.name ?? '—' }}
                            </p>
                            <p class="truncate text-sm text-muted-foreground">
                                {{ asset.company?.name }}
                            </p>
                        </dd>
                    </div>
                </dl>

                <p
                    v-if="!asset.in_inventory && asset.decommissioned_at"
                    class="flex items-center gap-2.5 rounded-2xl bg-p-rose px-4 py-3 text-sm text-p-rose-ink"
                >
                    <Ban class="size-4 shrink-0" />
                    Dado de baja el {{ formatDate(asset.decommissioned_at) }}
                    <template v-if="decommissionReasonLabel">
                        por
                        {{ decommissionReasonLabel.toLowerCase() }}</template
                    >.
                </p>

                <div class="flex items-center gap-2 lg:pt-2">
                    <Button
                        v-if="primaryIsAssign"
                        class="h-12 flex-1 rounded-[14px] text-[15px] sm:flex-none sm:px-7"
                        @click="responsibleDialogOpen = true"
                    >
                        <UserCog class="size-[18px]" />
                        Asignar
                    </Button>
                    <Button
                        v-else-if="canEditPhotos"
                        class="h-12 flex-1 rounded-[14px] text-[15px] sm:flex-none sm:px-7"
                        @click="takePhotos"
                    >
                        <Camera class="size-[18px]" />
                        Tomar fotos
                    </Button>
                    <Button
                        v-else
                        class="h-12 flex-1 rounded-[14px] text-[15px] sm:flex-none sm:px-7"
                        @click="reviewDialogOpen = true"
                    >
                        <ClipboardCheck class="size-[18px]" />
                        Registrar revisión
                    </Button>

                    <DropdownMenu>
                        <DropdownMenuTrigger as-child>
                            <Button
                                variant="outline"
                                class="size-12 rounded-[14px]"
                                aria-label="Más acciones"
                            >
                                <MoreHorizontal class="size-5" />
                            </Button>
                        </DropdownMenuTrigger>
                        <DropdownMenuContent
                            align="end"
                            class="w-60 rounded-2xl p-1.5"
                        >
                            <DropdownMenuItem
                                v-if="primaryIsAssign && canEditPhotos"
                                class="menu-item"
                                @click="takePhotos"
                            >
                                <Camera />
                                Tomar fotos
                            </DropdownMenuItem>
                            <DropdownMenuItem
                                v-if="!primaryIsAssign"
                                class="menu-item"
                                @click="responsibleDialogOpen = true"
                            >
                                <UserCog />
                                {{ assignLabel }}
                            </DropdownMenuItem>
                            <DropdownMenuItem
                                class="menu-item"
                                @click="locationDialogOpen = true"
                            >
                                <MapPinned />
                                Cambiar ubicación
                            </DropdownMenuItem>
                            <DropdownMenuItem
                                v-if="primaryIsAssign || canEditPhotos"
                                class="menu-item"
                                @click="reviewDialogOpen = true"
                            >
                                <ClipboardCheck />
                                Registrar revisión
                            </DropdownMenuItem>
                            <DropdownMenuItem
                                v-if="
                                    mantenimientoOptions && asset.in_inventory
                                "
                                class="menu-item"
                                @click="mantenimientoSheetOpen = true"
                            >
                                <Wrench />
                                Programar mantenimiento
                            </DropdownMenuItem>
                            <DropdownMenuSeparator />
                            <DropdownMenuItem as-child class="menu-item">
                                <Link
                                    :href="`/activos/${asset.public_id}/editar`"
                                >
                                    <Edit />
                                    Editar
                                </Link>
                            </DropdownMenuItem>
                            <DropdownMenuItem
                                class="menu-item"
                                @click="labelSizeDialogOpen = true"
                            >
                                <Printer />
                                Imprimir etiqueta
                            </DropdownMenuItem>
                            <DropdownMenuItem
                                class="menu-item"
                                :disabled="invoiceForm.processing"
                                @click="invoiceInput?.click()"
                            >
                                <FileUp />
                                Subir factura
                            </DropdownMenuItem>
                            <DropdownMenuSeparator />
                            <DropdownMenuItem
                                v-if="asset.in_inventory"
                                variant="destructive"
                                class="menu-item"
                                @click="decommissionDialogOpen = true"
                            >
                                <Ban />
                                Dar de baja
                            </DropdownMenuItem>
                            <DropdownMenuItem
                                v-else
                                class="menu-item"
                                @click="reactivateConfirmOpen = true"
                            >
                                <RotateCcw />
                                Reactivar
                            </DropdownMenuItem>
                        </DropdownMenuContent>
                    </DropdownMenu>
                </div>
            </div>
        </section>

        <Tabs v-model="tab" class="w-full gap-5">
            <TabsList
                class="h-auto w-full justify-start gap-1 overflow-x-auto rounded-none border-b border-border bg-transparent p-0"
            >
                <TabsTrigger value="resumen" class="tab">
                    <LayoutList />
                    Resumen
                </TabsTrigger>
                <TabsTrigger value="fotos" class="tab">
                    <Images />
                    Fotos
                    <span v-if="photos.length" class="tab-count">{{
                        photos.length
                    }}</span>
                </TabsTrigger>
                <TabsTrigger value="historial" class="tab">
                    <History />
                    Historial
                    <span v-if="historyCount" class="tab-count">{{
                        historyCount
                    }}</span>
                </TabsTrigger>
                <TabsTrigger
                    v-if="mantenimientos !== null"
                    value="mantenimiento"
                    class="tab"
                >
                    <Wrench />
                    Mantenimiento
                    <span
                        v-if="mantenimientosAbiertos"
                        class="tab-count bg-primary/10! text-primary!"
                        :aria-label="`${mantenimientosAbiertos} abiertos`"
                        >{{ mantenimientosAbiertos }}</span
                    >
                </TabsTrigger>
            </TabsList>

            <!-- Resumen -->
            <TabsContent value="resumen">
                <div
                    class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_18rem] 2xl:grid-cols-[minmax(0,1fr)_22rem]"
                >
                    <div class="flex min-w-0 flex-col gap-4">
                        <section
                            class="rounded-[20px] border border-border bg-card p-4 shadow-[var(--shadow-soft)] sm:p-6"
                            aria-label="Ficha"
                        >
                            <dl
                                class="grid grid-cols-1 gap-x-4 gap-y-4 min-[420px]:grid-cols-2 md:grid-cols-3 xl:grid-cols-4"
                            >
                                <div
                                    v-for="fact in facts"
                                    :key="fact.label"
                                    class="flex min-w-0 items-center gap-3"
                                >
                                    <IconTile
                                        :icon="fact.icon"
                                        :tone="fact.tone"
                                        size="sm"
                                    />
                                    <div class="min-w-0">
                                        <dt
                                            class="text-xs text-muted-foreground"
                                        >
                                            {{ fact.label }}
                                        </dt>
                                        <dd
                                            class="truncate font-medium text-foreground"
                                            :class="
                                                fact.mono &&
                                                'font-mono text-[15px] tracking-tight'
                                            "
                                            :title="fact.value"
                                        >
                                            {{ fact.value }}
                                        </dd>
                                    </div>
                                </div>
                            </dl>

                            <div
                                v-if="notes.length"
                                class="mt-5 grid gap-4 border-t border-border pt-5 lg:grid-cols-2 2xl:grid-cols-3"
                            >
                                <div v-for="note in notes" :key="note.label">
                                    <p class="text-sm text-muted-foreground">
                                        {{ note.label }}
                                    </p>
                                    <p
                                        class="text-[15px] whitespace-pre-line text-foreground"
                                    >
                                        {{ note.value }}
                                    </p>
                                </div>
                            </div>
                        </section>

                        <AssetFinancieroPanel
                            :financiero="financiero"
                            :edit-href="`/activos/${asset.public_id}/editar`"
                        />

                        <section
                            v-if="asset.parts.length"
                            class="rounded-[20px] border border-border bg-card p-4 shadow-[var(--shadow-soft)] sm:p-6"
                            aria-labelledby="titulo-piezas"
                        >
                            <h2
                                id="titulo-piezas"
                                class="mb-3 flex items-center gap-2.5 font-semibold text-foreground"
                            >
                                <IconTile :icon="Cpu" tone="lilac" size="sm" />
                                Piezas
                                <span
                                    class="text-sm font-normal text-muted-foreground tabular-nums"
                                    >{{ asset.parts.length }}</span
                                >
                            </h2>
                            <ul
                                class="grid gap-x-6 divide-y divide-border xl:grid-cols-2 xl:divide-y-0"
                            >
                                <li v-for="part in asset.parts" :key="part.id">
                                    <Link
                                        :href="`/piezas?q=${part.internal_code}`"
                                        class="flex min-h-12 items-center justify-between gap-3 rounded-xl px-2 py-2 transition-colors hover:bg-p-lilac/50 hover:text-primary"
                                    >
                                        <span class="min-w-0">
                                            <span
                                                class="block truncate font-medium"
                                                >{{ part.name }}</span
                                            >
                                            <span
                                                class="block font-mono text-xs text-muted-foreground"
                                                >{{ part.internal_code
                                                }}<template
                                                    v-if="part.quantity > 1"
                                                >
                                                    · ×{{
                                                        part.quantity
                                                    }}</template
                                                ></span
                                            >
                                        </span>
                                        <StatusBadge
                                            :label="part.status.label"
                                            :color="part.status.color"
                                            class="shrink-0 rounded-full"
                                        />
                                    </Link>
                                </li>
                            </ul>
                        </section>
                    </div>

                    <aside class="flex min-w-0 flex-col gap-4">
                        <section
                            class="flex items-center gap-4 rounded-[20px] border border-border bg-card p-4 shadow-[var(--shadow-soft)] lg:flex-col lg:items-stretch lg:text-center"
                            aria-label="Código QR"
                        >
                            <img
                                :src="`/activos/${asset.public_id}/qr`"
                                :alt="`QR de ${asset.internal_code}`"
                                class="size-24 shrink-0 rounded-xl bg-white p-1.5 lg:mx-auto lg:size-40"
                            />
                            <div class="min-w-0 flex-1 space-y-2">
                                <p
                                    class="flex items-center gap-1.5 truncate font-mono text-sm text-muted-foreground lg:justify-center"
                                    :title="qrUrl"
                                >
                                    <QrCode class="size-4 shrink-0" />
                                    {{ asset.internal_code }}
                                </p>
                                <div
                                    class="flex flex-wrap gap-1 lg:justify-center"
                                >
                                    <Button
                                        variant="ghost"
                                        class="h-10 rounded-xl px-3"
                                        @click="labelSizeDialogOpen = true"
                                    >
                                        <Printer class="size-4" />
                                        Etiqueta
                                    </Button>
                                    <Button
                                        variant="ghost"
                                        as-child
                                        class="h-10 rounded-xl px-3"
                                    >
                                        <a
                                            :href="`/activos/${asset.public_id}/qr/descargar`"
                                        >
                                            <Download class="size-4" />
                                            QR
                                        </a>
                                    </Button>
                                </div>
                            </div>
                        </section>

                        <section
                            v-if="documents.length || asset.invoice_url"
                            class="rounded-[20px] border border-border bg-card p-4 shadow-[var(--shadow-soft)]"
                            aria-labelledby="titulo-documentos"
                        >
                            <h2
                                id="titulo-documentos"
                                class="mb-2 flex items-center gap-2.5 font-semibold text-foreground"
                            >
                                <IconTile
                                    :icon="FileText"
                                    tone="aqua"
                                    size="sm"
                                />
                                Documentos
                            </h2>
                            <ul class="grid gap-1">
                                <li v-for="file in documents" :key="file.id">
                                    <a
                                        :href="file.url"
                                        target="_blank"
                                        class="flex min-h-11 items-center gap-3 rounded-xl px-2 transition-colors hover:bg-p-aqua/50"
                                    >
                                        <FileText
                                            class="size-4 shrink-0 text-p-aqua-ink"
                                        />
                                        <span class="min-w-0">
                                            <span
                                                class="block truncate text-sm font-medium"
                                                >{{ file.type_label }}</span
                                            >
                                            <span
                                                class="block truncate text-xs text-muted-foreground"
                                                >{{ file.original_name }}</span
                                            >
                                        </span>
                                    </a>
                                </li>
                                <li v-if="asset.invoice_url">
                                    <a
                                        :href="asset.invoice_url"
                                        target="_blank"
                                        rel="noopener"
                                        class="flex min-h-11 items-center gap-3 rounded-xl px-2 text-sm font-medium transition-colors hover:bg-p-aqua/50"
                                    >
                                        <FileText
                                            class="size-4 shrink-0 text-p-aqua-ink"
                                        />
                                        Factura en línea
                                    </a>
                                </li>
                            </ul>
                        </section>
                    </aside>
                </div>
            </TabsContent>

            <!-- Fotos -->
            <TabsContent value="fotos">
                <AssetPhotoGallery
                    :photos="photos"
                    :can-upload="canEditPhotos"
                    @camera="takePhotos"
                    @gallery="capture?.openGallery()"
                    @open="(i) => (lightboxIndex = i)"
                />
            </TabsContent>

            <!-- Historial -->
            <TabsContent value="historial">
                <div class="max-w-4xl">
                    <AssetHistory
                        :movements="asset.movements"
                        :reviews="asset.reviews"
                        :loans="asset.loans"
                    />
                </div>
            </TabsContent>

            <!-- Mantenimiento -->
            <TabsContent
                v-if="mantenimientos !== null"
                value="mantenimiento"
                class="space-y-4"
            >
                <EmptyState
                    v-if="mantenimientos.length === 0"
                    title="Sin mantenimientos"
                    :icon="Wrench"
                    tone="peach"
                >
                    <template
                        v-if="mantenimientoOptions && asset.in_inventory"
                        #action
                    >
                        <Button
                            class="h-11 rounded-xl px-6"
                            @click="mantenimientoSheetOpen = true"
                        >
                            Programar
                        </Button>
                    </template>
                </EmptyState>
                <template v-else>
                    <div
                        v-if="mantenimientoOptions && asset.in_inventory"
                        class="flex justify-end"
                    >
                        <Button
                            variant="ghost"
                            class="h-11 rounded-xl"
                            @click="mantenimientoSheetOpen = true"
                        >
                            <Wrench class="size-4" />
                            Programar
                        </Button>
                    </div>
                    <MantenimientoList
                        :mantenimientos="mantenimientos"
                        :options="mantenimientoOptions"
                    />
                </template>
            </TabsContent>
        </Tabs>
    </div>

    <PhotoCaptureInputs ref="capture" @files="uploads.add" />
    <input
        ref="invoiceInput"
        type="file"
        accept=".pdf,image/*"
        class="sr-only"
        tabindex="-1"
        aria-hidden="true"
        @change="uploadInvoice"
    />

    <PhotoUploadTray :uploads="uploads" @take-more="takePhotos" />
    <PhotoLightbox
        v-model:index="lightboxIndex"
        :photos="photos"
        :can-delete="canEditPhotos"
        :deleting="deletingPhoto"
        @delete="deletePhoto"
    />

    <ChangeResponsibleDialog
        v-model:open="responsibleDialogOpen"
        :asset-public-id="asset.public_id"
        :current-responsible-id="asset.currentResponsible?.id ?? null"
        :responsible-people="actionOptions.responsiblePeople"
        :document-settings="actionOptions.documentSettings"
        :can-override-grantor="actionOptions.canOverrideGrantor"
    />
    <ChangeLocationDialog
        v-model:open="locationDialogOpen"
        :asset-public-id="asset.public_id"
        :branch-id="asset.branch?.id ?? 0"
        :department-id="asset.department?.id ?? null"
        :branches="actionOptions.branches"
        :departments="actionOptions.departments"
    />
    <RegisterReviewDialog
        v-model:open="reviewDialogOpen"
        :asset-public-id="asset.public_id"
    />
    <DecommissionDialog
        v-model:open="decommissionDialogOpen"
        :asset-public-id="asset.public_id"
        :reasons="decommissionReasons"
    />
    <ConfirmDialog
        :open="reactivateConfirmOpen"
        title="¿Reactivar este activo?"
        description="Vuelve a contar en el inventario."
        confirm-text="Reactivar"
        :loading="reactivating"
        @update:open="(value) => (reactivateConfirmOpen = value)"
        @confirm="reactivate"
    />
    <MantenimientoSheet
        v-if="mantenimientoOptions"
        v-model:open="mantenimientoSheetOpen"
        :options="mantenimientoOptions"
        :asset="{
            id: asset.id,
            internal_code: asset.internal_code,
            name: asset.name,
        }"
    />
    <LabelSizeDialog
        v-model:open="labelSizeDialogOpen"
        :config="labelSizes"
        :count="1"
        :preview-asset="labelPreviewAsset"
        :show-columns="false"
        @confirm="printLabel"
    />
</template>

<style scoped>
.hero-empty {
    background:
        radial-gradient(
                circle at 1px 1px,
                color-mix(in oklab, var(--border) 90%, transparent) 1px,
                transparent 0
            )
            0 0 / 18px 18px,
        var(--muted);
}

:deep(.tab) {
    position: relative;
    flex: none;
    height: auto;
    min-height: 2.75rem;
    gap: 0.5rem;
    border: 0;
    border-radius: 0;
    padding: 0.5rem 0.75rem 0.75rem;
    background: transparent !important;
    box-shadow: none !important;
    color: var(--muted-foreground);
}
:deep(.tab[data-state='active']) {
    color: var(--foreground);
}
:deep(.tab)::after {
    content: '';
    position: absolute;
    inset: auto 0.5rem -1px;
    height: 2px;
    border-radius: 2px;
    background: var(--primary);
    transform: scaleX(0);
    transition: transform 250ms cubic-bezier(0.16, 1, 0.3, 1);
}
:deep(.tab[data-state='active'])::after {
    transform: scaleX(1);
}
.tab-count {
    min-width: 1.25rem;
    border-radius: 999px;
    background: var(--muted);
    padding: 0 0.375rem;
    font-size: 0.75rem;
    line-height: 1.25rem;
    color: var(--muted-foreground);
    font-variant-numeric: tabular-nums;
}
:deep(.menu-item) {
    min-height: 2.75rem;
    gap: 0.75rem;
    border-radius: 0.75rem;
    padding-inline: 0.75rem;
}
@media (prefers-reduced-motion: reduce) {
    :deep(.tab)::after {
        transition: none;
    }
}
</style>
