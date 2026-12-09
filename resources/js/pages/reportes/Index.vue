<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import {
    ArrowLeftRight,
    Boxes,
    ChartPie,
    ChevronDown,
    ClipboardCheck,
    Cpu,
    FileBarChart,
    FileText,
    List,
    ListFilter,
    MapPin,
    PackageCheck,
    PackageX,
    Shapes,
    Sheet,
    SlidersHorizontal,
    UserRound,
    X,
} from '@lucide/vue';
import type { LucideIcon } from '@lucide/vue';
import { computed, onMounted, ref, watch } from 'vue';
import DonutChart from '@/components/charts/DonutChart.vue';
import HorizontalBarList from '@/components/charts/HorizontalBarList.vue';
import Combobox from '@/components/Combobox.vue';
import DatePicker from '@/components/DatePicker.vue';
import HelpTip from '@/components/HelpTip.vue';
import IconTile from '@/components/IconTile.vue';
import PageHeader from '@/components/PageHeader.vue';
import StatCard from '@/components/StatCard.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Spinner } from '@/components/ui/spinner';
import { getJson } from '@/lib/http';
import { toneBg, toneInk } from '@/lib/tones';
import type { Tone } from '@/lib/tones';

type InventoryFilterOptions = {
    branches: { id: number; name: string; company_id: number }[];
    departments: { id: number; name: string; company_id: number | null }[];
    assetTypes: { id: number; name: string }[];
    brands: { id: number; name: string }[];
    responsiblePeople: { id: number; full_name: string }[];
    statuses: { value: string; label: string }[];
};

type InventoryRow = {
    id: number;
    public_id: string;
    internal_code: string;
    name: string;
    company: string | null;
    branch: string | null;
    department: string | null;
    brand: string | null;
    asset_type: string | null;
    responsible: string | null;
    status: { label: string; color: string };
    in_inventory: boolean;
};

type InventoryData = {
    total: number;
    inInventory: number;
    rows: InventoryRow[];
    byStatus: { label: string; color: string; total: number }[];
    byBranch: { name: string; total: number }[];
    byType: { name: string; total: number }[];
    byCompany: { name: string; total: number }[];
};

type SummaryData = {
    bajas: {
        total: number;
        byReason: { label: string; total: number }[];
        byCompany: { name: string; total: number }[];
    };
    prestamos: {
        active: number;
        returned: number;
        overdue: number;
        dueSoon: number;
    };
    piezas: {
        total: number;
        functional: number;
        damaged: number;
        review: number;
        decommissioned: number;
    };
    auditorias: {
        total: number;
        expected: number;
        found: number;
        missing: number;
        differences: number;
        compliancePercent: number;
    };
};

const props = defineProps<{
    companies: { id: number; name: string }[];
    reports: { key: string; title: string }[];
    inventoryFilterOptions: InventoryFilterOptions;
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'Reportes', href: '/reportes' }] },
});

const otherReports = computed(() =>
    props.reports.filter((r) => r.key !== 'inventario'),
);

const companyFilter = ref('all');
const from = ref<string | null>(null);
const to = ref<string | null>(null);

const inventoryFilters = ref({
    branch_id: 'all',
    department_id: 'all',
    responsible_id: 'all',
    asset_type_id: 'all',
    brand_id: 'all',
    status: 'all',
    in_inventory: 'all',
});

const branchOptions = computed(() =>
    companyFilter.value === 'all'
        ? props.inventoryFilterOptions.branches
        : props.inventoryFilterOptions.branches.filter(
              (b) => String(b.company_id) === companyFilter.value,
          ),
);

// Encadenamiento en ambos sentidos entre empresa y sucursal.
watch(companyFilter, (newCompanyId) => {
    const branch = props.inventoryFilterOptions.branches.find(
        (b) => String(b.id) === inventoryFilters.value.branch_id,
    );

    if (branch && String(branch.company_id) !== newCompanyId) {
        inventoryFilters.value.branch_id = 'all';
    }
});

watch(
    () => inventoryFilters.value.branch_id,
    (newBranchId) => {
        if (newBranchId === 'all') {
            return;
        }

        const branch = props.inventoryFilterOptions.branches.find(
            (b) => String(b.id) === newBranchId,
        );

        if (branch && String(branch.company_id) !== companyFilter.value) {
            companyFilter.value = String(branch.company_id);
        }
    },
);

const companyComboOptions = computed(() => [
    { value: 'all', label: 'Todas las empresas' },
    ...props.companies.map((c) => ({ value: String(c.id), label: c.name })),
]);
const branchComboOptions = computed(() => [
    { value: 'all', label: 'Todas las sucursales' },
    ...branchOptions.value.map((b) => ({ value: String(b.id), label: b.name })),
]);
const departmentComboOptions = computed(() => [
    { value: 'all', label: 'Todas las áreas' },
    ...props.inventoryFilterOptions.departments.map((d) => ({
        value: String(d.id),
        label: d.name,
    })),
]);
const responsibleComboOptions = computed(() => [
    { value: 'all', label: 'Todos los responsables' },
    ...props.inventoryFilterOptions.responsiblePeople.map((r) => ({
        value: String(r.id),
        label: r.full_name,
    })),
]);
const assetTypeComboOptions = computed(() => [
    { value: 'all', label: 'Todos los tipos' },
    ...props.inventoryFilterOptions.assetTypes.map((t) => ({
        value: String(t.id),
        label: t.name,
    })),
]);
const brandComboOptions = computed(() => [
    { value: 'all', label: 'Todas las marcas' },
    ...props.inventoryFilterOptions.brands.map((b) => ({
        value: String(b.id),
        label: b.name,
    })),
]);
const statusComboOptions = computed(() => [
    { value: 'all', label: 'Todos los estatus' },
    ...props.inventoryFilterOptions.statuses.map((s) => ({
        value: s.value,
        label: s.label,
    })),
]);

const baseQuery = computed(() => {
    const params = new URLSearchParams();

    if (companyFilter.value !== 'all') {
        params.set('company_id', companyFilter.value);
    }

    if (from.value) {
        params.set('from', from.value);
    }

    if (to.value) {
        params.set('to', to.value);
    }

    return params;
});

const inventoryQuery = computed(() => {
    const params = new URLSearchParams(baseQuery.value);

    for (const [field, value] of Object.entries(inventoryFilters.value)) {
        if (value !== 'all') {
            params.set(field, value);
        }
    }

    return params;
});

function exportUrl(key: string, format: 'excel' | 'pdf'): string {
    const params =
        key === 'inventario' ? inventoryQuery.value : baseQuery.value;
    const query = params.toString();

    return `/reportes/${key}/${format}${query ? `?${query}` : ''}`;
}

const descriptions: Record<string, string> = {
    bajas: 'Con motivo y fecha',
    prestamos: 'Préstamos y vencimientos',
    piezas: 'Piezas y refacciones',
    auditorias: 'Resultados de levantamientos',
};

const reportStyles: Record<string, { icon: LucideIcon; tone: Tone }> = {
    bajas: { icon: PackageX, tone: 'rose' },
    prestamos: { icon: ArrowLeftRight, tone: 'peach' },
    piezas: { icon: Cpu, tone: 'lilac' },
    auditorias: { icon: ClipboardCheck, tone: 'aqua' },
};

function reportStyle(key: string): { icon: LucideIcon; tone: Tone } {
    return reportStyles[key] ?? { icon: FileBarChart, tone: 'mint' };
}

const charts: { key: string; title: string; icon: LucideIcon; tone: Tone }[] = [
    { key: 'status', title: 'Por estatus', icon: ChartPie, tone: 'mint' },
    { key: 'branch', title: 'Por sucursal', icon: MapPin, tone: 'peach' },
    { key: 'type', title: 'Por tipo', icon: Shapes, tone: 'lilac' },
];

const showMoreFilters = ref(false);

// Panel de inventario en tiempo real: cada cambio de filtro vuelve a
// consultar exactamente los mismos filtros que usan excel()/pdf(), así que
// lo que se ve en pantalla es siempre lo mismo que se exporta.
const liveData = ref<InventoryData | null>(null);
const loading = ref(false);
let debounceTimer: ReturnType<typeof setTimeout>;

function clearInventoryFilters() {
    companyFilter.value = 'all';
    from.value = null;
    to.value = null;

    for (const key of Object.keys(
        inventoryFilters.value,
    ) as (keyof typeof inventoryFilters.value)[]) {
        inventoryFilters.value[key] = 'all';
    }
}

const inventoryActiveFiltersCount = computed(
    () =>
        (companyFilter.value !== 'all' ? 1 : 0) +
        (from.value ? 1 : 0) +
        (to.value ? 1 : 0) +
        Object.values(inventoryFilters.value).filter((v) => v !== 'all').length,
);

async function loadLiveData() {
    loading.value = true;

    const params = Object.fromEntries(inventoryQuery.value.entries());

    try {
        liveData.value = await getJson<InventoryData>(
            '/reportes/inventario/datos',
            params,
        );
    } finally {
        loading.value = false;
    }
}

watch(
    inventoryQuery,
    () => {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(loadLiveData, 300);
    },
    { deep: true },
);

// KPIs en vivo de los otros 4 reportes (bajas/préstamos/piezas/auditorías),
// con los mismos filtros de empresa y fechas que usan sus Excel/PDF.
const summaryData = ref<SummaryData | null>(null);
let summaryDebounceTimer: ReturnType<typeof setTimeout>;

async function loadSummary() {
    const params = Object.fromEntries(baseQuery.value.entries());
    summaryData.value = await getJson<SummaryData>('/reportes/resumen', params);
}

watch(
    baseQuery,
    () => {
        clearTimeout(summaryDebounceTimer);
        summaryDebounceTimer = setTimeout(loadSummary, 300);
    },
    { deep: true },
);

const kpisByReport = computed<
    Record<string, { label: string; value: number }[]>
>(() => ({
    bajas: summaryData.value
        ? [
              { label: 'Total', value: summaryData.value.bajas.total },
              {
                  label: 'Motivos distintos',
                  value: summaryData.value.bajas.byReason.length,
              },
          ]
        : [],
    prestamos: summaryData.value
        ? [
              { label: 'Prestados', value: summaryData.value.prestamos.active },
              {
                  label: 'Devueltos',
                  value: summaryData.value.prestamos.returned,
              },
              { label: 'Vencidos', value: summaryData.value.prestamos.overdue },
              {
                  label: 'Por vencer (7 días)',
                  value: summaryData.value.prestamos.dueSoon,
              },
          ]
        : [],
    piezas: summaryData.value
        ? [
              { label: 'Total', value: summaryData.value.piezas.total },
              {
                  label: 'Funcionales',
                  value: summaryData.value.piezas.functional,
              },
              { label: 'Dañadas', value: summaryData.value.piezas.damaged },
              { label: 'En revisión', value: summaryData.value.piezas.review },
              {
                  label: 'De baja',
                  value: summaryData.value.piezas.decommissioned,
              },
          ]
        : [],
    auditorias: summaryData.value
        ? [
              {
                  label: 'Auditorías',
                  value: summaryData.value.auditorias.total,
              },
              {
                  label: 'Esperados',
                  value: summaryData.value.auditorias.expected,
              },
              {
                  label: 'Encontrados',
                  value: summaryData.value.auditorias.found,
              },
              {
                  label: 'Faltantes',
                  value: summaryData.value.auditorias.missing,
              },
              {
                  label: 'Con diferencias',
                  value: summaryData.value.auditorias.differences,
              },
              {
                  label: '% cumplimiento',
                  value: summaryData.value.auditorias.compliancePercent,
              },
          ]
        : [],
}));

onMounted(() => {
    loadLiveData();
    loadSummary();
});

const statusColorMap: Record<string, string> = {
    green: '--p-mint-ink',
    blue: '--p-sky-ink',
    red: '--p-rose-ink',
    amber: '--p-lemon-ink',
    slate: '--p-slate-ink',
    gray: '--p-slate-ink',
    violet: '--p-lilac-ink',
    teal: '--p-aqua-ink',
    orange: '--p-peach-ink',
};
</script>

<template>
    <Head title="Reportes" />

    <div class="flex w-full flex-col gap-6">
        <PageHeader
            title="Reportes"
            description="Ve en vivo, exporta lo mismo"
            help-text="Cada reporte se exporta con los mismos filtros que ves en pantalla. El PDF incluye KPIs y gráficas; el Excel trae una hoja 'Datos' y otra 'Resumen' con esos mismos indicadores."
        >
            <template #actions>
                <div class="flex items-center gap-2">
                    <Button
                        as-child
                        variant="outline"
                        class="h-11 flex-1 rounded-xl sm:flex-none"
                    >
                        <a :href="exportUrl('inventario', 'excel')">
                            <Sheet />
                            Excel
                        </a>
                    </Button>
                    <Button
                        as-child
                        class="h-11 flex-1 rounded-xl px-5 sm:flex-none"
                    >
                        <a
                            :href="exportUrl('inventario', 'pdf')"
                            target="_blank"
                        >
                            <FileText />
                            PDF
                        </a>
                    </Button>
                </div>
            </template>
        </PageHeader>

        <!-- Filtros del inventario -->
        <section
            class="flex flex-col gap-4 rounded-2xl border border-border bg-card p-4 shadow-[var(--shadow-soft)] sm:p-5"
            aria-labelledby="filtros-inventario"
        >
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2
                    id="filtros-inventario"
                    class="flex items-center gap-2.5 font-semibold"
                >
                    <IconTile :icon="SlidersHorizontal" tone="mint" size="sm" />
                    Inventario general
                    <Spinner
                        v-if="loading"
                        class="size-4 text-muted-foreground"
                        aria-label="Actualizando"
                    />
                </h2>
                <div class="flex items-center gap-1">
                    <Button
                        v-if="inventoryActiveFiltersCount > 0"
                        variant="ghost"
                        class="h-10 rounded-xl"
                        @click="clearInventoryFilters"
                    >
                        <X />
                        Limpiar
                        <span
                            class="rounded-full bg-p-mint px-1.5 text-xs font-semibold text-p-mint-ink tabular-nums"
                            >{{ inventoryActiveFiltersCount }}</span
                        >
                    </Button>
                    <Button
                        variant="ghost"
                        class="h-10 rounded-xl"
                        :aria-expanded="showMoreFilters"
                        @click="showMoreFilters = !showMoreFilters"
                    >
                        <ListFilter />
                        {{ showMoreFilters ? 'Menos' : 'Más filtros' }}
                        <ChevronDown
                            class="transition-transform"
                            :class="{ 'rotate-180': showMoreFilters }"
                        />
                    </Button>
                </div>
            </div>

            <div
                class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4 2xl:grid-cols-5"
            >
                <div class="grid gap-1.5">
                    <Label class="text-xs text-muted-foreground">Empresa</Label>
                    <Combobox
                        v-model="companyFilter"
                        :options="companyComboOptions"
                        search-placeholder="Buscar empresa..."
                    />
                </div>
                <div class="grid gap-1.5">
                    <Label class="text-xs text-muted-foreground"
                        >Sucursal</Label
                    >
                    <Combobox
                        v-model="inventoryFilters.branch_id"
                        :options="branchComboOptions"
                        search-placeholder="Buscar sucursal..."
                    />
                </div>
                <div class="grid gap-1.5">
                    <Label class="text-xs text-muted-foreground">Tipo</Label>
                    <Combobox
                        v-model="inventoryFilters.asset_type_id"
                        :options="assetTypeComboOptions"
                        search-placeholder="Buscar tipo..."
                    />
                </div>
                <div class="grid gap-1.5">
                    <Label class="text-xs text-muted-foreground">Estatus</Label>
                    <Combobox
                        v-model="inventoryFilters.status"
                        :options="statusComboOptions"
                        search-placeholder="Buscar estatus..."
                    />
                </div>
                <template v-if="showMoreFilters">
                    <div class="grid gap-1.5">
                        <Label class="text-xs text-muted-foreground"
                            >Área</Label
                        >
                        <Combobox
                            v-model="inventoryFilters.department_id"
                            :options="departmentComboOptions"
                            search-placeholder="Buscar área..."
                        />
                    </div>
                    <div class="grid gap-1.5">
                        <Label class="text-xs text-muted-foreground"
                            >Responsable</Label
                        >
                        <Combobox
                            v-model="inventoryFilters.responsible_id"
                            :options="responsibleComboOptions"
                            search-placeholder="Buscar responsable..."
                        />
                    </div>
                    <div class="grid gap-1.5">
                        <Label class="text-xs text-muted-foreground"
                            >Marca</Label
                        >
                        <Combobox
                            v-model="inventoryFilters.brand_id"
                            :options="brandComboOptions"
                            search-placeholder="Buscar marca..."
                        />
                    </div>
                    <div class="grid gap-1.5">
                        <Label class="text-xs text-muted-foreground"
                            >En inventario</Label
                        >
                        <Select v-model="inventoryFilters.in_inventory">
                            <SelectTrigger class="w-full"
                                ><SelectValue
                            /></SelectTrigger>
                            <SelectContent>
                                <SelectItem value="all">Todos</SelectItem>
                                <SelectItem value="1"
                                    >Sí, en inventario</SelectItem
                                >
                                <SelectItem value="0"
                                    >No, dados de baja</SelectItem
                                >
                            </SelectContent>
                        </Select>
                    </div>
                    <div class="grid gap-1.5">
                        <Label class="text-xs text-muted-foreground"
                            >Desde</Label
                        >
                        <DatePicker
                            v-model="from"
                            from-today
                            placeholder="Sin límite"
                        />
                    </div>
                    <div class="grid gap-1.5">
                        <Label class="text-xs text-muted-foreground"
                            >Hasta</Label
                        >
                        <DatePicker
                            v-model="to"
                            from-today
                            placeholder="Sin límite"
                        />
                    </div>
                </template>
            </div>
        </section>

        <div
            class="grid gap-5 transition-opacity duration-200"
            :class="{ 'opacity-60': loading }"
        >
            <div class="grid grid-cols-2 gap-3 md:grid-cols-3">
                <StatCard
                    title="Coinciden"
                    :value="liveData?.total ?? 0"
                    :icon="Boxes"
                    tone="sky"
                />
                <StatCard
                    title="En inventario"
                    :value="liveData?.inInventory ?? 0"
                    tone="mint"
                    :icon="PackageCheck"
                />
                <StatCard
                    title="Dados de baja"
                    :value="
                        (liveData?.total ?? 0) - (liveData?.inInventory ?? 0)
                    "
                    tone="rose"
                    :icon="PackageX"
                    class="col-span-2 md:col-span-1"
                />
            </div>

            <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                <section
                    v-for="chart in charts"
                    :key="chart.key"
                    class="rounded-2xl border border-border bg-card p-4 shadow-[var(--shadow-soft)] sm:p-5"
                >
                    <h3
                        class="mb-4 flex items-center gap-2.5 text-sm font-semibold"
                    >
                        <IconTile
                            :icon="chart.icon"
                            :tone="chart.tone"
                            size="sm"
                        />
                        {{ chart.title }}
                    </h3>
                    <DonutChart
                        v-if="chart.key === 'status'"
                        :data="
                            (liveData?.byStatus ?? []).map((s) => ({
                                label: s.label,
                                value: s.total,
                                colorVar:
                                    statusColorMap[s.color] ?? '--p-slate-ink',
                            }))
                        "
                    />
                    <HorizontalBarList
                        v-else-if="chart.key === 'branch'"
                        :data="
                            (liveData?.byBranch ?? []).map((b) => ({
                                label: b.name,
                                value: b.total,
                            }))
                        "
                        color-var="--p-peach-ink"
                    />
                    <HorizontalBarList
                        v-else
                        :data="
                            (liveData?.byType ?? []).map((t) => ({
                                label: t.name,
                                value: t.total,
                            }))
                        "
                        color-var="--p-lilac-ink"
                    />
                </section>
            </div>

            <!-- Listado: tarjetas en celular, tabla en escritorio -->
            <section
                class="overflow-hidden rounded-2xl border border-border bg-card shadow-[var(--shadow-soft)]"
                aria-labelledby="listado"
            >
                <h3
                    id="listado"
                    class="flex items-center gap-2.5 border-b border-border px-4 py-3 text-sm font-semibold"
                >
                    <IconTile :icon="List" tone="sky" size="sm" />
                    Activos
                    <span
                        v-if="liveData && liveData.total > liveData.rows.length"
                        class="font-normal text-muted-foreground tabular-nums"
                        >{{ liveData.rows.length }} de
                        {{ liveData.total }}</span
                    >
                    <HelpTip
                        v-if="liveData && liveData.total > liveData.rows.length"
                        text="Exporta a Excel o PDF para ver el listado completo."
                    />
                </h3>

                <div
                    v-if="(liveData?.rows.length ?? 0) === 0"
                    class="px-4 py-10 text-center text-sm text-muted-foreground"
                >
                    {{
                        loading ? 'Cargando…' : 'Sin activos con estos filtros'
                    }}
                </div>

                <template v-else>
                    <ul class="divide-y divide-border md:hidden">
                        <li
                            v-for="row in liveData?.rows ?? []"
                            :key="row.id"
                            class="flex items-start justify-between gap-3 px-4 py-3"
                        >
                            <div class="min-w-0">
                                <p class="truncate font-medium">
                                    {{ row.name }}
                                </p>
                                <p
                                    class="truncate text-xs text-muted-foreground"
                                >
                                    <span class="font-mono">{{
                                        row.internal_code
                                    }}</span>
                                    · {{ row.branch ?? '—' }}
                                </p>
                                <p
                                    v-if="row.responsible"
                                    class="mt-0.5 flex items-center gap-1 truncate text-xs text-muted-foreground"
                                >
                                    <UserRound class="size-3.5 shrink-0" />
                                    {{ row.responsible }}
                                </p>
                            </div>
                            <StatusBadge
                                :label="row.status.label"
                                :color="row.status.color"
                            />
                        </li>
                    </ul>

                    <div class="hidden overflow-x-auto md:block">
                        <table class="w-full text-sm">
                            <thead class="text-xs text-muted-foreground">
                                <tr>
                                    <th
                                        class="px-4 py-2.5 text-left font-medium"
                                    >
                                        Clave
                                    </th>
                                    <th
                                        class="px-4 py-2.5 text-left font-medium"
                                    >
                                        Dispositivo
                                    </th>
                                    <th
                                        class="hidden px-4 py-2.5 text-left font-medium lg:table-cell"
                                    >
                                        Empresa
                                    </th>
                                    <th
                                        class="px-4 py-2.5 text-left font-medium"
                                    >
                                        Sucursal
                                    </th>
                                    <th
                                        class="px-4 py-2.5 text-left font-medium"
                                    >
                                        Responsable
                                    </th>
                                    <th
                                        class="px-4 py-2.5 text-left font-medium"
                                    >
                                        Estatus
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr
                                    v-for="row in liveData?.rows ?? []"
                                    :key="row.id"
                                    class="border-t border-border transition-colors hover:bg-p-mint/50"
                                >
                                    <td class="px-4 py-2.5 font-mono text-xs">
                                        {{ row.internal_code }}
                                    </td>
                                    <td
                                        class="px-4 py-2.5 font-medium text-foreground"
                                    >
                                        {{ row.name }}
                                    </td>
                                    <td
                                        class="hidden px-4 py-2.5 text-muted-foreground lg:table-cell"
                                    >
                                        {{ row.company ?? '—' }}
                                    </td>
                                    <td
                                        class="px-4 py-2.5 text-muted-foreground"
                                    >
                                        {{ row.branch ?? '—' }}
                                    </td>
                                    <td
                                        class="px-4 py-2.5 text-muted-foreground"
                                    >
                                        {{ row.responsible ?? '—' }}
                                    </td>
                                    <td class="px-4 py-2.5">
                                        <StatusBadge
                                            :label="row.status.label"
                                            :color="row.status.color"
                                        />
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </template>
            </section>
        </div>

        <!-- Otros reportes -->
        <section class="flex flex-col gap-3" aria-labelledby="otros-reportes">
            <h2 id="otros-reportes" class="text-lg font-semibold">
                Más reportes
            </h2>
            <ul class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <li
                    v-for="report in otherReports"
                    :key="report.key"
                    class="lift flex flex-col gap-4 rounded-2xl border border-border bg-card p-4 shadow-[var(--shadow-soft)] sm:p-5"
                >
                    <div class="flex items-center gap-3">
                        <IconTile
                            :icon="reportStyle(report.key).icon"
                            :tone="reportStyle(report.key).tone"
                            size="lg"
                        />
                        <div class="min-w-0">
                            <h3 class="truncate font-semibold">
                                {{ report.title }}
                            </h3>
                            <p class="truncate text-xs text-muted-foreground">
                                {{ descriptions[report.key] }}
                            </p>
                        </div>
                    </div>
                    <dl
                        v-if="kpisByReport[report.key]?.length"
                        class="grid grid-cols-2 gap-2"
                    >
                        <div
                            v-for="kpi in kpisByReport[report.key]"
                            :key="kpi.label"
                            class="rounded-xl px-3 py-2"
                            :class="toneBg[reportStyle(report.key).tone]"
                        >
                            <dt
                                class="truncate text-[11px] text-muted-foreground"
                            >
                                {{ kpi.label }}
                            </dt>
                            <dd
                                class="text-lg leading-tight font-semibold tabular-nums"
                                :class="toneInk[reportStyle(report.key).tone]"
                            >
                                {{ kpi.value }}
                            </dd>
                        </div>
                    </dl>
                    <div class="mt-auto flex gap-2">
                        <Button
                            as-child
                            variant="outline"
                            class="h-11 flex-1 rounded-xl"
                        >
                            <a :href="exportUrl(report.key, 'excel')">
                                <Sheet />
                                Excel
                            </a>
                        </Button>
                        <Button as-child class="h-11 flex-1 rounded-xl">
                            <a
                                :href="exportUrl(report.key, 'pdf')"
                                target="_blank"
                            >
                                <FileText />
                                PDF
                            </a>
                        </Button>
                    </div>
                </li>
            </ul>
        </section>
    </div>
</template>
