<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    Boxes,
    Camera,
    Download,
    FileArchive,
    MoreHorizontal,
    Plus,
    QrCode,
    Search,
    SlidersHorizontal,
    X,
} from '@lucide/vue';
import { useDebounceFn, useMediaQuery } from '@vueuse/core';
import { computed, ref } from 'vue';
import AssetCard from '@/components/assets/AssetCard.vue';
import Combobox from '@/components/Combobox.vue';
import LabelSizeDialog from '@/components/labels/LabelSizeDialog.vue';
import Pager from '@/components/Pager.vue';
import StatusBadge from '@/components/StatusBadge.vue';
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
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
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

const search = ref(props.filters.q ?? '');
const filterState = ref({
    company_id: props.filters.company_id ?? 'all',
    branch_id: props.filters.branch_id ?? 'all',
    department_id: props.filters.department_id ?? 'all',
    asset_type_id: props.filters.asset_type_id ?? 'all',
    brand_id: props.filters.brand_id ?? 'all',
    responsible_id: props.filters.responsible_id ?? 'all',
    status: props.filters.status ?? 'all',
    in_inventory: props.filters.in_inventory ?? 'all',
});

const branchOptions = computed(() =>
    filterState.value.company_id === 'all'
        ? props.filterOptions.branches
        : props.filterOptions.branches.filter(
              (b) => String(b.company_id) === filterState.value.company_id,
          ),
);

const companyComboOptions = computed(() => [
    { value: 'all', label: 'Todas las empresas' },
    ...props.filterOptions.companies.map((c) => ({
        value: String(c.id),
        label: c.name,
    })),
]);
const branchComboOptions = computed(() => [
    { value: 'all', label: 'Todas las sucursales' },
    ...branchOptions.value.map((b) => ({ value: String(b.id), label: b.name })),
]);
const departmentComboOptions = computed(() => [
    { value: 'all', label: 'Todas las áreas' },
    ...props.filterOptions.departments.map((d) => ({
        value: String(d.id),
        label: d.name,
    })),
]);
const assetTypeComboOptions = computed(() => [
    { value: 'all', label: 'Todos los tipos' },
    ...props.filterOptions.assetTypes.map((t) => ({
        value: String(t.id),
        label: t.name,
    })),
]);
const brandComboOptions = computed(() => [
    { value: 'all', label: 'Todas las marcas' },
    ...props.filterOptions.brands.map((b) => ({
        value: String(b.id),
        label: b.name,
    })),
]);
const responsibleComboOptions = computed(() => [
    { value: 'all', label: 'Todos los responsables' },
    ...props.filterOptions.responsiblePeople.map((r) => ({
        value: String(r.id),
        label: r.full_name,
    })),
]);
const statusComboOptions = computed(() => [
    { value: 'all', label: 'Todos los estatus' },
    ...props.filterOptions.statuses.map((s) => ({
        value: s.value,
        label: s.label,
    })),
]);

function onCompanyFilterChange() {
    // Encadenamiento hacia adelante: si la sucursal/área/responsable
    // seleccionados no pertenecen a la nueva empresa, se limpian.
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
    // Encadenamiento inverso: elegir una sucursal directamente autoselecciona
    // su empresa, ya que están ligadas.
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

function applyFilters() {
    const params: Record<string, string | undefined> = {
        q: search.value || undefined,
    };

    for (const [key, value] of Object.entries(filterState.value)) {
        params[key] = value !== 'all' ? value : undefined;
    }

    router.get('/activos', params, { preserveState: true, replace: true });
}

// La búsqueda se aplica sola mientras se escribe (con una pausa corta).
const applySearch = useDebounceFn(() => applyFilters(), 300);

function clearSearch() {
    search.value = '';
    applyFilters();
}

function clearFilters() {
    search.value = '';

    for (const key of Object.keys(
        filterState.value,
    ) as (keyof typeof filterState.value)[]) {
        filterState.value[key] = 'all';
    }

    applyFilters();
}

const activeFiltersCount = computed(
    () => Object.values(filterState.value).filter((v) => v !== 'all').length,
);

const exportUrl = computed(() => {
    const params = new URLSearchParams();

    if (search.value) {
        params.set('q', search.value);
    }

    for (const [key, value] of Object.entries(filterState.value)) {
        if (value !== 'all') {
            params.set(key, value);
        }
    }

    return `/activos-exportar?${params.toString()}`;
});

const filtersOpen = ref(false);
const isDesktop = useMediaQuery('(min-width: 768px)');

// Filtros activos como chips quitables debajo de la búsqueda.
const filterLabels: Record<
    keyof typeof filterState.value,
    () => { value: string; label: string }[]
> = {
    company_id: () =>
        companyComboOptions.value.map((o) => ({
            value: String(o.value),
            label: o.label,
        })),
    branch_id: () =>
        branchComboOptions.value.map((o) => ({
            value: String(o.value),
            label: o.label,
        })),
    department_id: () =>
        departmentComboOptions.value.map((o) => ({
            value: String(o.value),
            label: o.label,
        })),
    asset_type_id: () =>
        assetTypeComboOptions.value.map((o) => ({
            value: String(o.value),
            label: o.label,
        })),
    brand_id: () =>
        brandComboOptions.value.map((o) => ({
            value: String(o.value),
            label: o.label,
        })),
    responsible_id: () =>
        responsibleComboOptions.value.map((o) => ({
            value: String(o.value),
            label: o.label,
        })),
    status: () =>
        statusComboOptions.value.map((o) => ({
            value: String(o.value),
            label: o.label,
        })),
    in_inventory: () => [
        { value: '1', label: 'En inventario' },
        { value: '0', label: 'Dados de baja' },
    ],
};

const activeChips = computed(() =>
    (Object.keys(filterState.value) as (keyof typeof filterState.value)[])
        .filter((key) => filterState.value[key] !== 'all')
        .map((key) => ({
            key,
            label:
                filterLabels[key]().find(
                    (o) => o.value === filterState.value[key],
                )?.label ?? filterState.value[key],
        })),
);

function removeFilter(key: keyof typeof filterState.value) {
    filterState.value[key] = 'all';
    applyFilters();
}

function initials(name: string): string {
    return name
        .split(/\s+/)
        .filter(Boolean)
        .slice(0, 2)
        .map((word) => word[0]?.toUpperCase())
        .join('');
}

// Selección para generar etiquetas QR en lote, directamente desde el listado.
// 'ids': un conjunto explícito de activos marcados uno por uno (o "toda la
// página"). 'all_filtered': el usuario pidió "los N resultados filtrados" —
// no se guarda una lista de IDs, solo se recuerda el modo; al generar el
// PDF/ZIP se vuelven a mandar los filtros actuales y el backend vuelve a
// correr la misma consulta, así que funciona sin importar cuántos sean.
const qrMode = ref(false);
const selectionMode = ref<'ids' | 'all_filtered'>('ids');
const selected = ref<Set<number>>(new Set());

function toggleQrMode() {
    qrMode.value = !qrMode.value;
    selectionMode.value = 'ids';
    selected.value = new Set();
}

function currentFilterParams(): Record<string, string | undefined> {
    const params: Record<string, string | undefined> = {
        q: search.value || undefined,
    };

    for (const [key, value] of Object.entries(filterState.value)) {
        params[key] = value !== 'all' ? value : undefined;
    }

    return params;
}

/**
 * Si estamos en modo "todos los filtrados" y el usuario toca un checkbox
 * puntual, hay que materializar esa selección abstracta en IDs concretos
 * antes de poder quitar uno solo.
 */
async function materializeAllFilteredSelection() {
    const result = await getJson<{ ids: number[]; total: number }>(
        '/activos/ids-filtrados',
        currentFilterParams(),
    );
    selectionMode.value = 'ids';
    selected.value = new Set(result.ids);
}

function isSelected(id: number): boolean {
    return selectionMode.value === 'all_filtered' || selected.value.has(id);
}

async function toggleSelect(id: number) {
    if (selectionMode.value === 'all_filtered') {
        await materializeAllFilteredSelection();
    }

    if (selected.value.has(id)) {
        selected.value.delete(id);
    } else {
        selected.value.add(id);
    }

    selected.value = new Set(selected.value);
}

const allOnPageSelected = computed(
    () =>
        props.assets.data.length > 0 &&
        (selectionMode.value === 'all_filtered' ||
            props.assets.data.every((a) => selected.value.has(a.id))),
);

function selectAllOnPage() {
    selectionMode.value = 'ids';
    props.assets.data.forEach((asset) => selected.value.add(asset.id));
    selected.value = new Set(selected.value);
}

function clearSelection() {
    selectionMode.value = 'ids';
    selected.value = new Set();
}

function selectAllFiltered() {
    selectionMode.value = 'all_filtered';
    selected.value = new Set();
}

const selectedCount = computed(() =>
    selectionMode.value === 'all_filtered'
        ? props.assets.total
        : selected.value.size,
);

function submitSelectionForm(
    action: string,
    extraFields: Record<string, string> = {},
) {
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = action;
    form.target = '_blank';

    const csrf = document.createElement('input');
    csrf.type = 'hidden';
    csrf.name = '_token';
    csrf.value =
        document
            .querySelector('meta[name="csrf-token"]')
            ?.getAttribute('content') ?? '';
    form.appendChild(csrf);

    const fields: Record<string, string | undefined> = {
        ...extraFields,
        selection_mode: selectionMode.value,
        ...(selectionMode.value === 'all_filtered'
            ? currentFilterParams()
            : {}),
    };

    for (const [name, value] of Object.entries(fields)) {
        if (value === undefined) {
            continue;
        }

        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = name;
        input.value = value;
        form.appendChild(input);
    }

    if (selectionMode.value === 'ids') {
        selected.value.forEach((id) => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'asset_ids[]';
            input.value = String(id);
            form.appendChild(input);
        });
    }

    document.body.appendChild(form);
    form.submit();
    document.body.removeChild(form);
}

const sizeDialogOpen = ref(false);

const firstSelectedAsset = computed(() => {
    if (selectionMode.value === 'all_filtered') {
        return props.assets.data[0] ?? null;
    }

    return (
        props.assets.data.find((asset) => selected.value.has(asset.id)) ?? null
    );
});

const previewAsset = computed(() =>
    firstSelectedAsset.value
        ? {
              type_name: (
                  firstSelectedAsset.value.assetType?.name ?? ''
              ).toUpperCase(),
              name: firstSelectedAsset.value.name,
              internal_code: firstSelectedAsset.value.internal_code,
              serial_number: firstSelectedAsset.value.serial_number,
              company_name: firstSelectedAsset.value.company?.name ?? '',
              qr_image_url: `/activos/${firstSelectedAsset.value.public_id}/qr`,
          }
        : null,
);

function generateLabels(payload: {
    size: LabelSizeKey;
    columns: LabelColumns;
    widthMm: number;
    heightMm: number;
}) {
    submitSelectionForm('/etiquetas/pdf', {
        columns: String(payload.columns),
        size: payload.size,
        width_mm: String(payload.widthMm),
        height_mm: String(payload.heightMm),
    });
}

function downloadQrZip() {
    submitSelectionForm('/activos-qr-zip');
}
</script>

<template>
    <Head title="Activos" />

    <div class="flex flex-col gap-5">
        <header class="flex items-center justify-between gap-3">
            <h1
                class="flex items-baseline gap-2.5 text-2xl font-semibold tracking-[-0.03em] text-foreground sm:text-3xl"
            >
                Activos
                <span
                    class="text-base font-medium tracking-normal text-muted-foreground tabular-nums"
                    >{{ assets.total }}</span
                >
            </h1>
            <div class="flex items-center gap-2">
                <DropdownMenu>
                    <DropdownMenuTrigger as-child>
                        <Button
                            variant="ghost"
                            class="size-11 rounded-xl"
                            aria-label="Más acciones"
                        >
                            <MoreHorizontal class="size-5" />
                        </Button>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent
                        align="end"
                        class="w-56 rounded-2xl p-1.5"
                    >
                        <DropdownMenuItem
                            class="min-h-11 gap-3 rounded-xl px-3"
                            @click="toggleQrMode"
                        >
                            <QrCode />
                            {{ qrMode ? 'Cancelar selección' : 'Etiquetas QR' }}
                        </DropdownMenuItem>
                        <DropdownMenuItem
                            as-child
                            class="min-h-11 gap-3 rounded-xl px-3"
                        >
                            <a :href="exportUrl">
                                <Download />
                                Exportar a Excel
                            </a>
                        </DropdownMenuItem>
                    </DropdownMenuContent>
                </DropdownMenu>
                <Button as-child class="h-11 rounded-xl px-4 sm:px-5">
                    <Link href="/activos/crear">
                        <Plus class="size-[18px]" />
                        Nuevo activo
                    </Link>
                </Button>
            </div>
        </header>

        <!-- Búsqueda siempre visible + un solo botón de filtros -->
        <div class="flex flex-col gap-3">
            <div class="flex gap-2">
                <label class="relative min-w-0 flex-1 md:max-w-md">
                    <span class="sr-only">Buscar activos</span>
                    <Search
                        class="pointer-events-none absolute top-1/2 left-3.5 size-[18px] -translate-y-1/2 text-muted-foreground"
                    />
                    <Input
                        v-model="search"
                        type="search"
                        placeholder="Nombre, clave, serie o modelo"
                        class="h-11 rounded-xl bg-card pr-10 pl-10 text-[15px]"
                        @update:model-value="applySearch"
                    />
                    <button
                        v-if="search"
                        type="button"
                        class="absolute top-1/2 right-1.5 flex size-8 -translate-y-1/2 items-center justify-center rounded-lg text-muted-foreground hover:bg-muted hover:text-foreground"
                        aria-label="Borrar búsqueda"
                        @click="clearSearch"
                    >
                        <X class="size-4" />
                    </button>
                </label>
                <Button
                    variant="outline"
                    class="h-11 shrink-0 rounded-xl bg-card px-4"
                    :aria-label="
                        activeFiltersCount
                            ? `Filtrar (${activeFiltersCount} activos)`
                            : 'Filtrar'
                    "
                    @click="filtersOpen = true"
                >
                    <SlidersHorizontal class="size-4" />
                    <span class="hidden sm:inline">Filtrar</span>
                    <span
                        v-if="activeFiltersCount"
                        class="flex size-5 items-center justify-center rounded-full bg-primary text-xs text-primary-foreground tabular-nums"
                        >{{ activeFiltersCount }}</span
                    >
                </Button>
            </div>

            <ul v-if="activeChips.length" class="flex flex-wrap gap-2">
                <li v-for="chip in activeChips" :key="chip.key">
                    <button
                        type="button"
                        class="inline-flex h-9 items-center gap-1.5 rounded-full bg-primary/10 pr-2.5 pl-3.5 text-sm font-medium text-primary hover:bg-primary/15"
                        :aria-label="`Quitar filtro ${chip.label}`"
                        @click="removeFilter(chip.key)"
                    >
                        {{ chip.label }}
                        <X class="size-3.5" />
                    </button>
                </li>
                <li>
                    <button
                        type="button"
                        class="inline-flex h-9 items-center px-2 text-sm text-muted-foreground hover:text-foreground"
                        @click="clearFilters"
                    >
                        Limpiar
                    </button>
                </li>
            </ul>
        </div>

        <!-- Barra de selección para etiquetas QR -->
        <div
            v-if="qrMode"
            class="flex flex-col gap-3 rounded-2xl border border-primary/30 bg-primary/[0.04] p-3 sm:flex-row sm:items-center sm:justify-between"
        >
            <div class="flex flex-wrap items-center gap-x-1 gap-y-2 text-sm">
                <span class="px-2 font-medium text-foreground tabular-nums">
                    {{ selectedCount }} seleccionados
                </span>
                <Button
                    variant="ghost"
                    class="h-9 rounded-lg"
                    @click="
                        allOnPageSelected ? clearSelection() : selectAllOnPage()
                    "
                >
                    {{ allOnPageSelected ? 'Quitar página' : 'Toda la página' }}
                </Button>
                <Button
                    v-if="selectionMode !== 'all_filtered'"
                    variant="ghost"
                    class="h-9 rounded-lg"
                    @click="selectAllFiltered"
                >
                    Los {{ assets.total }}
                </Button>
                <Button
                    v-if="selectedCount"
                    variant="ghost"
                    class="h-9 rounded-lg text-muted-foreground"
                    @click="clearSelection"
                >
                    Limpiar
                </Button>
            </div>
            <div class="flex gap-2">
                <Button
                    variant="ghost"
                    class="h-11 rounded-xl"
                    :disabled="selectedCount === 0"
                    @click="downloadQrZip"
                >
                    <FileArchive class="size-4" />
                    QR (.zip)
                </Button>
                <Button
                    class="h-11 flex-1 rounded-xl sm:flex-none"
                    :disabled="selectedCount === 0"
                    @click="sizeDialogOpen = true"
                >
                    <QrCode class="size-4" />
                    Generar etiquetas
                </Button>
            </div>
        </div>

        <LabelSizeDialog
            v-model:open="sizeDialogOpen"
            :config="labelSizes"
            :count="selectedCount"
            :preview-asset="previewAsset"
            @confirm="generateLabels"
        />

        <!-- Vacío -->
        <div
            v-if="assets.data.length === 0"
            class="flex flex-col items-center gap-4 rounded-[20px] border border-dashed border-border px-6 py-16 text-center"
        >
            <span
                class="flex size-14 items-center justify-center rounded-2xl bg-muted text-muted-foreground"
            >
                <Boxes class="size-6" />
            </span>
            <template v-if="search || activeFiltersCount">
                <p class="text-muted-foreground">
                    Nada coincide con la búsqueda.
                </p>
                <Button
                    variant="ghost"
                    class="h-11 rounded-xl"
                    @click="clearFilters"
                >
                    Quitar filtros
                </Button>
            </template>
            <template v-else>
                <p class="text-muted-foreground">Aún no hay activos.</p>
                <Button as-child class="h-11 rounded-xl px-6">
                    <Link href="/activos/crear">
                        <Plus class="size-4" />
                        Nuevo activo
                    </Link>
                </Button>
            </template>
        </div>

        <template v-else>
            <!-- Celular: tarjetas -->
            <ul class="flex flex-col gap-2 md:hidden">
                <li
                    v-for="asset in assets.data"
                    :key="asset.id"
                    class="min-w-0"
                >
                    <AssetCard
                        :asset="asset"
                        :selectable="qrMode"
                        :selected="isSelected(asset.id)"
                        @toggle-select="toggleSelect"
                    />
                </li>
            </ul>

            <!-- Escritorio: tabla limpia -->
            <div
                class="hidden overflow-hidden rounded-[20px] border border-border bg-card md:block"
            >
                <Table>
                    <TableHeader>
                        <TableRow class="hover:bg-transparent">
                            <TableHead v-if="qrMode" class="w-12 pl-5">
                                <Checkbox
                                    :model-value="allOnPageSelected"
                                    aria-label="Seleccionar página"
                                    @update:model-value="
                                        allOnPageSelected
                                            ? clearSelection()
                                            : selectAllOnPage()
                                    "
                                />
                            </TableHead>
                            <TableHead
                                class="h-11 font-normal text-muted-foreground"
                                :class="!qrMode && 'pl-5'"
                                >Activo</TableHead
                            >
                            <TableHead
                                class="h-11 font-normal text-muted-foreground"
                                >Clave</TableHead
                            >
                            <TableHead
                                class="h-11 font-normal text-muted-foreground"
                                >Estado</TableHead
                            >
                            <TableHead
                                class="h-11 pr-5 font-normal text-muted-foreground"
                                >Responsable</TableHead
                            >
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow
                            v-for="asset in assets.data"
                            :key="asset.id"
                            class="cursor-pointer"
                            :class="
                                qrMode &&
                                isSelected(asset.id) &&
                                'bg-primary/[0.04]'
                            "
                            @click="
                                qrMode
                                    ? toggleSelect(asset.id)
                                    : router.visit(
                                          `/activos/${asset.public_id}`,
                                      )
                            "
                        >
                            <TableCell
                                v-if="qrMode"
                                class="pl-5"
                                @click.stop="toggleSelect(asset.id)"
                            >
                                <Checkbox
                                    :model-value="isSelected(asset.id)"
                                    :aria-label="`Seleccionar ${asset.name}`"
                                />
                            </TableCell>
                            <TableCell
                                class="py-2.5"
                                :class="!qrMode && 'pl-5'"
                            >
                                <div class="flex min-w-0 items-center gap-3">
                                    <div
                                        class="size-11 shrink-0 overflow-hidden rounded-xl bg-muted"
                                    >
                                        <img
                                            v-if="asset.photo_url"
                                            :src="asset.photo_url"
                                            alt=""
                                            loading="lazy"
                                            class="size-full object-cover"
                                        />
                                        <div
                                            v-else
                                            class="flex size-full items-center justify-center text-muted-foreground/50"
                                        >
                                            <Camera class="size-4" />
                                        </div>
                                    </div>
                                    <div class="min-w-0">
                                        <Link
                                            :href="`/activos/${asset.public_id}`"
                                            class="block max-w-[28rem] truncate font-medium text-foreground hover:underline"
                                            @click.stop
                                            >{{ asset.name }}</Link
                                        >
                                        <p
                                            class="max-w-[28rem] truncate text-sm text-muted-foreground"
                                        >
                                            {{
                                                [
                                                    asset.assetType?.name,
                                                    asset.branch?.name,
                                                ]
                                                    .filter(Boolean)
                                                    .join(' · ')
                                            }}
                                        </p>
                                    </div>
                                </div>
                            </TableCell>
                            <TableCell
                                class="font-mono text-[13px] text-muted-foreground"
                                >{{ asset.internal_code }}</TableCell
                            >
                            <TableCell>
                                <StatusBadge
                                    v-if="asset.status"
                                    :label="asset.status.label"
                                    :color="asset.status.color"
                                    class="rounded-full"
                                />
                            </TableCell>
                            <TableCell class="pr-5">
                                <div
                                    v-if="asset.currentResponsible"
                                    class="flex min-w-0 items-center gap-2.5"
                                >
                                    <span
                                        class="flex size-8 shrink-0 items-center justify-center rounded-full bg-primary/10 text-xs font-semibold text-primary"
                                        aria-hidden="true"
                                        >{{
                                            initials(
                                                asset.currentResponsible
                                                    .full_name,
                                            )
                                        }}</span
                                    >
                                    <span class="max-w-[14rem] truncate">{{
                                        asset.currentResponsible.full_name
                                    }}</span>
                                </div>
                                <span v-else class="text-muted-foreground"
                                    >Sin asignar</span
                                >
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </div>

            <Pager :links="assets.links" />
        </template>
    </div>

    <!-- Filtros: hoja inferior en el celular, panel lateral en escritorio -->
    <Sheet v-model:open="filtersOpen">
        <SheetContent
            :side="isDesktop ? 'right' : 'bottom'"
            class="flex max-h-[88svh] flex-col gap-0 overflow-hidden md:max-h-none md:w-[380px] md:max-w-[380px]"
            :class="!isDesktop && 'rounded-t-[1.75rem]'"
        >
            <SheetHeader class="border-b border-border px-5 py-4">
                <SheetTitle class="text-lg tracking-[-0.02em]"
                    >Filtrar</SheetTitle
                >
                <SheetDescription class="sr-only"
                    >Los cambios se aplican al momento.</SheetDescription
                >
            </SheetHeader>
            <div class="flex flex-1 flex-col gap-4 overflow-y-auto px-5 py-5">
                <div class="grid gap-1.5">
                    <span class="text-sm text-muted-foreground">Estado</span>
                    <Combobox
                        v-model="filterState.status"
                        :options="statusComboOptions"
                        placeholder="Estado"
                        search-placeholder="Buscar estado…"
                        class="h-11 rounded-xl"
                        @update:model-value="applyFilters"
                    />
                </div>
                <div class="grid gap-1.5">
                    <span class="text-sm text-muted-foreground">Tipo</span>
                    <Combobox
                        v-model="filterState.asset_type_id"
                        :options="assetTypeComboOptions"
                        placeholder="Tipo"
                        search-placeholder="Buscar tipo…"
                        class="h-11 rounded-xl"
                        @update:model-value="applyFilters"
                    />
                </div>
                <div class="grid gap-1.5">
                    <span class="text-sm text-muted-foreground"
                        >Responsable</span
                    >
                    <Combobox
                        v-model="filterState.responsible_id"
                        :options="responsibleComboOptions"
                        placeholder="Responsable"
                        search-placeholder="Buscar responsable…"
                        class="h-11 rounded-xl"
                        @update:model-value="applyFilters"
                    />
                </div>
                <div class="grid gap-1.5">
                    <span class="text-sm text-muted-foreground">Empresa</span>
                    <Combobox
                        v-model="filterState.company_id"
                        :options="companyComboOptions"
                        placeholder="Empresa"
                        search-placeholder="Buscar empresa…"
                        class="h-11 rounded-xl"
                        @update:model-value="onCompanyFilterChange"
                    />
                </div>
                <div class="grid gap-1.5">
                    <span class="text-sm text-muted-foreground">Sucursal</span>
                    <Combobox
                        v-model="filterState.branch_id"
                        :options="branchComboOptions"
                        placeholder="Sucursal"
                        search-placeholder="Buscar sucursal…"
                        class="h-11 rounded-xl"
                        @update:model-value="onBranchFilterChange"
                    />
                </div>
                <div class="grid gap-1.5">
                    <span class="text-sm text-muted-foreground">Área</span>
                    <Combobox
                        v-model="filterState.department_id"
                        :options="departmentComboOptions"
                        placeholder="Área"
                        search-placeholder="Buscar área…"
                        class="h-11 rounded-xl"
                        @update:model-value="applyFilters"
                    />
                </div>
                <div class="grid gap-1.5">
                    <span class="text-sm text-muted-foreground">Marca</span>
                    <Combobox
                        v-model="filterState.brand_id"
                        :options="brandComboOptions"
                        placeholder="Marca"
                        search-placeholder="Buscar marca…"
                        class="h-11 rounded-xl"
                        @update:model-value="applyFilters"
                    />
                </div>
                <div class="grid gap-1.5">
                    <span class="text-sm text-muted-foreground"
                        >Inventario</span
                    >
                    <Select
                        v-model="filterState.in_inventory"
                        @update:model-value="applyFilters"
                    >
                        <SelectTrigger class="h-11! w-full rounded-xl"
                            ><SelectValue placeholder="Inventario"
                        /></SelectTrigger>
                        <SelectContent>
                            <SelectItem value="all">Todos</SelectItem>
                            <SelectItem value="1">En inventario</SelectItem>
                            <SelectItem value="0">Dados de baja</SelectItem>
                        </SelectContent>
                    </Select>
                </div>
            </div>
            <div
                class="flex gap-2 border-t border-border px-5 pt-3 pb-[calc(0.75rem+env(safe-area-inset-bottom))]"
            >
                <Button
                    variant="ghost"
                    class="h-11 rounded-xl"
                    :disabled="!activeFiltersCount"
                    @click="clearFilters"
                >
                    Limpiar
                </Button>
                <Button
                    class="h-11 flex-1 rounded-xl"
                    @click="filtersOpen = false"
                >
                    Ver {{ assets.total }}
                    {{ assets.total === 1 ? 'activo' : 'activos' }}
                </Button>
            </div>
        </SheetContent>
    </Sheet>
</template>
