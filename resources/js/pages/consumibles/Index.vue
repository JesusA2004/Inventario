<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    ArrowLeftRight,
    ChevronRight,
    Download,
    Package,
    Plus,
    Warehouse,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import Combobox from '@/components/Combobox.vue';
import { formatCantidad, formatMoney } from '@/components/consumibles/formato';
import StockIndicador from '@/components/consumibles/StockIndicador.vue';
import EmptyState from '@/components/EmptyState.vue';
import FilterBar from '@/components/FilterBar.vue';
import PageHeader from '@/components/PageHeader.vue';
import Pager from '@/components/Pager.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { useCan } from '@/composables/useCan';
import type { Paginated } from '@/types/assets';
import type { AlmacenOption, ConsumibleResumen } from '@/types/consumibles';

const props = defineProps<{
    consumibles: Paginated<ConsumibleResumen>;
    filters: {
        q?: string;
        company_id?: string;
        categoria?: string;
        almacen_id?: string;
        estado?: string;
    };
    filterOptions: {
        companies: { id: number; name: string; code: string }[];
        almacenes: AlmacenOption[];
        categorias: string[];
    };
    resumen: {
        productos: number;
        bajo_stock: number;
        valor_inventario: number;
    };
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Consumibles', href: '/consumibles' }],
    },
});

const { can } = useCan();

const search = ref(props.filters.q ?? '');
const companyFilter = ref(props.filters.company_id ?? 'all');
const categoriaFilter = ref(props.filters.categoria ?? 'all');
const almacenFilter = ref(props.filters.almacen_id ?? 'all');
const estadoFilter = ref(props.filters.estado ?? 'activos');

const estados = [
    { value: 'activos', label: 'Activos' },
    { value: 'bajo_stock', label: 'Bajo mínimo' },
    { value: 'sin_existencia', label: 'Sin existencia' },
    { value: 'inactivos', label: 'Inactivos' },
    { value: 'todos', label: 'Todos' },
];

const companyOptions = computed(() => [
    { value: 'all', label: 'Todas las empresas' },
    ...props.filterOptions.companies.map((c) => ({
        value: String(c.id),
        label: c.name,
    })),
]);

const almacenOptions = computed(() => [
    { value: 'all', label: 'Todos los almacenes' },
    ...props.filterOptions.almacenes
        .filter(
            (a) =>
                companyFilter.value === 'all' ||
                String(a.company_id) === companyFilter.value,
        )
        .map((a) => ({
            value: String(a.id),
            label: `${a.clave} · ${a.nombre}`,
        })),
]);

function query() {
    return {
        q: search.value || undefined,
        company_id:
            companyFilter.value !== 'all' ? companyFilter.value : undefined,
        categoria:
            categoriaFilter.value !== 'all' ? categoriaFilter.value : undefined,
        almacen_id:
            almacenFilter.value !== 'all' ? almacenFilter.value : undefined,
        estado:
            estadoFilter.value !== 'activos' ? estadoFilter.value : undefined,
    };
}

function applyFilters() {
    router.get('/consumibles', query(), { preserveState: true, replace: true });
}

let searchTimeout: ReturnType<typeof setTimeout> | undefined;

function applySearch(value: string) {
    search.value = value;
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(applyFilters, 300);
}

function clearFilters() {
    search.value = '';
    companyFilter.value = 'all';
    categoriaFilter.value = 'all';
    almacenFilter.value = 'all';
    estadoFilter.value = 'activos';
    applyFilters();
}

function verBajoStock() {
    estadoFilter.value = 'bajo_stock';
    applyFilters();
}

const activeFiltersCount = computed(
    () =>
        [
            companyFilter.value,
            categoriaFilter.value,
            almacenFilter.value,
        ].filter((v) => v !== 'all').length +
        (estadoFilter.value !== 'activos' ? 1 : 0),
);

const exportUrl = computed(() => {
    const params = new URLSearchParams();

    for (const [key, value] of Object.entries(query())) {
        if (value) {
            params.set(key, value);
        }
    }

    const qs = params.toString();

    return `/consumibles/exportar${qs ? `?${qs}` : ''}`;
});

const expandidos = ref(new Set<number>());

function toggle(id: number) {
    const next = new Set(expandidos.value);

    if (next.has(id)) {
        next.delete(id);
    } else {
        next.add(id);
    }

    expandidos.value = next;
}
</script>

<template>
    <Head title="Consumibles" />

    <div class="flex w-full flex-col gap-5 md:gap-6">
        <PageHeader
            title="Consumibles"
            description="Existencias por almacén"
            :count="consumibles.total"
            help-text="50 laptops son 50 activos, cada uno con su QR. 50 cajas de hojas son un solo consumible con 50 unidades en existencia."
        >
            <template #actions>
                <Link href="/consumibles/movimientos">
                    <Button variant="outline">
                        <ArrowLeftRight class="mr-1 size-4" />
                        Movimientos
                    </Button>
                </Link>
                <Link href="/consumibles/almacenes">
                    <Button variant="outline">
                        <Warehouse class="mr-1 size-4" />
                        Almacenes
                    </Button>
                </Link>
                <a :href="exportUrl">
                    <Button variant="outline">
                        <Download class="mr-1 size-4" />
                        Exportar a Excel
                    </Button>
                </a>
                <Link
                    v-if="can('gestionar-consumibles')"
                    href="/consumibles/crear"
                >
                    <Button>
                        <Plus class="mr-1 size-4" />
                        Nuevo consumible
                    </Button>
                </Link>
            </template>
        </PageHeader>

        <dl
            class="grid grid-cols-3 divide-x divide-border rounded-lg border border-border bg-card text-sm"
        >
            <div class="px-4 py-3">
                <dt class="text-xs text-muted-foreground">Productos</dt>
                <dd class="text-lg font-semibold tabular-nums">
                    {{ formatCantidad(resumen.productos) }}
                </dd>
            </div>
            <div class="px-4 py-3">
                <dt class="text-xs text-muted-foreground">Bajo mínimo</dt>
                <dd class="flex items-baseline gap-2">
                    <span
                        class="text-lg font-semibold tabular-nums"
                        :class="resumen.bajo_stock ? 'text-destructive' : ''"
                        >{{ formatCantidad(resumen.bajo_stock) }}</span
                    >
                    <button
                        v-if="
                            resumen.bajo_stock && estadoFilter !== 'bajo_stock'
                        "
                        type="button"
                        class="text-xs text-primary underline-offset-4 hover:underline"
                        @click="verBajoStock"
                    >
                        Ver cuáles
                    </button>
                </dd>
            </div>
            <div class="px-4 py-3">
                <dt class="text-xs text-muted-foreground">
                    Valor a costo promedio
                </dt>
                <dd class="text-lg font-semibold tabular-nums">
                    {{ formatMoney(resumen.valor_inventario) }}
                </dd>
            </div>
        </dl>

        <FilterBar
            :search="search"
            search-placeholder="Buscar por SKU, nombre, marca o categoría..."
            :active-filters-count="activeFiltersCount"
            @update:search="applySearch"
            @clear="clearFilters"
        >
            <Combobox
                v-model="companyFilter"
                :options="companyOptions"
                placeholder="Empresa"
                search-placeholder="Buscar empresa..."
                class="w-full lg:w-44"
                @update:model-value="applyFilters"
            />
            <Combobox
                v-model="almacenFilter"
                :options="almacenOptions"
                placeholder="Almacén"
                search-placeholder="Buscar almacén..."
                class="w-full lg:w-48"
                @update:model-value="applyFilters"
            />
            <Select
                v-model="categoriaFilter"
                @update:model-value="applyFilters"
            >
                <SelectTrigger class="w-full lg:w-44" aria-label="Categoría">
                    <SelectValue placeholder="Categoría" />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">Todas las categorías</SelectItem>
                    <SelectItem
                        v-for="categoria in filterOptions.categorias"
                        :key="categoria"
                        :value="categoria"
                        >{{ categoria }}</SelectItem
                    >
                </SelectContent>
            </Select>
            <Select v-model="estadoFilter" @update:model-value="applyFilters">
                <SelectTrigger class="w-full lg:w-40" aria-label="Estado">
                    <SelectValue />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem
                        v-for="estado in estados"
                        :key="estado.value"
                        :value="estado.value"
                        >{{ estado.label }}</SelectItem
                    >
                </SelectContent>
            </Select>
        </FilterBar>

        <EmptyState
            v-if="consumibles.data.length === 0"
            :icon="Package"
            :title="
                activeFiltersCount || search
                    ? 'Ningún consumible coincide con los filtros'
                    : 'Todavía no hay consumibles'
            "
            :description="
                activeFiltersCount || search
                    ? 'Prueba con otros filtros o límpialos.'
                    : 'Registra el primer producto que controlas por cantidad, como hojas o tóner.'
            "
        >
            <template v-if="can('gestionar-consumibles')" #action>
                <Link href="/consumibles/crear">
                    <Button>
                        <Plus class="mr-1 size-4" />
                        Nuevo consumible
                    </Button>
                </Link>
            </template>
        </EmptyState>

        <template v-else>
            <div
                class="overflow-x-auto rounded-2xl border border-border bg-card shadow-[var(--shadow-soft)]"
            >
                <table class="w-full text-sm">
                    <thead
                        class="border-b border-border bg-muted/40 text-xs text-muted-foreground"
                    >
                        <tr>
                            <th scope="col" class="w-8 px-2 py-2">
                                <span class="sr-only">Desglose</span>
                            </th>
                            <th
                                scope="col"
                                class="px-3 py-2 text-left font-medium"
                            >
                                SKU
                            </th>
                            <th
                                scope="col"
                                class="px-3 py-2 text-left font-medium"
                            >
                                Consumible
                            </th>
                            <th
                                scope="col"
                                class="hidden px-3 py-2 text-left font-medium lg:table-cell"
                            >
                                Empresa
                            </th>
                            <th
                                scope="col"
                                class="px-3 py-2 text-right font-medium"
                            >
                                Existencia
                            </th>
                            <th
                                scope="col"
                                class="hidden px-3 py-2 text-right font-medium md:table-cell"
                            >
                                Costo promedio
                            </th>
                            <th
                                scope="col"
                                class="hidden px-3 py-2 text-right font-medium md:table-cell"
                            >
                                Valor
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <template
                            v-for="consumible in consumibles.data"
                            :key="consumible.id"
                        >
                            <tr
                                class="border-b border-border last:border-0 hover:bg-muted/40"
                            >
                                <td class="px-2 py-2 align-top">
                                    <button
                                        type="button"
                                        class="flex size-6 items-center justify-center rounded text-muted-foreground hover:bg-muted hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none disabled:opacity-30"
                                        :aria-expanded="
                                            expandidos.has(consumible.id)
                                        "
                                        :aria-controls="`desglose-${consumible.id}`"
                                        :aria-label="`Ver existencias por almacén de ${consumible.nombre}`"
                                        :disabled="
                                            consumible.existencias.length === 0
                                        "
                                        @click="toggle(consumible.id)"
                                    >
                                        <ChevronRight
                                            class="size-4 transition-transform motion-reduce:transition-none"
                                            :class="
                                                expandidos.has(consumible.id) &&
                                                'rotate-90'
                                            "
                                        />
                                    </button>
                                </td>
                                <td
                                    class="px-3 py-2 align-top whitespace-nowrap"
                                >
                                    <Link
                                        :href="`/consumibles/${consumible.public_id}`"
                                        class="font-mono text-xs font-medium text-foreground hover:text-primary hover:underline"
                                        >{{ consumible.sku }}</Link
                                    >
                                </td>
                                <td class="px-3 py-2 align-top">
                                    <Link
                                        :href="`/consumibles/${consumible.public_id}`"
                                        class="font-medium text-foreground hover:underline"
                                        >{{ consumible.nombre }}</Link
                                    >
                                    <div
                                        class="mt-0.5 flex flex-wrap items-center gap-x-2 text-xs text-muted-foreground"
                                    >
                                        <span>{{
                                            consumible.unidad_label
                                        }}</span>
                                        <span v-if="consumible.categoria"
                                            >· {{ consumible.categoria }}</span
                                        >
                                        <span v-if="consumible.marca"
                                            >· {{ consumible.marca }}</span
                                        >
                                        <Badge
                                            v-if="!consumible.activo"
                                            variant="secondary"
                                            class="h-4 px-1.5 text-[10px]"
                                            >Inactivo</Badge
                                        >
                                    </div>
                                </td>
                                <td
                                    class="hidden px-3 py-2 align-top text-muted-foreground lg:table-cell"
                                >
                                    {{ consumible.company?.name }}
                                </td>
                                <td class="px-3 py-2 align-top">
                                    <StockIndicador
                                        :stock="consumible.stock_total"
                                        :minimo="consumible.stock_minimo"
                                        :maximo="consumible.stock_maximo"
                                        class="ml-auto w-32"
                                    />
                                </td>
                                <td
                                    class="hidden px-3 py-2 text-right align-top tabular-nums md:table-cell"
                                >
                                    {{ formatMoney(consumible.costo_promedio) }}
                                </td>
                                <td
                                    class="hidden px-3 py-2 text-right align-top tabular-nums md:table-cell"
                                >
                                    {{ formatMoney(consumible.valor_total) }}
                                </td>
                            </tr>
                            <tr
                                v-if="expandidos.has(consumible.id)"
                                :id="`desglose-${consumible.id}`"
                                class="border-b border-border bg-muted/30"
                            >
                                <td />
                                <td colspan="6" class="px-3 py-2">
                                    <ul class="flex flex-wrap gap-2">
                                        <li
                                            v-for="existencia in consumible.existencias"
                                            :key="existencia.almacen_id"
                                            class="flex items-center gap-2 rounded-md border border-border bg-card px-2.5 py-1 text-xs"
                                        >
                                            <span
                                                class="font-mono text-muted-foreground"
                                                >{{ existencia.clave }}</span
                                            >
                                            <span>{{
                                                existencia.almacen
                                            }}</span>
                                            <span
                                                class="font-medium tabular-nums"
                                                >{{
                                                    formatCantidad(
                                                        existencia.cantidad,
                                                    )
                                                }}</span
                                            >
                                        </li>
                                    </ul>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            <div
                class="flex flex-col items-center justify-between gap-3 sm:flex-row"
            >
                <p class="text-xs text-muted-foreground">
                    {{ consumibles.from }}–{{ consumibles.to }} de
                    {{ consumibles.total }}
                </p>
                <Pager :links="consumibles.links" />
            </div>
        </template>
    </div>
</template>
