<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    ChevronLeft,
    ChevronRight,
    Download,
    FileCode2,
    History,
    Image as ImageIcon,
    LayoutTemplate,
    Minus,
    Plus,
    Printer,
    QrCode,
    X,
} from '@lucide/vue';
import { computed, onMounted, ref, watch } from 'vue';
import { toast } from 'vue-sonner';
import EmptyState from '@/components/EmptyState.vue';
import FilterBar from '@/components/FilterBar.vue';
import Segmented from '@/components/labels/editor/Segmented.vue';
import LabelThumb from '@/components/labels/LabelThumb.vue';
import SheetPreview from '@/components/labels/SheetPreview.vue';
import StartPositionPicker from '@/components/labels/StartPositionPicker.vue';
import PageHeader from '@/components/PageHeader.vue';
import Pager from '@/components/Pager.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Switch } from '@/components/ui/switch';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { useCan } from '@/composables/useCan';
import { FONT_STACKS } from '@/lib/labels/fonts';
import { formatMm, sheetLayout } from '@/lib/labels/layout';
import type { LabelData, Plantilla } from '@/lib/labels/types';
import type { AssetListItem, Paginated } from '@/types/assets';

type PrintAsset = AssetListItem & { label_data: LabelData };

type FilterOptions = {
    companies: { id: number; name: string }[];
    branches: { id: number; name: string; company_id: number }[];
    departments: { id: number; name: string; company_id: number | null }[];
};

const props = defineProps<{
    assets: Paginated<PrintAsset>;
    filters: Record<string, string | undefined>;
    filterOptions: FilterOptions;
    labelSizes?: unknown;
    plantillas: Plantilla[];
    preseleccion: PrintAsset[];
    puede: { imprimir: boolean; disenar: boolean };
    maxActivos: number;
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'Etiquetas QR', href: '/etiquetas' }] },
});

const { can } = useCan();
const canPrint = computed(
    () => props.puede.imprimir || can('imprimir-etiquetas'),
);

// ------------------------------------------------------------- filtros
const search = ref(props.filters.q ?? '');
const companyFilter = ref(props.filters.company_id ?? 'all');
const branchFilter = ref(props.filters.branch_id ?? 'all');
const recentOnly = ref(props.filters.recent === '1');

function applyFilters() {
    const params = new URLSearchParams(window.location.search);
    router.get(
        '/etiquetas',
        {
            q: search.value || undefined,
            company_id:
                companyFilter.value !== 'all' ? companyFilter.value : undefined,
            branch_id:
                branchFilter.value !== 'all' ? branchFilter.value : undefined,
            recent: recentOnly.value ? '1' : undefined,
            plantilla: params.get('plantilla') ?? undefined,
            reimpresion_de: params.get('reimpresion_de') ?? undefined,
        },
        { preserveState: true, replace: true },
    );
}

function applySearch(value: string) {
    search.value = value;
    applyFilters();
}

const activeFiltersCount = computed(
    () =>
        (companyFilter.value !== 'all' ? 1 : 0) +
        (branchFilter.value !== 'all' ? 1 : 0) +
        (recentOnly.value ? 1 : 0),
);

function clearFilters() {
    search.value = '';
    companyFilter.value = 'all';
    branchFilter.value = 'all';
    recentOnly.value = false;
    applyFilters();
}

// ------------------------------------------------------------ selección
// Por public_id, para que la selección sobreviva al cambiar de página.
const selected = ref<Map<string, PrintAsset>>(new Map());
const allFiltered = ref(false);

function isSelected(asset: PrintAsset): boolean {
    return allFiltered.value || selected.value.has(asset.public_id);
}

function toggle(asset: PrintAsset) {
    if (allFiltered.value) {
        // Materializa la página actual y quita el activo.
        allFiltered.value = false;
        props.assets.data.forEach((a) => selected.value.set(a.public_id, a));
    }

    const next = new Map(selected.value);

    if (next.has(asset.public_id)) {
        next.delete(asset.public_id);
    } else {
        next.set(asset.public_id, asset);
    }

    selected.value = next;
}

const allOnPage = computed(
    () =>
        props.assets.data.length > 0 &&
        props.assets.data.every((a) => isSelected(a)),
);

function togglePage() {
    const next = new Map(selected.value);

    if (allOnPage.value) {
        allFiltered.value = false;
        props.assets.data.forEach((a) => next.delete(a.public_id));
    } else {
        props.assets.data.forEach((a) => next.set(a.public_id, a));
    }

    selected.value = next;
}

function clearSelection() {
    allFiltered.value = false;
    selected.value = new Map();
}

const count = computed(() =>
    allFiltered.value ? props.assets.total : selected.value.size,
);

const selectedList = computed<PrintAsset[]>(() =>
    allFiltered.value ? props.assets.data : [...selected.value.values()],
);

// ------------------------------------------------------------- opciones
const params = new URLSearchParams(
    typeof window !== 'undefined' ? window.location.search : '',
);
const reprintOf = ref<string | null>(params.get('reimpresion_de'));
const initialTemplate = Number(params.get('plantilla')) || null;

const plantillaId = ref<number | null>(
    (initialTemplate && props.plantillas.some((p) => p.id === initialTemplate)
        ? initialTemplate
        : null) ??
        (reprintOf.value
            ? null
            : (props.plantillas.find((p) => p.es_predeterminada)?.id ??
              props.plantillas[0]?.id ??
              null)),
);
const plantilla = computed(
    () => props.plantillas.find((p) => p.id === plantillaId.value) ?? null,
);

const modo = ref<'hoja' | 'etiqueta'>('hoja');
const posicion = ref(1);
const copias = ref(1);
const guias = ref(true);
const motivo = ref('');
const dpi = ref<203 | 300>(203);

watch(
    plantilla,
    (p) => {
        if (!p) {
            return;
        }

        guias.value = p.hoja.mostrar_guias;
        const l = sheetLayout(p.hoja, p.ancho_mm, p.alto_mm);
        modo.value = l.perPage <= 1 ? 'etiqueta' : 'hoja';
        posicion.value = 1;
    },
    { immediate: true },
);

const layout = computed(() =>
    plantilla.value
        ? sheetLayout(
              plantilla.value.hoja,
              plantilla.value.ancho_mm,
              plantilla.value.alto_mm,
          )
        : null,
);

const totalLabels = computed(() => count.value * copias.value);
const totalPages = computed(() => {
    if (!layout.value || totalLabels.value === 0) {
        return 0;
    }

    if (modo.value === 'etiqueta') {
        return totalLabels.value;
    }

    const perPage = Math.max(1, layout.value.perPage);

    return Math.ceil((totalLabels.value + posicion.value - 1) / perPage);
});

const freeAfter = computed(() => {
    if (!layout.value || modo.value === 'etiqueta' || totalLabels.value === 0) {
        return 0;
    }

    const perPage = Math.max(1, layout.value.perPage);
    const used = (totalLabels.value + posicion.value - 1) % perPage;

    return used === 0 ? 0 : perPage - used;
});

// ------------------------------------------------------------ vista previa
const tab = ref<'activos' | 'vista'>('activos');
const previewPage = ref(0);

const previewLabels = computed<LabelData[]>(() => {
    const list: LabelData[] = [];

    for (const asset of selectedList.value) {
        for (let i = 0; i < copias.value; i++) {
            list.push(asset.label_data);
        }

        if (list.length > 400) {
            break;
        }
    }

    return list;
});

const previewPages = computed(() => {
    if (!layout.value || previewLabels.value.length === 0) {
        return 0;
    }

    return modo.value === 'etiqueta'
        ? previewLabels.value.length
        : Math.ceil(
              (previewLabels.value.length + posicion.value - 1) /
                  Math.max(1, layout.value.perPage),
          );
});

watch([previewPages, modo], () => {
    if (previewPage.value >= previewPages.value) {
        previewPage.value = Math.max(0, previewPages.value - 1);
    }
});

// ------------------------------------------------------------ imprimir
function fields(extra: Record<string, string> = {}): Record<string, string> {
    const f: Record<string, string> = {
        copias: String(copias.value),
        posicion: String(modo.value === 'hoja' ? posicion.value : 1),
        modo: modo.value,
        guias: guias.value ? '1' : '0',
        ...extra,
    };

    if (plantillaId.value) {
        f.plantilla = String(plantillaId.value);
    }

    if (reprintOf.value) {
        f.reimpresion_de = reprintOf.value;
    }

    if (motivo.value.trim()) {
        f.motivo = motivo.value.trim();
    }

    if (allFiltered.value) {
        f.todos = '1';

        for (const key of [
            'q',
            'company_id',
            'branch_id',
            'department_id',
            'recent',
        ] as const) {
            if (props.filters[key]) {
                f[key] = String(props.filters[key]);
            }
        }
    } else {
        f.activos = [...selected.value.keys()].join(',');
    }

    return f;
}

function submit(
    action: string,
    extra: Record<string, string> = {},
    newTab = true,
) {
    if (count.value === 0) {
        toast.error('Selecciona al menos un activo.');

        return;
    }

    if (count.value > props.maxActivos) {
        toast.error(
            `El máximo por impresión es ${props.maxActivos} activos. Ajusta los filtros.`,
        );

        return;
    }

    const form = document.createElement('form');
    form.method = 'POST';
    form.action = action;

    if (newTab) {
        form.target = '_blank';
    }

    const token =
        document
            .querySelector('meta[name="csrf-token"]')
            ?.getAttribute('content') ?? '';

    for (const [name, value] of Object.entries({
        _token: token,
        ...fields(extra),
    })) {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = name;
        input.value = value;
        form.appendChild(input);
    }

    document.body.appendChild(form);
    form.submit();
    form.remove();
}

const printOpen = () => submit('/etiquetas/imprimir', { auto: '1' });
const printPreviewOnly = () => submit('/etiquetas/imprimir');
const downloadPdf = () => submit('/etiquetas/imprimir/pdf');
const downloadZpl = () =>
    submit('/etiquetas/imprimir/zpl', { dpi: String(dpi.value) }, false);
const downloadSvg = () => submit('/etiquetas/imprimir/svg', {}, false);

onMounted(() => {
    if (props.preseleccion.length > 0) {
        const next = new Map(selected.value);
        props.preseleccion.forEach((a) => next.set(a.public_id, a));
        selected.value = next;
        tab.value = 'vista';
    }
});

function typeName(asset: PrintAsset): string {
    return asset.assetType?.name ?? '';
}
</script>

<template>
    <Head title="Centro de impresión de etiquetas" />

    <div class="flex flex-col gap-6">
        <PageHeader
            title="Etiquetas QR"
            description="Selecciona activos, elige una plantilla y prepara la hoja adhesiva antes de imprimir"
            help-text="Puedes empezar a imprimir en cualquier lugar de una hoja ya usada (posición inicial), repetir cada etiqueta varias veces y descargar PDF, SVG o ZPL para impresoras térmicas Zebra. Cada impresión queda en la bitácora."
        >
            <template #actions>
                <Button v-if="canPrint" variant="outline" as-child>
                    <Link href="/etiquetas/bitacora"
                        ><History class="size-4" /> Bitácora</Link
                    >
                </Button>
                <Button v-if="puede.disenar" variant="outline" as-child>
                    <Link href="/etiquetas/plantillas"
                        ><LayoutTemplate class="size-4" /> Plantillas</Link
                    >
                </Button>
            </template>
        </PageHeader>

        <div
            v-if="reprintOf"
            class="flex items-start justify-between gap-3 rounded-lg border border-primary/30 bg-primary/5 px-4 py-3 text-sm"
            role="status"
        >
            <div>
                <p class="font-medium text-foreground">
                    Reimpresión de la impresión #{{ reprintOf }}
                </p>
                <p class="text-muted-foreground">
                    <template v-if="!plantillaId"
                        >Se usará el diseño tal como se imprimió
                        originalmente.</template
                    >
                    <template v-else
                        >Se usará la plantilla elegida abajo.</template
                    >
                    Indica el motivo para dejarlo en la bitácora.
                </p>
            </div>
            <Button
                variant="ghost"
                size="icon-sm"
                aria-label="Cancelar reimpresión"
                @click="reprintOf = null"
            >
                <X class="size-4" />
            </Button>
        </div>

        <div class="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_340px]">
            <!-- Columna principal -->
            <Tabs v-model="tab" class="min-w-0 gap-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <TabsList>
                        <TabsTrigger value="activos"
                            >Activos
                            <span
                                class="ml-1 text-muted-foreground tabular-nums"
                                >{{ count }}</span
                            ></TabsTrigger
                        >
                        <TabsTrigger value="vista" :disabled="!plantilla"
                            >Vista previa de la hoja</TabsTrigger
                        >
                    </TabsList>
                    <p class="text-sm text-muted-foreground" aria-live="polite">
                        {{ count }}
                        {{
                            count === 1
                                ? 'activo seleccionado'
                                : 'activos seleccionados'
                        }}
                    </p>
                </div>

                <TabsContent value="activos" class="mt-0 space-y-4">
                    <FilterBar
                        :search="search"
                        search-placeholder="Buscar por código, nombre o serie…"
                        :active-filters-count="activeFiltersCount"
                        @update:search="applySearch"
                        @clear="clearFilters"
                    >
                        <Select
                            v-model="companyFilter"
                            @update:model-value="applyFilters"
                        >
                            <SelectTrigger class="w-full lg:w-44"
                                ><SelectValue placeholder="Empresa"
                            /></SelectTrigger>
                            <SelectContent>
                                <SelectItem value="all"
                                    >Todas las empresas</SelectItem
                                >
                                <SelectItem
                                    v-for="c in filterOptions.companies"
                                    :key="c.id"
                                    :value="String(c.id)"
                                    >{{ c.name }}</SelectItem
                                >
                            </SelectContent>
                        </Select>
                        <Select
                            v-model="branchFilter"
                            @update:model-value="applyFilters"
                        >
                            <SelectTrigger class="w-full lg:w-44"
                                ><SelectValue placeholder="Sucursal"
                            /></SelectTrigger>
                            <SelectContent>
                                <SelectItem value="all"
                                    >Todas las sucursales</SelectItem
                                >
                                <SelectItem
                                    v-for="b in filterOptions.branches"
                                    :key="b.id"
                                    :value="String(b.id)"
                                    >{{ b.name }}</SelectItem
                                >
                            </SelectContent>
                        </Select>
                        <Button
                            :variant="recentOnly ? 'default' : 'outline'"
                            @click="
                                recentOnly = !recentOnly;
                                applyFilters();
                            "
                        >
                            Recién creados
                        </Button>
                    </FilterBar>

                    <div
                        v-if="
                            allOnPage &&
                            !allFiltered &&
                            assets.total > assets.data.length
                        "
                        class="flex flex-wrap items-center gap-2 rounded-md bg-muted px-3 py-2 text-sm"
                    >
                        Están seleccionados los {{ assets.data.length }} activos
                        de esta página.
                        <button
                            type="button"
                            class="font-medium text-primary hover:underline focus-visible:underline focus-visible:outline-none"
                            @click="allFiltered = true"
                        >
                            Seleccionar los {{ assets.total }} activos del
                            filtro
                        </button>
                    </div>
                    <div
                        v-if="allFiltered"
                        class="flex flex-wrap items-center gap-2 rounded-md bg-primary/10 px-3 py-2 text-sm"
                    >
                        Están seleccionados los {{ assets.total }} activos que
                        coinciden con el filtro.
                        <button
                            type="button"
                            class="font-medium text-primary hover:underline focus-visible:underline focus-visible:outline-none"
                            @click="clearSelection"
                        >
                            Quitar selección
                        </button>
                    </div>

                    <EmptyState
                        v-if="assets.data.length === 0"
                        :icon="QrCode"
                        title="No hay activos que coincidan con los filtros"
                        description="Ajusta la búsqueda o registra nuevos activos para generar sus etiquetas."
                    />

                    <div
                        v-else
                        class="overflow-hidden rounded-xl border border-border bg-card"
                    >
                        <div
                            class="grid grid-cols-[40px_minmax(0,1.1fr)_minmax(0,1.6fr)_minmax(0,1fr)] items-center gap-3 border-b border-border bg-muted/40 px-3 py-2 text-xs font-medium text-muted-foreground max-md:grid-cols-[40px_minmax(0,1fr)_minmax(0,1.4fr)]"
                        >
                            <Checkbox
                                :model-value="allOnPage"
                                aria-label="Seleccionar la página"
                                @update:model-value="togglePage"
                            />
                            <span>Código</span>
                            <span>Nombre</span>
                            <span class="max-md:hidden">Tipo · ubicación</span>
                        </div>
                        <ul>
                            <li
                                v-for="asset in assets.data"
                                :key="asset.public_id"
                                class="border-b border-border last:border-b-0"
                            >
                                <label
                                    class="grid cursor-pointer grid-cols-[40px_minmax(0,1.1fr)_minmax(0,1.6fr)_minmax(0,1fr)] items-center gap-3 px-3 py-2.5 text-sm transition-colors hover:bg-muted/40 max-md:grid-cols-[40px_minmax(0,1fr)_minmax(0,1.4fr)]"
                                    :class="
                                        isSelected(asset) ? 'bg-primary/5' : ''
                                    "
                                >
                                    <Checkbox
                                        :model-value="isSelected(asset)"
                                        :aria-label="`Seleccionar ${asset.internal_code}`"
                                        @update:model-value="toggle(asset)"
                                    />
                                    <span
                                        class="truncate font-mono text-xs text-foreground"
                                        >{{ asset.internal_code }}</span
                                    >
                                    <span class="truncate text-foreground">{{
                                        asset.name
                                    }}</span>
                                    <span
                                        class="truncate text-xs text-muted-foreground max-md:hidden"
                                    >
                                        {{ typeName(asset)
                                        }}<template v-if="asset.branch">
                                            · {{ asset.branch.name }}</template
                                        >
                                    </span>
                                </label>
                            </li>
                        </ul>
                    </div>

                    <div
                        class="flex flex-wrap items-center justify-between gap-3"
                    >
                        <div class="flex items-center gap-2">
                            <p class="text-sm text-muted-foreground">
                                {{ assets.total }} activos
                            </p>
                            <Button
                                v-if="count > 0"
                                variant="ghost"
                                size="sm"
                                @click="clearSelection"
                                >Limpiar selección</Button
                            >
                        </div>
                        <Pager :links="assets.links" />
                    </div>

                    <div
                        v-if="!allFiltered && selected.size > 0"
                        class="rounded-xl border border-border bg-card p-3"
                    >
                        <p
                            class="mb-2 text-xs font-medium text-muted-foreground"
                        >
                            Seleccionados
                        </p>
                        <ul class="flex flex-wrap gap-1.5">
                            <li
                                v-for="a in [...selected.values()].slice(0, 60)"
                                :key="a.public_id"
                            >
                                <button
                                    type="button"
                                    class="inline-flex items-center gap-1 rounded-md bg-muted px-2 py-1 font-mono text-[11px] text-foreground hover:bg-muted/70 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                                    :aria-label="`Quitar ${a.internal_code}`"
                                    @click="toggle(a)"
                                >
                                    {{ a.internal_code }}
                                    <X class="size-3 text-muted-foreground" />
                                </button>
                            </li>
                            <li
                                v-if="selected.size > 60"
                                class="px-2 py-1 text-[11px] text-muted-foreground"
                            >
                                y {{ selected.size - 60 }} más
                            </li>
                        </ul>
                    </div>
                </TabsContent>

                <TabsContent value="vista" class="mt-0">
                    <div
                        class="rounded-xl border border-border bg-muted/40 p-4 sm:p-6"
                    >
                        <template
                            v-if="
                                plantilla &&
                                previewLabels.length > 0 &&
                                layout?.fits
                            "
                        >
                            <div
                                class="mb-4 flex items-center justify-between gap-3"
                            >
                                <p class="text-sm text-muted-foreground">
                                    {{ modo === 'hoja' ? 'Hoja' : 'Etiqueta' }}
                                    {{ previewPage + 1 }} de {{ previewPages }}
                                    <span v-if="allFiltered" class="text-xs"
                                        >(vista con los activos de esta
                                        página)</span
                                    >
                                </p>
                                <div class="flex items-center gap-1">
                                    <Button
                                        variant="outline"
                                        size="icon-sm"
                                        :disabled="previewPage === 0"
                                        aria-label="Anterior"
                                        @click="previewPage--"
                                    >
                                        <ChevronLeft class="size-4" />
                                    </Button>
                                    <Button
                                        variant="outline"
                                        size="icon-sm"
                                        :disabled="
                                            previewPage >= previewPages - 1
                                        "
                                        aria-label="Siguiente"
                                        @click="previewPage++"
                                    >
                                        <ChevronRight class="size-4" />
                                    </Button>
                                </div>
                            </div>
                            <SheetPreview
                                :plantilla="plantilla"
                                :labels="previewLabels"
                                :posicion="posicion"
                                :modo="modo"
                                :guias="guias"
                                :page="previewPage"
                            />
                            <p
                                class="mt-4 text-center text-xs text-muted-foreground"
                            >
                                Vista ilustrativa. El documento exacto, con el
                                QR de cada activo, se genera al imprimir o
                                descargar el PDF.
                            </p>
                        </template>
                        <EmptyState
                            v-else
                            :icon="Printer"
                            :title="
                                layout && !layout.fits
                                    ? 'La etiqueta no cabe en la hoja'
                                    : 'Selecciona activos para ver la hoja'
                            "
                            :description="
                                layout && !layout.fits
                                    ? 'Ajusta los márgenes de la plantilla en el diseñador.'
                                    : 'La vista previa muestra cómo quedará cada etiqueta en la hoja adhesiva.'
                            "
                        />
                    </div>
                </TabsContent>
            </Tabs>

            <!-- Panel de impresión -->
            <aside
                class="space-y-5 rounded-xl border border-border bg-card p-4 lg:sticky lg:top-4"
                aria-label="Opciones de impresión"
            >
                <section class="space-y-2">
                    <div class="flex items-center justify-between">
                        <h2 class="text-sm font-semibold text-foreground">
                            Plantilla
                        </h2>
                        <Link
                            v-if="puede.disenar && plantilla"
                            :href="`/etiquetas/plantillas/${plantilla.id}/editar`"
                            class="text-xs text-primary hover:underline"
                            >Editar diseño</Link
                        >
                    </div>
                    <div
                        class="max-h-64 space-y-1 overflow-y-auto pr-1"
                        role="radiogroup"
                        aria-label="Plantilla"
                    >
                        <button
                            v-if="reprintOf"
                            type="button"
                            role="radio"
                            :aria-checked="plantillaId === null"
                            class="flex w-full items-center gap-3 rounded-lg border px-2.5 py-2 text-left text-sm transition-colors focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                            :class="
                                plantillaId === null
                                    ? 'border-primary bg-primary/5'
                                    : 'border-border hover:bg-muted/50'
                            "
                            @click="plantillaId = null"
                        >
                            Diseño original (copia guardada)
                        </button>
                        <button
                            v-for="p in plantillas"
                            :key="p.id ?? 0"
                            type="button"
                            role="radio"
                            :aria-checked="plantillaId === p.id"
                            class="flex w-full items-center gap-3 rounded-lg border px-2.5 py-2 text-left transition-colors focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                            :class="
                                plantillaId === p.id
                                    ? 'border-primary bg-primary/5'
                                    : 'border-border hover:bg-muted/50'
                            "
                            @click="plantillaId = p.id"
                        >
                            <span
                                class="flex h-10 w-16 shrink-0 items-center justify-center"
                            >
                                <LabelThumb
                                    :ancho="p.ancho_mm"
                                    :alto="p.alto_mm"
                                    :radio="p.radio_mm"
                                    :diseno="p.diseno"
                                    :data="selectedList[0]?.label_data ?? {}"
                                    :fonts="FONT_STACKS"
                                    :max-width="64"
                                    :max-height="40"
                                />
                            </span>
                            <span class="min-w-0">
                                <span
                                    class="block truncate text-sm font-medium text-foreground"
                                    >{{ p.nombre }}</span
                                >
                                <span
                                    class="block font-mono text-[11px] text-muted-foreground tabular-nums"
                                >
                                    {{ formatMm(p.ancho_mm) }} ×
                                    {{ formatMm(p.alto_mm) }} mm
                                    <span class="font-sans"
                                        >· {{ p.layout?.per_page ?? 0 }} por
                                        hoja</span
                                    >
                                </span>
                            </span>
                        </button>
                        <p
                            v-if="plantillas.length === 0"
                            class="text-sm text-muted-foreground"
                        >
                            No hay plantillas disponibles.
                            <Link
                                v-if="puede.disenar"
                                href="/etiquetas/plantillas/crear"
                                class="text-primary hover:underline"
                                >Crear una</Link
                            >
                        </p>
                    </div>
                </section>

                <section class="space-y-2">
                    <h2 class="text-sm font-semibold text-foreground">
                        Impresora
                    </h2>
                    <Segmented
                        v-model="modo"
                        :options="[
                            { value: 'hoja', label: 'Hoja adhesiva' },
                            { value: 'etiqueta', label: 'Una por página' },
                        ]"
                        aria-label="Tipo de impresión"
                    />
                    <p class="text-xs text-muted-foreground">
                        <template v-if="modo === 'hoja'"
                            >Acomoda varias etiquetas por hoja según los
                            márgenes de la plantilla.</template
                        >
                        <template v-else
                            >Cada página mide lo mismo que la etiqueta: para
                            impresoras térmicas o de rollo.</template
                        >
                    </p>
                </section>

                <section
                    v-if="modo === 'hoja' && layout && layout.fits && plantilla"
                    class="space-y-2"
                >
                    <h2 class="text-sm font-semibold text-foreground">
                        Posición inicial
                    </h2>
                    <StartPositionPicker
                        v-model="posicion"
                        :columns="layout.columns"
                        :rows="layout.rows"
                        :ancho="plantilla.ancho_mm"
                        :alto="plantilla.alto_mm"
                    />
                </section>

                <section class="space-y-3">
                    <div class="flex items-center justify-between gap-3">
                        <label
                            for="copias"
                            class="text-sm font-semibold text-foreground"
                            >Copias por activo</label
                        >
                        <div
                            class="flex items-center rounded-md border border-border"
                        >
                            <button
                                type="button"
                                class="flex size-8 items-center justify-center text-muted-foreground hover:text-foreground disabled:opacity-40"
                                aria-label="Menos copias"
                                :disabled="copias <= 1"
                                @click="copias--"
                            >
                                <Minus class="size-3.5" />
                            </button>
                            <input
                                id="copias"
                                v-model.number="copias"
                                type="number"
                                min="1"
                                max="100"
                                class="h-8 w-12 [appearance:textfield] border-x border-border bg-transparent text-center text-sm tabular-nums outline-none focus-visible:bg-muted/50 [&::-webkit-inner-spin-button]:appearance-none"
                                @change="
                                    copias = Math.min(
                                        100,
                                        Math.max(1, Math.round(copias || 1)),
                                    )
                                "
                            />
                            <button
                                type="button"
                                class="flex size-8 items-center justify-center text-muted-foreground hover:text-foreground disabled:opacity-40"
                                aria-label="Más copias"
                                :disabled="copias >= 100"
                                @click="copias++"
                            >
                                <Plus class="size-3.5" />
                            </button>
                        </div>
                    </div>
                    <label
                        v-if="modo === 'hoja'"
                        class="flex items-center justify-between gap-3 text-sm text-foreground"
                    >
                        Marcas de corte
                        <Switch v-model="guias" aria-label="Marcas de corte" />
                    </label>
                    <div v-if="reprintOf" class="space-y-1.5">
                        <label
                            for="motivo"
                            class="text-sm font-semibold text-foreground"
                            >Motivo de la reimpresión</label
                        >
                        <input
                            id="motivo"
                            v-model="motivo"
                            type="text"
                            maxlength="500"
                            placeholder="Ej. etiqueta dañada o despegada"
                            class="h-9 w-full rounded-md border border-input bg-transparent px-3 text-sm outline-none placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-3 focus-visible:ring-ring/50"
                        />
                    </div>
                </section>

                <div
                    class="rounded-lg bg-muted/60 px-3 py-2.5 text-sm"
                    aria-live="polite"
                >
                    <template v-if="count > 0 && plantilla && layout?.fits">
                        <p class="font-medium text-foreground">
                            {{ totalLabels }}
                            {{ totalLabels === 1 ? 'etiqueta' : 'etiquetas' }} ·
                            {{ totalPages }}
                            {{
                                modo === 'hoja'
                                    ? totalPages === 1
                                        ? 'hoja'
                                        : 'hojas'
                                    : totalPages === 1
                                      ? 'página'
                                      : 'páginas'
                            }}
                        </p>
                        <p
                            v-if="modo === 'hoja' && freeAfter > 0"
                            class="text-xs text-muted-foreground"
                        >
                            Quedarán {{ freeAfter }} etiquetas libres en la
                            última hoja: la próxima vez empieza en la posición
                            {{ layout.perPage - freeAfter + 1 }}.
                        </p>
                    </template>
                    <p
                        v-else-if="layout && !layout.fits"
                        class="text-destructive"
                    >
                        La etiqueta no cabe en la hoja de esta plantilla.
                    </p>
                    <p v-else class="text-muted-foreground">
                        Selecciona al menos un activo.
                    </p>
                </div>

                <div v-if="canPrint" class="space-y-2">
                    <Button
                        class="w-full"
                        :disabled="count === 0 || (!plantilla && !reprintOf)"
                        @click="printOpen"
                    >
                        <Printer class="size-4" /> Imprimir
                    </Button>
                    <div class="grid grid-cols-2 gap-2">
                        <Button
                            variant="outline"
                            :disabled="
                                count === 0 || (!plantilla && !reprintOf)
                            "
                            @click="downloadPdf"
                        >
                            <Download class="size-4" /> Descargar PDF
                        </Button>
                        <DropdownMenu>
                            <DropdownMenuTrigger as-child>
                                <Button
                                    variant="outline"
                                    :disabled="
                                        count === 0 ||
                                        (!plantilla && !reprintOf)
                                    "
                                    >Más formatos</Button
                                >
                            </DropdownMenuTrigger>
                            <DropdownMenuContent align="end" class="w-64">
                                <DropdownMenuItem @select="printPreviewOnly">
                                    <Printer class="size-4" /> Abrir página de
                                    impresión sin imprimir
                                </DropdownMenuItem>
                                <DropdownMenuItem @select="downloadSvg">
                                    <ImageIcon class="size-4" /> Descargar SVG
                                    (vectorial)
                                </DropdownMenuItem>
                                <DropdownMenuSeparator />
                                <DropdownMenuLabel
                                    class="text-xs font-normal text-muted-foreground"
                                    >Impresora térmica Zebra
                                    (ZPL)</DropdownMenuLabel
                                >
                                <DropdownMenuItem
                                    @select="
                                        dpi = 203;
                                        downloadZpl();
                                    "
                                >
                                    <FileCode2 class="size-4" /> Descargar ZPL ·
                                    203 dpi
                                </DropdownMenuItem>
                                <DropdownMenuItem
                                    @select="
                                        dpi = 300;
                                        downloadZpl();
                                    "
                                >
                                    <FileCode2 class="size-4" /> Descargar ZPL ·
                                    300 dpi
                                </DropdownMenuItem>
                            </DropdownMenuContent>
                        </DropdownMenu>
                    </div>
                    <p
                        class="text-[11px] leading-relaxed text-muted-foreground"
                    >
                        Al imprimir desde el navegador elige escala 100 % y
                        márgenes «Ninguno». El ZPL usa QR estándar (sin estilos)
                        y omite logotipos.
                    </p>
                </div>
                <p v-else class="text-sm text-muted-foreground">
                    No tienes permiso para imprimir etiquetas.
                </p>
            </aside>
        </div>
    </div>
</template>
