<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    ArrowDownUp,
    ArrowUpRight,
    Copy,
    Download,
    FileArchive,
    LayoutGrid,
    ListChecks,
    MoreHorizontal,
    Pencil,
    Plus,
    Printer,
    QrCode,
    Rows3,
    Search,
    SearchX,
    SlidersHorizontal,
    SquareCheck,
    Group,
    X,
} from '@lucide/vue';
import {
    refDebounced,
    useDebounceFn,
    useEventListener,
    useLocalStorage,
    useMediaQuery,
} from '@vueuse/core';
import { computed, nextTick, ref, watch } from 'vue';
import { toast } from 'vue-sonner';
import AssetCard from '@/components/assets/AssetCard.vue';
import AssetFilterMenu from '@/components/assets/AssetFilterMenu.vue';
import { formatShortDate } from '@/components/assets/assetList';
import type { AssetAction, AssetGroup } from '@/components/assets/assetList';
import AssetPreviewPanel from '@/components/assets/AssetPreviewPanel.vue';
import AssetRow from '@/components/assets/AssetRow.vue';
import AssetTableRow from '@/components/assets/AssetTableRow.vue';
import Combobox from '@/components/Combobox.vue';
import EmptyState from '@/components/EmptyState.vue';
import LabelSizeDialog from '@/components/labels/LabelSizeDialog.vue';
import PageHeader from '@/components/PageHeader.vue';
import Pager from '@/components/Pager.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetHeader,
    SheetTitle,
} from '@/components/ui/sheet';
import { useCan } from '@/composables/useCan';
import { getJson } from '@/lib/http';
import type {
    LabelColumns,
    LabelSizeKey,
    LabelSizesConfig,
} from '@/lib/labelSizes';
import type { AssetListItem, Paginated, StatusOption } from '@/types/assets';

type FilterOptions = {
    companies: { id: number; name: string }[];
    branches: { id: number; name: string; company_id: number }[];
    departments: { id: number; name: string; company_id: number | null }[];
    assetTypes: { id: number; name: string }[];
    brands: { id: number; name: string }[];
    responsiblePeople: { id: number; full_name: string }[];
    statuses: StatusOption[];
};

const props = defineProps<{
    assets: Paginated<AssetListItem>;
    filters: Record<string, string | undefined>;
    filterOptions: FilterOptions;
    labelSizes: LabelSizesConfig;
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'Activos', href: '/activos' }] },
});

const { can } = useCan();
const isDesktop = useMediaQuery('(min-width: 1024px)');

// ── Filtros (viven en la URL) ───────────────────────────────────────────
const filterKeys = [
    'company_id',
    'branch_id',
    'department_id',
    'asset_type_id',
    'brand_id',
    'responsible_id',
    'status',
    'in_inventory',
] as const;
type FilterKey = (typeof filterKeys)[number];

const DEFAULT_SORT = 'created_at:desc';

function readFilters(filters: Record<string, string | undefined>) {
    return Object.fromEntries(
        filterKeys.map((key) => [key, String(filters[key] ?? 'all')]),
    ) as Record<FilterKey, string>;
}

function readSort(filters: Record<string, string | undefined>): string {
    return `${filters.sort ?? 'created_at'}:${filters.direction === 'asc' ? 'asc' : 'desc'}`;
}

const search = ref(props.filters.q ?? '');
const filterState = ref(readFilters(props.filters));
const dates = ref({
    from: props.filters.from ?? '',
    to: props.filters.to ?? '',
});
const sort = ref(readSort(props.filters));
const searchInput = ref<InstanceType<typeof Input> | null>(null);

// Al ir atrás/adelante en el historial, la pantalla refleja la URL.
watch(
    () => props.filters,
    (filters) => {
        filterState.value = readFilters(filters);
        dates.value = { from: filters.from ?? '', to: filters.to ?? '' };
        sort.value = readSort(filters);

        const typing =
            document.activeElement !== null &&
            searchInput.value?.$el === document.activeElement;

        if (!typing) {
            search.value = filters.q ?? '';
        }
    },
);

const sortOptions = [
    { value: 'created_at:desc', label: 'Más recientes' },
    { value: 'created_at:asc', label: 'Más antiguos' },
    { value: 'name:asc', label: 'Nombre A–Z' },
    { value: 'name:desc', label: 'Nombre Z–A' },
    { value: 'internal_code:asc', label: 'Código' },
    { value: 'acquired_at:desc', label: 'Adquisición reciente' },
    { value: 'last_reviewed_at:asc', label: 'Revisión más antigua' },
];

const branchOptions = computed(() =>
    filterState.value.company_id === 'all'
        ? props.filterOptions.branches
        : props.filterOptions.branches.filter(
              (b) => String(b.company_id) === filterState.value.company_id,
          ),
);

type Option = { value: string; label: string };

function withAll(label: string, options: Option[]): Option[] {
    return [{ value: 'all', label }, ...options];
}

const companyOptions = computed(() =>
    withAll(
        'Todas las empresas',
        props.filterOptions.companies.map((c) => ({
            value: String(c.id),
            label: c.name,
        })),
    ),
);
const branchComboOptions = computed(() =>
    withAll(
        'Todas las sucursales',
        branchOptions.value.map((b) => ({
            value: String(b.id),
            label: b.name,
        })),
    ),
);
const departmentOptions = computed(() =>
    withAll(
        'Todas las áreas',
        props.filterOptions.departments.map((d) => ({
            value: String(d.id),
            label: d.name,
        })),
    ),
);
const assetTypeOptions = computed(() =>
    withAll(
        'Todos los tipos',
        props.filterOptions.assetTypes.map((t) => ({
            value: String(t.id),
            label: t.name,
        })),
    ),
);
const brandOptions = computed(() =>
    withAll(
        'Todas las marcas',
        props.filterOptions.brands.map((b) => ({
            value: String(b.id),
            label: b.name,
        })),
    ),
);
const responsibleOptions = computed(() =>
    withAll(
        'Todos los responsables',
        props.filterOptions.responsiblePeople.map((r) => ({
            value: String(r.id),
            label: r.full_name,
        })),
    ),
);
const statusOptions = computed(() =>
    withAll(
        'Todos los estados',
        props.filterOptions.statuses.map((s) => ({
            value: s.value,
            label: s.label,
        })),
    ),
);
const inventoryOptions: Option[] = [
    { value: 'all', label: 'Todos' },
    { value: '1', label: 'En inventario' },
    { value: '0', label: 'Dados de baja' },
];

function currentFilterParams(): Record<string, string | undefined> {
    const params: Record<string, string | undefined> = {
        q: search.value || undefined,
        from: dates.value.from || undefined,
        to: dates.value.to || undefined,
    };

    for (const key of filterKeys) {
        const value = filterState.value[key];
        params[key] = value !== 'all' ? value : undefined;
    }

    return params;
}

// Sólo vale la respuesta de la última visita: las anteriores se cancelan.
const loading = ref(false);
let cancelToken: { cancel: () => void } | null = null;
let visitId = 0;

function applyFilters() {
    const params = currentFilterParams();

    if (sort.value !== DEFAULT_SORT) {
        [params.sort, params.direction] = sort.value.split(':');
    }

    cancelToken?.cancel();

    const id = ++visitId;
    loading.value = true;

    router.get('/activos', params, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
        only: ['assets', 'filters'],
        onCancelToken: (token) => (cancelToken = token),
        onFinish: () => {
            if (id === visitId) {
                loading.value = false;
            }
        },
    });
}

// Esqueleto sólo si la respuesta tarda: evita parpadeos al escribir.
const loadingDelayed = refDebounced(loading, 180);
const showSkeleton = computed(() => loading.value && loadingDelayed.value);

// La búsqueda se aplica sola mientras se escribe (con una pausa corta).
const applySearch = useDebounceFn(() => applyFilters(), 280);

function clearSearch() {
    search.value = '';
    applyFilters();
}

function onCompanyFilterChange() {
    // Encadenamiento hacia adelante: si la sucursal o el área elegidas no
    // pertenecen a la nueva empresa, se limpian.
    const branch = props.filterOptions.branches.find(
        (b) => String(b.id) === filterState.value.branch_id,
    );

    if (branch && String(branch.company_id) !== filterState.value.company_id) {
        filterState.value.branch_id = 'all';
    }

    const department = props.filterOptions.departments.find(
        (d) => String(d.id) === filterState.value.department_id,
    );

    if (
        department &&
        department.company_id !== null &&
        String(department.company_id) !== filterState.value.company_id
    ) {
        filterState.value.department_id = 'all';
    }

    applyFilters();
}

function onBranchFilterChange() {
    // Encadenamiento inverso: elegir una sucursal selecciona su empresa.
    if (filterState.value.branch_id !== 'all') {
        const branch = props.filterOptions.branches.find(
            (b) => String(b.id) === filterState.value.branch_id,
        );

        if (branch) {
            filterState.value.company_id = String(branch.company_id);
        }
    }

    applyFilters();
}

function clearFilters() {
    search.value = '';
    filterState.value = readFilters({});
    dates.value = { from: '', to: '' };
    applyFilters();
}

const activeFiltersCount = computed(
    () =>
        filterKeys.filter((key) => filterState.value[key] !== 'all').length +
        (dates.value.from ? 1 : 0) +
        (dates.value.to ? 1 : 0),
);
const hasCriteria = computed(
    () => Boolean(search.value) || activeFiltersCount.value > 0,
);

// Filtros sin chip propio: se muestran como chips quitables.
const extraChips = computed(() => {
    const sources: [FilterKey, Option[]][] = [
        ['company_id', companyOptions.value],
        ['department_id', departmentOptions.value],
        ['brand_id', brandOptions.value],
        ['responsible_id', responsibleOptions.value],
    ];

    const chips: { key: string; label: string; remove: () => void }[] = sources
        .filter(([key]) => filterState.value[key] !== 'all')
        .map(([key, options]) => ({
            key,
            label:
                options.find((o) => o.value === filterState.value[key])
                    ?.label ?? filterState.value[key],
            remove: () => {
                filterState.value[key] = 'all';
                applyFilters();
            },
        }));

    for (const [key, prefix] of [
        ['from', 'Desde'],
        ['to', 'Hasta'],
    ] as const) {
        if (dates.value[key]) {
            chips.push({
                key,
                label: `${prefix} ${formatShortDate(dates.value[key])}`,
                remove: () => {
                    dates.value[key] = '';
                    applyFilters();
                },
            });
        }
    }

    return chips;
});

const exportUrl = computed(() => {
    const params = new URLSearchParams();

    for (const [key, value] of Object.entries(currentFilterParams())) {
        if (value !== undefined) {
            params.set(key, value);
        }
    }

    return `/activos-exportar?${params.toString()}`;
});

const filtersOpen = ref(false);

// ── Vista y agrupación (se recuerdan en este navegador) ─────────────────
const view = useLocalStorage<'list' | 'grid'>('activos:vista-v2', 'grid');
const groupBy = useLocalStorage<string>('activos:grupo', 'none');
const groupOptions = [
    { value: 'none', label: 'Sin agrupar' },
    { value: 'type', label: 'Por tipo' },
    { value: 'branch', label: 'Por sucursal' },
    { value: 'status', label: 'Por estado' },
];

// Se agrupa sobre los activos de la página actual, sin otra consulta.
const groups = computed<AssetGroup[]>(() => {
    if (!['type', 'branch', 'status'].includes(groupBy.value)) {
        return [{ key: 'all', label: '', items: props.assets.data }];
    }

    const map = new Map<string, AssetGroup>();

    for (const asset of props.assets.data) {
        const label =
            groupBy.value === 'type'
                ? (asset.assetType?.name ?? 'Sin tipo')
                : groupBy.value === 'branch'
                  ? (asset.branch?.name ?? 'Sin sucursal')
                  : (asset.status?.label ?? 'Sin estado');

        if (!map.has(label)) {
            map.set(label, { key: label, label, items: [] });
        }

        map.get(label)?.items.push(asset);
    }

    return [...map.values()].sort((a, b) => a.label.localeCompare(b.label));
});
const orderedAssets = computed(() => groups.value.flatMap((g) => g.items));

// ── Panel de detalle (escritorio) ───────────────────────────────────────
const activeId = ref<number | null>(null);
const activeAsset = computed(
    () =>
        (isDesktop.value &&
            props.assets.data.find((a) => a.id === activeId.value)) ||
        null,
);
const activePosition = computed(
    () => orderedAssets.value.findIndex((a) => a.id === activeId.value) + 1,
);

function rowElement(id: number): HTMLElement | null {
    return document.querySelector<HTMLElement>(`[data-asset-row="${id}"]`);
}

// El panel empieza justo debajo del encabezado de la aplicación, esté fijo
// o se haya ido con el scroll.
const panelTop = ref(64);

function measurePanelTop() {
    const header = document.querySelector('main header');

    panelTop.value = Math.max(
        0,
        Math.round(header?.getBoundingClientRect().bottom ?? 0),
    );
}

useEventListener(window, 'scroll', measurePanelTop, { passive: true });
useEventListener(window, 'resize', measurePanelTop, { passive: true });

function openPanel(asset: AssetListItem) {
    measurePanelTop();
    activeId.value = asset.id;

    nextTick(() => {
        const row = rowElement(asset.id);
        row?.scrollIntoView({ block: 'nearest' });
        row?.focus({ preventScroll: true });
    });
}

function closePanel() {
    activeId.value = null;
}

function stepPanel(delta: number, fromId = activeId.value) {
    const list = orderedAssets.value;
    const index = list.findIndex((a) => a.id === fromId);
    const next =
        list[Math.min(Math.max(index + delta, 0), list.length - 1)] ?? null;

    if (next) {
        openPanel(next);
    }
}

function visit(asset: AssetListItem) {
    router.visit(`/activos/${asset.public_id}`);
}

function edit(asset: AssetListItem) {
    router.visit(`/activos/${asset.public_id}/editar`);
}

// ── Selección múltiple ──────────────────────────────────────────────────
// 'ids': activos marcados uno por uno (o "toda la página").
// 'all_filtered': "los N resultados filtrados" — no se guarda una lista de
// IDs; al generar el PDF/ZIP se reenvían los filtros y el backend repite la
// consulta, así que funciona sin importar cuántos sean.
const selectionActive = ref(false);
const selectionMode = ref<'ids' | 'all_filtered'>('ids');
const selected = ref<Set<number>>(new Set());

const selectedCount = computed(() =>
    selectionMode.value === 'all_filtered'
        ? props.assets.total
        : selected.value.size,
);
const selecting = computed(
    () => selectionActive.value || selectedCount.value > 0,
);

function startSelection() {
    selectionActive.value = true;
}

function cancelSelection() {
    selectionActive.value = false;
    clearSelection();
}

/**
 * En modo "todos los filtrados", tocar una casilla puntual obliga a
 * convertir esa selección abstracta en IDs concretos para poder quitar uno.
 */
async function materializeAllFilteredSelection() {
    const result = await getJson<{
        ids?: number[];
        total?: number;
        message?: string;
    }>('/activos/ids-filtrados', currentFilterParams());

    if (!result.ids) {
        toast.error(
            result.message ?? 'No se pudo cargar la selección completa.',
        );

        return false;
    }

    selectionMode.value = 'ids';
    selected.value = new Set(result.ids);

    return true;
}

function isSelected(id: number): boolean {
    return selectionMode.value === 'all_filtered' || selected.value.has(id);
}

async function toggleSelect(id: number) {
    if (
        selectionMode.value === 'all_filtered' &&
        !(await materializeAllFilteredSelection())
    ) {
        return;
    }

    const next = new Set(selected.value);

    if (!next.delete(id)) {
        next.add(id);
    }

    selected.value = next;
}

function selectFromLongPress(id: number) {
    startSelection();

    if (!isSelected(id)) {
        toggleSelect(id);
    }
}

const allOnPageSelected = computed(
    () =>
        props.assets.data.length > 0 &&
        (selectionMode.value === 'all_filtered' ||
            props.assets.data.every((a) => selected.value.has(a.id))),
);

function selectAllOnPage() {
    selectionMode.value = 'ids';
    selected.value = new Set([
        ...selected.value,
        ...props.assets.data.map((asset) => asset.id),
    ]);
}

function clearSelection() {
    selectionMode.value = 'ids';
    selected.value = new Set();
}

function togglePage() {
    if (allOnPageSelected.value) {
        clearSelection();
    } else {
        selectAllOnPage();
    }
}

function selectAllFiltered() {
    selectionMode.value = 'all_filtered';
    selected.value = new Set();
}

function submitSelectionForm(
    action: string,
    extraFields: Record<string, string> = {},
) {
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = action;
    form.target = '_blank';

    const fields: Record<string, string | undefined> = {
        _token:
            document
                .querySelector('meta[name="csrf-token"]')
                ?.getAttribute('content') ?? '',
        ...extraFields,
        selection_mode: selectionMode.value,
        ...(selectionMode.value === 'all_filtered'
            ? currentFilterParams()
            : {}),
    };

    const append = (name: string, value: string) => {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = name;
        input.value = value;
        form.appendChild(input);
    };

    for (const [name, value] of Object.entries(fields)) {
        if (value !== undefined) {
            append(name, value);
        }
    }

    if (selectionMode.value === 'ids') {
        selected.value.forEach((id) => append('asset_ids[]', String(id)));
    }

    document.body.appendChild(form);
    form.submit();
    document.body.removeChild(form);
}

function downloadQrZip() {
    submitSelectionForm('/activos-qr-zip');
}

// ↑/↓ recorren los activos, Enter abre la ficha y Esc cierra el panel.
useEventListener(document, 'keydown', (event: KeyboardEvent) => {
    if (
        !isDesktop.value ||
        event.defaultPrevented ||
        event.altKey ||
        event.metaKey ||
        event.ctrlKey
    ) {
        return;
    }

    const target = event.target as HTMLElement | null;

    if (
        target?.closest(
            'input, textarea, select, [contenteditable="true"], [role="dialog"], [role="menu"], [role="listbox"]',
        ) ||
        document.querySelector(
            '[role="dialog"][data-state="open"], [role="menu"][data-state="open"], [role="listbox"][data-state="open"]',
        )
    ) {
        return;
    }

    const focusedId =
        Number(
            target?.closest<HTMLElement>('[data-asset-row]')?.dataset.assetRow,
        ) || null;
    const onControl = Boolean(
        target?.closest('button, a, [role="checkbox"]') &&
        !target.matches('[data-asset-row]'),
    );
    const currentId = activeAsset.value?.id ?? focusedId;

    switch (event.key) {
        case 'ArrowDown':
        case 'ArrowUp':
            if (currentId !== null) {
                event.preventDefault();
                stepPanel(event.key === 'ArrowDown' ? 1 : -1, currentId);
            }

            break;
        case 'Enter':
        case ' ': {
            if (onControl) {
                break;
            }

            const focused = props.assets.data.find((a) => a.id === focusedId);

            if (event.key === 'Enter' && activeAsset.value) {
                event.preventDefault();
                visit(activeAsset.value);
            } else if (focused) {
                event.preventDefault();
                openPanel(focused);
            }

            break;
        }
        case 'Escape':
            if (activeAsset.value) {
                closePanel();
            } else if (selecting.value) {
                cancelSelection();
            }

            break;
    }
});

// ── Etiquetas: en lote (selección) o de un solo activo ──────────────────
const sizeDialogOpen = ref(false);
const labelTarget = ref<AssetListItem | null>(null);

function openBulkLabels() {
    labelTarget.value = null;
    sizeDialogOpen.value = true;
}

function openLabelFor(asset: AssetListItem) {
    labelTarget.value = asset;
    sizeDialogOpen.value = true;
}

const labelPreviewSource = computed(() => {
    if (labelTarget.value) {
        return labelTarget.value;
    }

    if (selectionMode.value === 'all_filtered') {
        return props.assets.data[0] ?? null;
    }

    return (
        props.assets.data.find((asset) => selected.value.has(asset.id)) ?? null
    );
});

const previewAsset = computed(() =>
    labelPreviewSource.value
        ? {
              type_name: (
                  labelPreviewSource.value.assetType?.name ?? ''
              ).toUpperCase(),
              name: labelPreviewSource.value.name,
              internal_code: labelPreviewSource.value.internal_code,
              serial_number: labelPreviewSource.value.serial_number,
              company_name: labelPreviewSource.value.company?.name ?? '',
              qr_image_url: `/activos/${labelPreviewSource.value.public_id}/qr`,
          }
        : null,
);

function generateLabels(payload: {
    size: LabelSizeKey;
    columns: LabelColumns;
    widthMm: number;
    heightMm: number;
}) {
    if (labelTarget.value) {
        const params = new URLSearchParams({ size: payload.size });

        if (payload.size === 'custom') {
            params.set('width_mm', String(payload.widthMm));
            params.set('height_mm', String(payload.heightMm));
        }

        window.open(
            `/activos/${labelTarget.value.public_id}/etiqueta?${params.toString()}`,
            '_blank',
        );

        return;
    }

    submitSelectionForm('/etiquetas/pdf', {
        columns: String(payload.columns),
        size: payload.size,
        width_mm: String(payload.widthMm),
        height_mm: String(payload.heightMm),
    });
}

// ── Acciones por activo (menú "⋯" y clic derecho) ───────────────────────
async function copyCode(asset: AssetListItem) {
    try {
        await navigator.clipboard.writeText(asset.internal_code);
        toast.success(`Código ${asset.internal_code} copiado.`);
    } catch {
        toast.error('No se pudo copiar el código.');
    }
}

const rowActions = computed<AssetAction[]>(() => [
    { key: 'open', label: 'Abrir ficha', icon: ArrowUpRight, run: visit },
    ...(can('editar-activos')
        ? [{ key: 'edit', label: 'Editar', icon: Pencil, run: edit }]
        : []),
    {
        key: 'label',
        label: 'Imprimir etiqueta',
        icon: Printer,
        run: openLabelFor,
    },
    {
        key: 'qr',
        label: 'Descargar QR',
        icon: QrCode,
        run: (asset) => {
            window.location.href = `/activos/${asset.public_id}/qr/descargar`;
        },
    },
    { key: 'copy', label: 'Copiar código', icon: Copy, run: copyCode },
    {
        key: 'select',
        label: 'Seleccionar',
        icon: SquareCheck,
        separatorBefore: true,
        run: (asset) => {
            toggleSelect(asset.id);
        },
    },
]);

const rangeLabel = computed(() =>
    props.assets.total === 0
        ? ''
        : `${props.assets.from ?? 0}–${props.assets.to ?? 0} de ${props.assets.total}`,
);
</script>

<template>
    <Head title="Activos" />

    <div
        class="flex flex-col gap-4"
        :class="[activeAsset && 'xl:mr-[404px]', selecting && 'pb-24']"
    >
        <PageHeader title="Activos" :count="assets.total">
            <template #actions>
                <DropdownMenu>
                    <DropdownMenuTrigger as-child>
                        <Button
                            variant="outline"
                            class="size-11 lg:size-9"
                            aria-label="Más acciones"
                        >
                            <MoreHorizontal
                                class="size-[18px]"
                                stroke-width="1.75"
                            />
                        </Button>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent
                        align="end"
                        class="w-56 shadow-[var(--shadow-overlay)]"
                    >
                        <DropdownMenuItem
                            class="min-h-11 lg:min-h-0"
                            @select="
                                selecting ? cancelSelection() : startSelection()
                            "
                        >
                            <ListChecks stroke-width="1.75" />
                            {{
                                selecting
                                    ? 'Cancelar selección'
                                    : 'Seleccionar para etiquetas'
                            }}
                        </DropdownMenuItem>
                        <DropdownMenuItem as-child class="min-h-11 lg:min-h-0">
                            <a :href="exportUrl">
                                <Download stroke-width="1.75" />
                                Exportar a Excel
                            </a>
                        </DropdownMenuItem>
                    </DropdownMenuContent>
                </DropdownMenu>
                <Button
                    v-if="can('crear-activos')"
                    as-child
                    class="h-11 px-4 lg:h-9"
                >
                    <Link href="/activos/crear">
                        <Plus class="size-4" />
                        Nuevo activo
                    </Link>
                </Button>
            </template>
        </PageHeader>

        <!-- Barra de herramientas -->
        <div class="flex flex-col gap-2.5">
            <div class="flex items-center gap-2">
                <label class="relative min-w-0 flex-1 lg:max-w-sm">
                    <span class="sr-only">Buscar activos</span>
                    <Search
                        class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-ink-3"
                        stroke-width="1.75"
                    />
                    <Input
                        ref="searchInput"
                        v-model="search"
                        type="search"
                        enterkeyhint="search"
                        autocomplete="off"
                        placeholder="Nombre, código, serie o responsable"
                        class="h-11 pr-10 pl-9 lg:h-9 [&::-webkit-search-cancel-button]:hidden"
                        @update:model-value="applySearch"
                    />
                    <button
                        v-if="search"
                        type="button"
                        class="absolute top-1/2 right-1 grid size-9 -translate-y-1/2 place-items-center rounded-md text-muted-foreground hover:text-foreground lg:size-7"
                        aria-label="Borrar búsqueda"
                        @click="clearSearch"
                    >
                        <X class="size-4" stroke-width="1.75" />
                    </button>
                </label>

                <div class="ml-auto flex items-center gap-1.5">
                    <div class="hidden items-center gap-1.5 lg:flex">
                        <AssetFilterMenu
                            v-model="sort"
                            label="Orden"
                            :icon="ArrowDownUp"
                            :options="sortOptions"
                            :none-value="DEFAULT_SORT"
                            align="end"
                            @update:model-value="applyFilters"
                        />
                        <AssetFilterMenu
                            v-model="groupBy"
                            label="Agrupar"
                            :icon="Group"
                            :options="groupOptions"
                            none-value="none"
                            align="end"
                        />
                    </div>
                    <div
                        role="group"
                        aria-label="Vista"
                        class="flex h-11 items-center gap-0.5 rounded-md border border-border bg-card p-0.5 lg:h-8"
                    >
                        <button
                            v-for="option in [
                                {
                                    value: 'list' as const,
                                    label: 'Tabla',
                                    icon: Rows3,
                                },
                                {
                                    value: 'grid' as const,
                                    label: 'Tarjetas',
                                    icon: LayoutGrid,
                                },
                            ]"
                            :key="option.value"
                            type="button"
                            class="grid h-full w-10 place-items-center rounded-[5px] transition-colors duration-(--dur-micro) outline-none focus-visible:ring-2 focus-visible:ring-ring lg:w-8"
                            :class="
                                view === option.value
                                    ? 'bg-muted text-foreground'
                                    : 'text-ink-3 hover:text-foreground'
                            "
                            :aria-label="`Vista de ${option.label.toLowerCase()}`"
                            :aria-pressed="view === option.value"
                            :title="option.label"
                            @click="view = option.value"
                        >
                            <component
                                :is="option.icon"
                                class="size-4"
                                stroke-width="1.75"
                            />
                        </button>
                    </div>
                </div>
            </div>

            <!-- Chips de filtro: se desplazan en horizontal en el celular -->
            <div
                class="-mx-4 flex [scrollbar-width:none] items-center gap-2 overflow-x-auto px-4 py-1 sm:-mx-6 sm:px-6 lg:mx-0 lg:flex-wrap lg:overflow-visible lg:px-0 lg:py-0 [&::-webkit-scrollbar]:hidden"
            >
                <button
                    type="button"
                    class="filter-chip"
                    :class="activeFiltersCount > 0 && 'is-active'"
                    @click="filtersOpen = true"
                >
                    <SlidersHorizontal
                        class="size-3.5 shrink-0"
                        stroke-width="1.75"
                    />
                    Filtros
                    <span v-if="activeFiltersCount" class="tabular-nums">{{
                        activeFiltersCount
                    }}</span>
                </button>
                <AssetFilterMenu
                    v-model="filterState.status"
                    label="Estado"
                    :options="statusOptions"
                    @update:model-value="applyFilters"
                />
                <AssetFilterMenu
                    v-model="filterState.asset_type_id"
                    label="Tipo"
                    :options="assetTypeOptions"
                    @update:model-value="applyFilters"
                />
                <AssetFilterMenu
                    v-model="filterState.branch_id"
                    label="Sucursal"
                    :options="branchComboOptions"
                    @update:model-value="onBranchFilterChange"
                />
                <AssetFilterMenu
                    v-model="filterState.in_inventory"
                    label="Inventario"
                    :options="inventoryOptions"
                    @update:model-value="applyFilters"
                />
                <button
                    v-for="chip in extraChips"
                    :key="chip.key"
                    type="button"
                    class="filter-chip is-active"
                    :aria-label="`Quitar filtro ${chip.label}`"
                    @click="chip.remove"
                >
                    <span class="max-w-44 truncate">{{ chip.label }}</span>
                    <X class="size-3.5 shrink-0" stroke-width="1.75" />
                </button>
                <span class="lg:hidden">
                    <AssetFilterMenu
                        v-model="sort"
                        label="Orden"
                        :icon="ArrowDownUp"
                        :options="sortOptions"
                        :none-value="DEFAULT_SORT"
                        @update:model-value="applyFilters"
                    />
                </span>
                <button
                    v-if="hasCriteria"
                    type="button"
                    class="h-9 shrink-0 rounded-md px-2 text-[13px] font-medium text-muted-foreground hover:text-foreground lg:h-8"
                    @click="clearFilters"
                >
                    Limpiar
                </button>
            </div>
        </div>

        <!-- Sin activos / sin resultados -->
        <EmptyState
            v-if="assets.data.length === 0 && !showSkeleton"
            :title="hasCriteria ? 'Sin resultados' : 'Aún no hay activos'"
            :description="
                hasCriteria
                    ? 'Ningún activo coincide con la búsqueda o los filtros.'
                    : 'Registra el primero para empezar el inventario.'
            "
            :icon="hasCriteria ? SearchX : undefined"
        >
            <template #action>
                <Button
                    v-if="hasCriteria"
                    variant="outline"
                    class="h-11 lg:h-9"
                    @click="clearFilters"
                >
                    Limpiar filtros
                </Button>
                <Button
                    v-else-if="can('crear-activos')"
                    as-child
                    class="h-11 px-5 lg:h-9"
                >
                    <Link href="/activos/crear">
                        <Plus class="size-4" />
                        Nuevo activo
                    </Link>
                </Button>
            </template>
        </EmptyState>

        <template v-else>
            <div
                class="-mb-1.5 flex min-h-6 items-center justify-between gap-3 text-[13px] text-muted-foreground"
            >
                <p class="tabular-nums" aria-live="polite">{{ rangeLabel }}</p>
                <button
                    v-if="!selecting"
                    type="button"
                    class="-my-2.5 h-11 px-1 font-medium text-primary lg:hidden"
                    @click="startSelection"
                >
                    Seleccionar
                </button>
            </div>

            <!-- Cargando -->
            <div
                v-if="showSkeleton"
                aria-busy="true"
                aria-label="Cargando activos"
                class="overflow-hidden rounded-xl border border-border bg-card shadow-[var(--shadow-soft)]"
            >
                <div
                    v-for="n in 8"
                    :key="n"
                    class="flex h-16 items-center gap-3 border-b border-border px-3 last:border-b-0 lg:h-[52px]"
                >
                    <span class="skeleton size-12 shrink-0 lg:size-9" />
                    <span class="flex flex-1 flex-col gap-1.5">
                        <span class="skeleton h-3.5 w-2/5" />
                        <span class="skeleton h-3 w-1/4" />
                    </span>
                    <span class="skeleton hidden h-5 w-24 lg:block" />
                </div>
            </div>

            <!-- Escritorio · lista densa -->
            <div
                v-else-if="isDesktop && view === 'list'"
                role="table"
                aria-label="Activos"
                class="asset-list overflow-hidden rounded-xl border border-border bg-card shadow-[var(--shadow-soft)]"
            >
                <div
                    role="row"
                    class="asset-cols h-9 border-b border-border px-3 text-xs font-medium text-muted-foreground"
                >
                    <span role="columnheader" class="flex items-center">
                        <Checkbox
                            :model-value="allOnPageSelected"
                            aria-label="Seleccionar toda la página"
                            @update:model-value="togglePage"
                        />
                    </span>
                    <span role="columnheader">Activo</span>
                    <span role="columnheader" class="c-code">Código</span>
                    <span role="columnheader" class="c-status">Estado</span>
                    <span role="columnheader" class="c-owner">Responsable</span>
                    <span role="columnheader" class="c-place">Ubicación</span>
                    <span role="columnheader" class="c-serial">Serie</span>
                    <span />
                </div>
                <template v-for="group in groups" :key="group.key">
                    <div
                        v-if="group.label"
                        class="flex h-8 items-center gap-2 border-b border-border bg-muted/60 px-3 text-xs font-medium text-foreground"
                    >
                        {{ group.label }}
                        <span class="text-muted-foreground tabular-nums">{{
                            group.items.length
                        }}</span>
                    </div>
                    <TransitionGroup
                        name="asset-list"
                        tag="div"
                        role="rowgroup"
                        class="divide-y divide-border border-b border-border last:border-b-0"
                    >
                        <div v-for="asset in group.items" :key="asset.id">
                            <AssetTableRow
                                :asset="asset"
                                :actions="rowActions"
                                :active="activeAsset?.id === asset.id"
                                :selected="isSelected(asset.id)"
                                :selecting="selecting"
                                @open="openPanel"
                                @visit="visit"
                                @toggle-select="toggleSelect"
                            />
                        </div>
                    </TransitionGroup>
                </template>
            </div>

            <!-- Tarjetas con foto (vista por omisión, también en celular) -->
            <div
                v-else-if="view === 'grid'"
                class="flex flex-col gap-4"
                aria-label="Activos"
            >
                <section
                    v-for="group in groups"
                    :key="group.key"
                    class="flex flex-col gap-2"
                >
                    <h2
                        v-if="group.label"
                        class="flex items-center gap-2 text-xs font-medium text-foreground"
                    >
                        {{ group.label }}
                        <span class="text-muted-foreground tabular-nums">{{
                            group.items.length
                        }}</span>
                    </h2>
                    <TransitionGroup
                        name="asset-list"
                        tag="div"
                        class="grid grid-cols-2 gap-3 sm:grid-cols-[repeat(auto-fill,minmax(232px,1fr))] sm:gap-4"
                    >
                        <div v-for="asset in group.items" :key="asset.id">
                            <AssetCard
                                :asset="asset"
                                :actions="rowActions"
                                :active="activeAsset?.id === asset.id"
                                :selected="isSelected(asset.id)"
                                :selectable="selecting"
                                @open="
                                    isDesktop
                                        ? openPanel($event)
                                        : visit($event)
                                "
                                @visit="visit"
                                @toggle-select="toggleSelect"
                            />
                        </div>
                    </TransitionGroup>
                </section>
            </div>

            <!-- Celular · lista enriquecida -->
            <div
                v-else
                class="overflow-hidden rounded-xl border border-border bg-card shadow-[var(--shadow-soft)]"
            >
                <template v-for="group in groups" :key="group.key">
                    <h2
                        v-if="group.label"
                        class="flex h-8 items-center gap-2 border-b border-border bg-muted/60 px-3 text-xs font-medium text-foreground"
                    >
                        {{ group.label }}
                        <span class="text-muted-foreground tabular-nums">{{
                            group.items.length
                        }}</span>
                    </h2>
                    <TransitionGroup
                        name="asset-list"
                        tag="ul"
                        class="divide-y divide-border border-b border-border last:border-b-0"
                    >
                        <li v-for="asset in group.items" :key="asset.id">
                            <AssetRow
                                :asset="asset"
                                :selecting="selecting"
                                :selected="isSelected(asset.id)"
                                @open="visit"
                                @toggle-select="toggleSelect"
                                @long-press="selectFromLongPress"
                            />
                        </li>
                    </TransitionGroup>
                </template>
            </div>

            <Pager :links="assets.links" />
        </template>
    </div>

    <LabelSizeDialog
        v-model:open="sizeDialogOpen"
        :config="labelSizes"
        :count="labelTarget ? 1 : selectedCount"
        :preview-asset="previewAsset"
        :show-columns="!labelTarget"
        @confirm="generateLabels"
    />

    <!-- Panel de detalle: se queda en el listado -->
    <Teleport to="body">
        <Transition name="asset-panel">
            <AssetPreviewPanel
                v-if="activeAsset"
                :asset="activeAsset"
                :position="activePosition"
                :total="orderedAssets.length"
                :can-edit="can('editar-activos')"
                :style="{ top: `${panelTop}px` }"
                @close="closePanel"
                @prev="stepPanel(-1)"
                @next="stepPanel(1)"
                @visit="visit"
                @edit="edit"
                @label="openLabelFor"
            />
        </Transition>
    </Teleport>

    <!-- Barra de acciones masivas -->
    <Teleport to="body">
        <Transition name="asset-bulk">
            <div
                v-if="selecting"
                class="pointer-events-none fixed inset-x-0 bottom-[calc(4.5rem+env(safe-area-inset-bottom))] z-40 flex justify-center px-3 md:bottom-6"
                :class="activeAsset && 'xl:pr-[420px]'"
            >
                <div
                    role="toolbar"
                    aria-label="Acciones para la selección"
                    class="pointer-events-auto flex w-full max-w-xl flex-col gap-2 rounded-xl border border-border bg-card p-2 shadow-[var(--shadow-overlay)] sm:w-auto sm:max-w-none sm:flex-row sm:items-center sm:gap-3"
                >
                    <div class="flex min-w-0 items-center gap-1">
                        <Button
                            variant="ghost"
                            class="size-10 shrink-0 lg:size-8"
                            aria-label="Cancelar selección"
                            @click="cancelSelection"
                        >
                            <X class="size-4" stroke-width="1.75" />
                        </Button>
                        <p
                            class="mr-auto truncate px-1 text-sm font-medium tabular-nums"
                            aria-live="polite"
                        >
                            {{ selectedCount }}
                            {{
                                selectedCount === 1
                                    ? 'seleccionado'
                                    : 'seleccionados'
                            }}
                        </p>
                        <Button
                            variant="ghost"
                            class="h-10 px-2.5 text-[13px] lg:h-8"
                            @click="togglePage"
                        >
                            {{ allOnPageSelected ? 'Quitar página' : 'Página' }}
                        </Button>
                        <Button
                            v-if="
                                selectionMode !== 'all_filtered' &&
                                assets.total > assets.data.length
                            "
                            variant="ghost"
                            class="h-10 px-2.5 text-[13px] tabular-nums lg:h-8"
                            @click="selectAllFiltered"
                        >
                            Los {{ assets.total }}
                        </Button>
                    </div>
                    <div class="flex items-center gap-2">
                        <Button
                            variant="outline"
                            class="h-11 flex-1 sm:flex-none lg:h-8"
                            :disabled="selectedCount === 0"
                            @click="downloadQrZip"
                        >
                            <FileArchive class="size-4" stroke-width="1.75" />
                            QR (.zip)
                        </Button>
                        <Button
                            class="h-11 flex-1 sm:flex-none lg:h-8"
                            :disabled="selectedCount === 0"
                            @click="openBulkLabels"
                        >
                            <Printer class="size-4" stroke-width="1.75" />
                            Etiquetas
                        </Button>
                    </div>
                </div>
            </div>
        </Transition>
    </Teleport>

    <!-- Filtros avanzados y orden: hoja inferior en el celular -->
    <Sheet v-model:open="filtersOpen">
        <SheetContent
            :side="isDesktop ? 'right' : 'bottom'"
            class="flex max-h-[88svh] flex-col gap-0 overflow-hidden bg-card shadow-[var(--shadow-overlay)] lg:max-h-none lg:w-[380px] lg:max-w-[380px]"
            :class="!isDesktop && 'rounded-t-2xl'"
        >
            <div
                aria-hidden="true"
                class="mx-auto mt-2 h-1 w-9 shrink-0 rounded-full bg-border lg:hidden"
            />
            <SheetHeader class="border-b border-border px-4 py-3">
                <SheetTitle class="text-base font-semibold">Filtros</SheetTitle>
                <SheetDescription class="sr-only"
                    >Los cambios se aplican al momento.</SheetDescription
                >
            </SheetHeader>
            <div
                class="flex flex-1 flex-col gap-4 overflow-y-auto overscroll-contain px-4 py-4"
            >
                <div class="grid grid-cols-2 gap-3">
                    <div class="grid gap-1.5">
                        <span class="sheet-label">Orden</span>
                        <Select
                            v-model="sort"
                            @update:model-value="applyFilters"
                        >
                            <SelectTrigger class="h-11! w-full"
                                ><SelectValue
                            /></SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="option in sortOptions"
                                    :key="option.value"
                                    :value="option.value"
                                    >{{ option.label }}</SelectItem
                                >
                            </SelectContent>
                        </Select>
                    </div>
                    <div class="grid gap-1.5">
                        <span class="sheet-label">Agrupar</span>
                        <Select v-model="groupBy">
                            <SelectTrigger class="h-11! w-full"
                                ><SelectValue
                            /></SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="option in groupOptions"
                                    :key="option.value"
                                    :value="option.value"
                                    >{{ option.label }}</SelectItem
                                >
                            </SelectContent>
                        </Select>
                    </div>
                </div>
                <div class="grid gap-1.5">
                    <span class="sheet-label">Estado</span>
                    <Combobox
                        v-model="filterState.status"
                        :options="statusOptions"
                        placeholder="Estado"
                        search-placeholder="Buscar estado…"
                        class="h-11"
                        @update:model-value="applyFilters"
                    />
                </div>
                <div class="grid gap-1.5">
                    <span class="sheet-label">Tipo</span>
                    <Combobox
                        v-model="filterState.asset_type_id"
                        :options="assetTypeOptions"
                        placeholder="Tipo"
                        search-placeholder="Buscar tipo…"
                        class="h-11"
                        @update:model-value="applyFilters"
                    />
                </div>
                <div class="grid gap-1.5">
                    <span class="sheet-label">Responsable</span>
                    <Combobox
                        v-model="filterState.responsible_id"
                        :options="responsibleOptions"
                        placeholder="Responsable"
                        search-placeholder="Buscar responsable…"
                        class="h-11"
                        @update:model-value="applyFilters"
                    />
                </div>
                <div class="grid gap-1.5">
                    <span class="sheet-label">Empresa</span>
                    <Combobox
                        v-model="filterState.company_id"
                        :options="companyOptions"
                        placeholder="Empresa"
                        search-placeholder="Buscar empresa…"
                        class="h-11"
                        @update:model-value="onCompanyFilterChange"
                    />
                </div>
                <div class="grid gap-1.5">
                    <span class="sheet-label">Sucursal</span>
                    <Combobox
                        v-model="filterState.branch_id"
                        :options="branchComboOptions"
                        placeholder="Sucursal"
                        search-placeholder="Buscar sucursal…"
                        class="h-11"
                        @update:model-value="onBranchFilterChange"
                    />
                </div>
                <div class="grid gap-1.5">
                    <span class="sheet-label">Área</span>
                    <Combobox
                        v-model="filterState.department_id"
                        :options="departmentOptions"
                        placeholder="Área"
                        search-placeholder="Buscar área…"
                        class="h-11"
                        @update:model-value="applyFilters"
                    />
                </div>
                <div class="grid gap-1.5">
                    <span class="sheet-label">Marca</span>
                    <Combobox
                        v-model="filterState.brand_id"
                        :options="brandOptions"
                        placeholder="Marca"
                        search-placeholder="Buscar marca…"
                        class="h-11"
                        @update:model-value="applyFilters"
                    />
                </div>
                <div class="grid gap-1.5">
                    <span class="sheet-label">Inventario</span>
                    <Select
                        v-model="filterState.in_inventory"
                        @update:model-value="applyFilters"
                    >
                        <SelectTrigger class="h-11! w-full"
                            ><SelectValue
                        /></SelectTrigger>
                        <SelectContent>
                            <SelectItem
                                v-for="option in inventoryOptions"
                                :key="option.value"
                                :value="option.value"
                                >{{ option.label }}</SelectItem
                            >
                        </SelectContent>
                    </Select>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <label class="grid gap-1.5">
                        <span class="sheet-label">Adquirido desde</span>
                        <Input
                            v-model="dates.from"
                            type="date"
                            class="h-11"
                            :max="dates.to || undefined"
                            @change="applyFilters"
                        />
                    </label>
                    <label class="grid gap-1.5">
                        <span class="sheet-label">Hasta</span>
                        <Input
                            v-model="dates.to"
                            type="date"
                            class="h-11"
                            :min="dates.from || undefined"
                            @change="applyFilters"
                        />
                    </label>
                </div>
            </div>
            <div class="pb-safe shrink-0 border-t border-border">
                <div class="flex gap-2 px-4 py-3">
                    <Button
                        variant="ghost"
                        class="h-11"
                        :disabled="!hasCriteria"
                        @click="clearFilters"
                    >
                        Limpiar
                    </Button>
                    <Button class="h-11 flex-1" @click="filtersOpen = false">
                        Ver {{ assets.total }}
                        {{ assets.total === 1 ? 'activo' : 'activos' }}
                    </Button>
                </div>
            </div>
        </SheetContent>
    </Sheet>
</template>

<!-- Sin `scoped`: el panel y la barra se teletransportan a <body>. -->
<style>
.sheet-label {
    font-size: 0.8125rem;
    color: var(--muted-foreground);
}

/* Panel de detalle: entra desde la derecha. */
.asset-panel-enter-active,
.asset-panel-leave-active {
    transition:
        transform var(--dur-panel) var(--ease-spring),
        opacity var(--dur-panel) var(--ease-out);
}
.asset-panel-enter-from,
.asset-panel-leave-to {
    transform: translateX(1.5rem);
    opacity: 0;
}

/* Barra de acciones masivas: sube desde abajo. */
.asset-bulk-enter-active,
.asset-bulk-leave-active {
    transition:
        transform var(--dur-panel) var(--ease-spring),
        opacity var(--dur-control) var(--ease-out);
}
.asset-bulk-enter-from,
.asset-bulk-leave-to {
    transform: translateY(0.75rem);
    opacity: 0;
}

/* Filas que llegan al filtrar: sólo aparecen; las que salen se van ya. */
.asset-list-enter-active {
    transition: opacity var(--dur-control) var(--ease-out);
}
.asset-list-enter-from {
    opacity: 0;
}
</style>
