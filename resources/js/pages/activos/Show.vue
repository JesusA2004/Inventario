<script setup lang="ts">
import { Head, Link, router, setLayoutProps, useForm } from '@inertiajs/vue3';
import {
    Ban,
    Box,
    Camera,
    ClipboardCheck,
    Cpu,
    Download,
    FileDown,
    FileText,
    FileUp,
    History,
    Images,
    Info,
    MapPinned,
    MoreHorizontal,
    Pencil,
    Printer,
    RotateCcw,
    SlidersHorizontal,
    UserCog,
    Wrench,
    Zap,
} from '@lucide/vue';
import type { LucideIcon } from '@lucide/vue';
import { computed, onMounted, ref } from 'vue';
import { toast } from 'vue-sonner';
import AssetHistory from '@/components/assets/AssetHistory.vue';
import AssetShowActionList from '@/components/assets/AssetShowActionList.vue';
import type { AssetAction } from '@/components/assets/AssetShowActionList.vue';
import AssetShowContext from '@/components/assets/AssetShowContext.vue';
import AssetShowFields from '@/components/assets/AssetShowFields.vue';
import type { AssetField } from '@/components/assets/AssetShowFields.vue';
import AssetShowQr from '@/components/assets/AssetShowQr.vue';
import AssetShowSection from '@/components/assets/AssetShowSection.vue';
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
import LabelSizeDialog from '@/components/labels/LabelSizeDialog.vue';
import AssetFinancieroPanel from '@/components/mantenimiento/AssetFinancieroPanel.vue';
import MantenimientoList from '@/components/mantenimiento/MantenimientoList.vue';
import MantenimientoSheet from '@/components/mantenimiento/MantenimientoSheet.vue';
import ResponsibilitiesTab from '@/components/responsibilities/ResponsibilitiesTab.vue';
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
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetHeader,
    SheetTitle,
} from '@/components/ui/sheet';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { useCan } from '@/composables/useCan';
import type { LabelSizeKey, LabelSizesConfig } from '@/lib/labelSizes';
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
    // Sólo llega con permiso para ver responsivas; se gestionan en People,
    // aquí únicamente se consultan.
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
// Los mismos permisos que exige el backend en cada acción.
const canEdit = computed(() => can('editar-activos'));
const canEditPhotos = canEdit;
const canDecommission = computed(() => can('dar-de-baja-activos'));

const tab = ref('general');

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

const capture = ref<InstanceType<typeof PhotoCaptureInputs> | null>(null);
const uploads = usePhotoUploads(() => props.asset.public_id);

function takePhotos() {
    capture.value?.openCamera();
}

const lightboxIndex = ref<number | null>(null);

/** La miniatura del encabezado abre la galería (o la cámara si no hay fotos). */
function openHeaderPhoto() {
    if (photos.value.length) {
        lightboxIndex.value = 0;
    } else if (heroPhoto.value) {
        tab.value = 'fotos';
    } else if (canEditPhotos.value) {
        takePhotos();
    }
}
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
    () =>
        canEdit.value &&
        !props.asset.currentResponsible &&
        props.asset.in_inventory,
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

const subtitle = computed(() =>
    [props.asset.brand?.name, props.asset.model].filter(Boolean).join(' · '),
);

const generalFields = computed<AssetField[]>(() => [
    { label: 'Tipo', value: props.asset.assetType?.name },
    { label: 'Marca', value: props.asset.brand?.name },
    { label: 'Modelo', value: props.asset.model },
    { label: 'Número de serie', value: props.asset.serial_number, mono: true },
    { label: 'Clave interna', value: props.asset.internal_code, mono: true },
    { label: 'Fecha de alta', value: formatDate(props.asset.acquired_at) },
    {
        label: 'Última revisión',
        value: props.asset.last_reviewed_at
            ? formatDate(props.asset.last_reviewed_at)
            : 'Nunca',
    },
    { label: 'Registró', value: props.asset.creator?.name },
]);

const specFields = computed<AssetField[]>(() =>
    [
        { label: 'Especificaciones', value: props.asset.specifications },
        { label: 'Incluye', value: props.asset.components },
        { label: 'Observaciones', value: props.asset.notes },
    ]
        .filter((field) => field.value)
        .map((field) => ({ ...field, block: true })),
);

const responsibilities = computed(() => props.asset.responsibilities ?? []);

// ── Acciones ─────────────────────────────────────────────────────────────
// Una sola lista para el menú, la columna lateral y la hoja del celular.
type Primary = { label: string; icon: LucideIcon; run: () => void };

const primaryAction = computed<Primary>(() => {
    if (primaryIsAssign.value) {
        return {
            label: 'Asignar',
            icon: UserCog,
            run: () => (responsibleDialogOpen.value = true),
        };
    }

    if (canEditPhotos.value) {
        return { label: 'Tomar fotos', icon: Camera, run: takePhotos };
    }

    return {
        label: 'Imprimir etiqueta',
        icon: Printer,
        run: () => (labelSizeDialogOpen.value = true),
    };
});

const actions = computed<AssetAction[]>(() => {
    const list: AssetAction[] = [];
    const id = props.asset.public_id;

    if (canEdit.value) {
        if (primaryIsAssign.value) {
            list.push({
                key: 'fotos',
                label: 'Tomar fotos',
                icon: Camera,
                group: 1,
                run: takePhotos,
            });
        } else {
            list.push({
                key: 'asignar',
                label: assignLabel.value,
                icon: UserCog,
                group: 1,
                run: () => (responsibleDialogOpen.value = true),
            });
        }

        list.push(
            {
                key: 'ubicacion',
                label: 'Cambiar ubicación',
                icon: MapPinned,
                group: 1,
                run: () => (locationDialogOpen.value = true),
            },
            {
                key: 'revision',
                label: 'Registrar revisión',
                icon: ClipboardCheck,
                group: 1,
                run: () => (reviewDialogOpen.value = true),
            },
        );
    }

    if (props.mantenimientoOptions && props.asset.in_inventory) {
        list.push({
            key: 'mantenimiento',
            label: 'Programar mantenimiento',
            icon: Wrench,
            group: 1,
            run: () => (mantenimientoSheetOpen.value = true),
        });
    }

    if (canEdit.value) {
        list.push(
            {
                key: 'editar',
                label: 'Editar',
                icon: Pencil,
                group: 2,
                href: `/activos/${id}/editar`,
            },
            {
                key: 'factura',
                label: 'Subir factura',
                icon: FileUp,
                group: 2,
                disabled: invoiceForm.processing,
                run: () => invoiceInput.value?.click(),
            },
            {
                key: 'etiqueta',
                label: 'Imprimir etiqueta',
                icon: Printer,
                group: 2,
                run: () => (labelSizeDialogOpen.value = true),
            },
        );
    }

    list.push(
        {
            key: 'qr',
            label: 'Descargar QR',
            icon: Download,
            group: 2,
            external: `/activos/${id}/qr/descargar`,
        },
        {
            key: 'expediente',
            label: 'Expediente en PDF',
            icon: FileDown,
            group: 2,
            external: `/activos/${id}/expediente.pdf`,
            newTab: true,
        },
    );

    if (canDecommission.value) {
        list.push(
            props.asset.in_inventory
                ? {
                      key: 'baja',
                      label: 'Dar de baja',
                      icon: Ban,
                      group: 3,
                      destructive: true,
                      run: () => (decommissionDialogOpen.value = true),
                  }
                : {
                      key: 'reactivar',
                      label: 'Reactivar',
                      icon: RotateCcw,
                      group: 3,
                      run: () => (reactivateConfirmOpen.value = true),
                  },
        );
    }

    return list;
});

const moreSheetOpen = ref(false);

/** Ejecuta la acción dentro del mismo toque (cámara y selector de archivos lo exigen). */
function runAction(action: AssetAction) {
    action.run?.();
    moreSheetOpen.value = false;
}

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

    <!-- En el celular deja libre el alto de la barra de acciones. -->
    <div class="flex flex-col gap-4 pb-16 md:gap-5 md:pb-0">
        <!-- Encabezado -->
        <header class="flex items-start gap-3.5 md:gap-4">
            <button
                v-if="heroPhoto || canEditPhotos"
                type="button"
                class="group relative size-[72px] shrink-0 overflow-hidden rounded-lg border border-border bg-muted text-ink-3 outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:ring-offset-background md:size-[88px]"
                :aria-label="
                    heroPhoto ? `Ver fotos de ${asset.name}` : 'Agregar fotos'
                "
                @click="openHeaderPhoto"
            >
                <img
                    v-if="heroPhoto"
                    :src="heroPhoto"
                    :alt="asset.name"
                    class="size-full object-cover"
                />
                <span
                    v-else
                    class="grid size-full place-items-center transition-colors duration-[var(--dur-control)] group-hover:text-foreground"
                >
                    <Camera class="size-6" stroke-width="1.75" />
                </span>
                <span
                    v-if="photos.length > 1"
                    class="absolute right-1 bottom-1 inline-flex h-5 items-center gap-1 rounded bg-black/65 px-1.5 text-[11px] font-medium text-white tabular-nums"
                >
                    <Images class="size-3" />
                    {{ photos.length }}
                </span>
            </button>
            <span
                v-else
                aria-hidden="true"
                class="grid size-[72px] shrink-0 place-items-center rounded-lg border border-border bg-muted text-ink-3 md:size-[88px]"
            >
                <Box class="size-6" stroke-width="1.75" />
            </span>

            <div class="min-w-0 flex-1">
                <h1
                    class="line-clamp-2 text-xl leading-tight font-semibold tracking-tight text-balance text-foreground md:text-[1.375rem]"
                >
                    {{ asset.name }}
                </h1>
                <p
                    class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-0.5 text-[13px] text-muted-foreground"
                >
                    <span class="font-mono tracking-tight text-foreground/80">{{
                        asset.internal_code
                    }}</span>
                    <template v-if="subtitle">
                        <span aria-hidden="true" class="text-ink-3">·</span>
                        <span class="truncate">{{ subtitle }}</span>
                    </template>
                </p>
                <div class="mt-2 flex flex-wrap items-center gap-1.5">
                    <StatusBadge
                        v-if="asset.status"
                        :label="asset.status.label"
                        :color="asset.status.color"
                    />
                    <StatusBadge
                        v-if="!asset.in_inventory"
                        label="Fuera de inventario"
                        color="gray"
                    />
                    <StatusBadge
                        v-if="financiero.garantia.value === 'por_vencer'"
                        :label="financiero.garantia.label"
                        :color="financiero.garantia.color"
                    />
                </div>
            </div>

            <!-- Acciones (tableta y escritorio) -->
            <div class="hidden shrink-0 items-center gap-2 md:flex">
                <Button class="h-9 px-4" @click="primaryAction.run()">
                    <component :is="primaryAction.icon" stroke-width="1.75" />
                    {{ primaryAction.label }}
                </Button>
                <Button
                    v-if="canEdit"
                    variant="outline"
                    as-child
                    class="h-9 px-3"
                >
                    <Link :href="`/activos/${asset.public_id}/editar`">
                        <Pencil stroke-width="1.75" />
                        Editar
                    </Link>
                </Button>
                <DropdownMenu>
                    <DropdownMenuTrigger as-child>
                        <Button
                            variant="outline"
                            size="icon"
                            class="lg:hidden"
                            aria-label="Más acciones"
                        >
                            <MoreHorizontal stroke-width="1.75" />
                        </Button>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent align="end" class="w-60">
                        <template
                            v-for="(action, i) in actions"
                            :key="action.key"
                        >
                            <DropdownMenuSeparator
                                v-if="
                                    i > 0 &&
                                    actions[i - 1].group !== action.group
                                "
                            />
                            <DropdownMenuItem v-if="action.href" as-child>
                                <Link :href="action.href">
                                    <component :is="action.icon" />
                                    {{ action.label }}
                                </Link>
                            </DropdownMenuItem>
                            <DropdownMenuItem
                                v-else-if="action.external"
                                as-child
                            >
                                <a
                                    :href="action.external"
                                    :target="
                                        action.newTab ? '_blank' : undefined
                                    "
                                    :rel="
                                        action.newTab ? 'noopener' : undefined
                                    "
                                >
                                    <component :is="action.icon" />
                                    {{ action.label }}
                                </a>
                            </DropdownMenuItem>
                            <DropdownMenuItem
                                v-else
                                :variant="
                                    action.destructive
                                        ? 'destructive'
                                        : 'default'
                                "
                                :disabled="action.disabled"
                                @click="action.run?.()"
                            >
                                <component :is="action.icon" />
                                {{ action.label }}
                            </DropdownMenuItem>
                        </template>
                    </DropdownMenuContent>
                </DropdownMenu>
            </div>
        </header>

        <p
            v-if="!asset.in_inventory && asset.decommissioned_at"
            class="flex items-start gap-2.5 rounded-lg border border-border bg-card px-3.5 py-3 text-sm text-foreground shadow-[var(--shadow-soft)]"
        >
            <Ban
                class="mt-0.5 size-4 shrink-0 text-destructive"
                stroke-width="1.75"
            />
            <span class="min-w-0">
                Dado de baja el {{ formatDate(asset.decommissioned_at)
                }}<template v-if="decommissionReasonLabel">
                    por {{ decommissionReasonLabel.toLowerCase() }}</template
                >.
                <span
                    v-if="asset.decommission_notes"
                    class="mt-0.5 block text-[13px] text-muted-foreground"
                    >{{ asset.decommission_notes }}</span
                >
            </span>
        </p>

        <div
            class="grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_19rem] 2xl:grid-cols-[minmax(0,1fr)_22rem]"
        >
            <Tabs v-model="tab" class="w-full min-w-0 gap-4">
                <TabsList
                    class="tabs-scroll -mx-4 h-auto w-auto justify-start gap-0 overflow-x-auto rounded-none border-b border-border bg-transparent p-0 px-2 sm:-mx-6 sm:px-4 md:mx-0 md:px-0"
                >
                    <TabsTrigger value="general" class="tab">
                        General
                    </TabsTrigger>
                    <TabsTrigger value="compra" class="tab">
                        Compra
                    </TabsTrigger>
                    <TabsTrigger
                        v-if="mantenimientos !== null"
                        value="mantenimiento"
                        class="tab"
                    >
                        Mantenimiento
                        <span
                            v-if="mantenimientosAbiertos"
                            class="tab-count is-active"
                            :aria-label="`${mantenimientosAbiertos} abiertos`"
                            >{{ mantenimientosAbiertos }}</span
                        >
                    </TabsTrigger>
                    <TabsTrigger value="fotos" class="tab">
                        Fotos
                        <span v-if="photos.length" class="tab-count">{{
                            photos.length
                        }}</span>
                    </TabsTrigger>
                    <TabsTrigger
                        v-if="responsibilities.length"
                        value="responsivas"
                        class="tab"
                    >
                        Responsivas
                        <span class="tab-count">{{
                            responsibilities.length
                        }}</span>
                    </TabsTrigger>
                    <TabsTrigger value="qr" class="tab lg:hidden">
                        QR
                    </TabsTrigger>
                    <TabsTrigger value="historial" class="tab">
                        Historial
                        <span v-if="historyCount" class="tab-count">{{
                            historyCount
                        }}</span>
                    </TabsTrigger>
                </TabsList>

                <!-- General -->
                <TabsContent value="general" class="flex flex-col gap-4">
                    <AssetShowSection title="Información general" :icon="Info">
                        <AssetShowFields :items="generalFields" />
                    </AssetShowSection>

                    <!-- En escritorio esto vive en la columna lateral. -->
                    <div class="flex flex-col gap-4 lg:hidden">
                        <AssetShowContext
                            :responsible="asset.currentResponsible"
                            :delivered-by="asset.deliveredByResponsible"
                            :company="asset.company"
                            :branch="asset.branch"
                            :department="asset.department"
                            :can-edit="canEdit"
                            :columns="2"
                            @assign="responsibleDialogOpen = true"
                            @relocate="locationDialogOpen = true"
                        />
                    </div>

                    <AssetShowSection
                        v-if="specFields.length"
                        title="Especificaciones técnicas"
                        :icon="SlidersHorizontal"
                    >
                        <AssetShowFields :items="specFields" :columns="1" />
                    </AssetShowSection>

                    <AssetShowSection
                        v-if="asset.parts.length"
                        title="Piezas"
                        :icon="Cpu"
                        :count="asset.parts.length"
                        flush
                    >
                        <ul class="divide-y divide-border">
                            <li v-for="part in asset.parts" :key="part.id">
                                <Link
                                    :href="`/piezas?q=${part.internal_code}`"
                                    class="flex min-h-12 items-center justify-between gap-3 px-4 py-2 transition-colors duration-[var(--dur-micro)] outline-none hover:bg-accent focus-visible:bg-accent"
                                >
                                    <span class="min-w-0">
                                        <span
                                            class="block truncate text-sm font-medium text-foreground"
                                            >{{ part.name }}</span
                                        >
                                        <span
                                            class="block font-mono text-xs text-muted-foreground"
                                            >{{ part.internal_code
                                            }}<template
                                                v-if="part.quantity > 1"
                                            >
                                                · ×{{ part.quantity }}</template
                                            ></span
                                        >
                                    </span>
                                    <StatusBadge
                                        :label="part.status.label"
                                        :color="part.status.color"
                                    />
                                </Link>
                            </li>
                        </ul>
                    </AssetShowSection>
                </TabsContent>

                <!-- Garantía, compra y factura -->
                <TabsContent value="compra" class="flex flex-col gap-4">
                    <AssetFinancieroPanel
                        :financiero="financiero"
                        :purchase-date="asset.purchase_date"
                        :edit-href="
                            canEdit
                                ? `/activos/${asset.public_id}/editar`
                                : undefined
                        "
                    >
                        <ul
                            v-if="documents.length || asset.invoice_url"
                            class="flex flex-col"
                        >
                            <li v-for="file in documents" :key="file.id">
                                <a
                                    :href="file.url"
                                    target="_blank"
                                    rel="noopener"
                                    class="-mx-2 flex min-h-11 items-center gap-3 rounded-md px-2 py-1.5 transition-colors duration-[var(--dur-micro)] outline-none hover:bg-accent focus-visible:bg-accent"
                                >
                                    <FileText
                                        class="size-4 shrink-0 text-ink-3"
                                        stroke-width="1.75"
                                    />
                                    <span class="min-w-0 flex-1">
                                        <span
                                            class="block truncate text-sm font-medium text-foreground"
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
                                    class="-mx-2 flex min-h-11 items-center gap-3 rounded-md px-2 py-1.5 text-sm font-medium text-foreground transition-colors duration-[var(--dur-micro)] outline-none hover:bg-accent focus-visible:bg-accent"
                                >
                                    <FileText
                                        class="size-4 shrink-0 text-ink-3"
                                        stroke-width="1.75"
                                    />
                                    Factura en línea
                                </a>
                            </li>
                        </ul>
                        <Button
                            v-if="canEdit"
                            variant="ghost"
                            class="-mx-2 h-11 justify-start gap-3 px-2 text-primary hover:text-primary md:h-10"
                            :disabled="invoiceForm.processing"
                            @click="invoiceInput?.click()"
                        >
                            <FileUp stroke-width="1.75" />
                            {{
                                invoiceForm.processing
                                    ? 'Subiendo…'
                                    : 'Subir factura'
                            }}
                        </Button>
                        <p
                            v-else-if="!documents.length && !asset.invoice_url"
                            class="flex min-h-11 items-center text-sm text-muted-foreground"
                        >
                            Sin documentos.
                        </p>
                    </AssetFinancieroPanel>
                </TabsContent>

                <!-- Mantenimiento -->
                <TabsContent
                    v-if="mantenimientos !== null"
                    value="mantenimiento"
                    class="flex flex-col gap-3"
                >
                    <EmptyState
                        v-if="mantenimientos.length === 0"
                        title="Sin mantenimientos"
                        :icon="Wrench"
                    >
                        <template
                            v-if="mantenimientoOptions && asset.in_inventory"
                            #action
                        >
                            <Button
                                class="h-11 px-5 md:h-9"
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
                                variant="outline"
                                class="h-10 md:h-9"
                                @click="mantenimientoSheetOpen = true"
                            >
                                <Wrench stroke-width="1.75" />
                                Programar
                            </Button>
                        </div>
                        <MantenimientoList
                            :mantenimientos="mantenimientos"
                            :options="mantenimientoOptions"
                        />
                    </template>
                </TabsContent>

                <!-- Evidencias fotográficas -->
                <TabsContent value="fotos">
                    <AssetPhotoGallery
                        :photos="photos"
                        :can-upload="canEditPhotos"
                        @camera="takePhotos"
                        @gallery="capture?.openGallery()"
                        @open="(i) => (lightboxIndex = i)"
                    />
                </TabsContent>

                <!-- Responsivas -->
                <TabsContent v-if="responsibilities.length" value="responsivas">
                    <ResponsibilitiesTab :responsibilities="responsibilities" />
                </TabsContent>

                <!-- Código QR (en escritorio está en la columna lateral) -->
                <TabsContent value="qr">
                    <AssetShowQr
                        :public-id="asset.public_id"
                        :internal-code="asset.internal_code"
                        :qr-url="qrUrl"
                        @print="labelSizeDialogOpen = true"
                    />
                </TabsContent>

                <!-- Historial -->
                <TabsContent value="historial">
                    <AssetShowSection
                        v-if="historyCount"
                        title="Historial"
                        :icon="History"
                        :count="historyCount"
                    >
                        <div class="py-3">
                            <AssetHistory
                                :movements="asset.movements"
                                :reviews="asset.reviews"
                                :loans="asset.loans"
                            />
                        </div>
                    </AssetShowSection>
                    <AssetHistory
                        v-else
                        :movements="asset.movements"
                        :reviews="asset.reviews"
                        :loans="asset.loans"
                    />
                </TabsContent>
            </Tabs>

            <!-- Columna lateral fija (escritorio) -->
            <aside
                class="hidden min-w-0 flex-col gap-4 lg:sticky lg:top-20 lg:flex"
                aria-label="Asignación, código QR y acciones"
            >
                <AssetShowContext
                    :responsible="asset.currentResponsible"
                    :delivered-by="asset.deliveredByResponsible"
                    :company="asset.company"
                    :branch="asset.branch"
                    :department="asset.department"
                    :can-edit="canEdit"
                    @assign="responsibleDialogOpen = true"
                    @relocate="locationDialogOpen = true"
                />
                <AssetShowQr
                    :public-id="asset.public_id"
                    :internal-code="asset.internal_code"
                    :qr-url="qrUrl"
                    @print="labelSizeDialogOpen = true"
                />
                <AssetShowSection title="Acciones" :icon="Zap" flush>
                    <AssetShowActionList
                        :actions="actions"
                        class="px-1.5"
                        @select="runAction"
                    />
                </AssetShowSection>
            </aside>
        </div>
    </div>

    <!-- Barra de acciones del celular: fija sobre la navegación inferior
         (.context-bar, en app.css). Se oculta mientras la bandeja de subida
         de fotos ocupa ese lugar. -->
    <Transition name="action-bar">
        <div v-if="!uploads.items.length" class="context-bar md:hidden">
            <div class="mx-auto flex max-w-lg items-center gap-2">
                <Button
                    class="h-11 flex-1 text-[15px]"
                    @click="primaryAction.run()"
                >
                    <component
                        :is="primaryAction.icon"
                        class="size-[18px]"
                        stroke-width="1.75"
                    />
                    {{ primaryAction.label }}
                </Button>
                <Button
                    variant="outline"
                    class="h-11 px-4 text-[15px]"
                    aria-haspopup="dialog"
                    @click="moreSheetOpen = true"
                >
                    <MoreHorizontal class="size-[18px]" stroke-width="1.75" />
                    Más
                </Button>
            </div>
        </div>
    </Transition>

    <Sheet v-model:open="moreSheetOpen">
        <SheetContent
            side="bottom"
            class="max-h-[85svh] gap-0 overflow-y-auto overscroll-contain px-2 pt-5 pb-[calc(0.5rem+env(safe-area-inset-bottom))]"
        >
            <SheetHeader class="px-3 py-2">
                <SheetTitle class="truncate pr-8 text-[15px]">{{
                    asset.name
                }}</SheetTitle>
                <SheetDescription class="font-mono text-xs">{{
                    asset.internal_code
                }}</SheetDescription>
            </SheetHeader>
            <AssetShowActionList
                :actions="actions"
                size="lg"
                @select="runAction"
            />
        </SheetContent>
    </Sheet>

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
/* Pestañas de sección: texto con subrayado azul en la activa; se desplazan
   en horizontal en el celular sin mostrar barra. */
.tabs-scroll {
    scrollbar-width: none;
}
.tabs-scroll::-webkit-scrollbar {
    display: none;
}
:deep(.tab) {
    position: relative;
    flex: none;
    height: auto;
    min-height: 2.75rem;
    gap: 0.375rem;
    border: 0;
    border-radius: 0;
    padding: 0.5rem 0.75rem;
    background: transparent !important;
    box-shadow: none !important;
    color: var(--muted-foreground);
    transition: color var(--dur-control) var(--ease-out);
}
@media (hover: hover) {
    :deep(.tab:hover) {
        color: var(--foreground);
    }
}
:deep(.tab[data-state='active']) {
    color: var(--foreground);
}
:deep(.tab)::after {
    content: '';
    position: absolute;
    inset: auto 0.75rem 0;
    height: 2px;
    background: var(--primary);
    opacity: 0;
    transform: scaleX(0.6);
    transition:
        transform var(--dur-control) var(--ease-out),
        opacity var(--dur-control) var(--ease-out);
}
:deep(.tab[data-state='active'])::after {
    opacity: 1;
    transform: scaleX(1);
}
.tab-count {
    min-width: 1.25rem;
    border-radius: 0.375rem;
    background: var(--muted);
    padding: 0 0.3125rem;
    font-size: 0.6875rem;
    font-weight: 500;
    line-height: 1.125rem;
    text-align: center;
    color: var(--muted-foreground);
    font-variant-numeric: tabular-nums;
}
.tab-count.is-active {
    background: var(--primary-soft);
    color: var(--primary);
}

.action-bar-enter-active,
.action-bar-leave-active {
    transition:
        transform var(--dur-panel) var(--ease-spring),
        opacity var(--dur-panel) var(--ease-out);
}
.action-bar-enter-from,
.action-bar-leave-to {
    opacity: 0;
    transform: translateY(100%);
}
</style>
