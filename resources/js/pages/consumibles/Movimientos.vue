<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { History } from '@lucide/vue';
import { computed, ref } from 'vue';
import Combobox from '@/components/Combobox.vue';
import {
    formatCantidad,
    formatDateTime,
} from '@/components/consumibles/formato';
import DatePicker from '@/components/DatePicker.vue';
import EmptyState from '@/components/EmptyState.vue';
import FilterBar from '@/components/FilterBar.vue';
import PageHeader from '@/components/PageHeader.vue';
import Pager from '@/components/Pager.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import type { Paginated } from '@/types/assets';
import type {
    AlmacenOption,
    EnumOption,
    MovimientoConsumible,
} from '@/types/consumibles';

const props = defineProps<{
    movimientos: Paginated<MovimientoConsumible>;
    filters: {
        q?: string;
        tipo?: string;
        almacen_id?: string;
        company_id?: string;
        desde?: string;
        hasta?: string;
    };
    filterOptions: {
        tipos: EnumOption[];
        almacenes: AlmacenOption[];
        companies: { id: number; name: string; code: string }[];
    };
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Consumibles', href: '/consumibles' },
            { title: 'Movimientos', href: '/consumibles/movimientos' },
        ],
    },
});

const search = ref(props.filters.q ?? '');
const tipo = ref(props.filters.tipo ?? 'all');
const almacen = ref(props.filters.almacen_id ?? 'all');
const company = ref(props.filters.company_id ?? 'all');
const desde = ref<string | null>(props.filters.desde ?? null);
const hasta = ref<string | null>(props.filters.hasta ?? null);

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
                company.value === 'all' ||
                String(a.company_id) === company.value,
        )
        .map((a) => ({
            value: String(a.id),
            label: `${a.clave} · ${a.nombre}`,
        })),
]);

function applyFilters() {
    router.get(
        '/consumibles/movimientos',
        {
            q: search.value || undefined,
            tipo: tipo.value !== 'all' ? tipo.value : undefined,
            almacen_id: almacen.value !== 'all' ? almacen.value : undefined,
            company_id: company.value !== 'all' ? company.value : undefined,
            desde: desde.value || undefined,
            hasta: hasta.value || undefined,
        },
        { preserveState: true, replace: true },
    );
}

let searchTimeout: ReturnType<typeof setTimeout> | undefined;

function applySearch(value: string) {
    search.value = value;
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(applyFilters, 300);
}

function clearFilters() {
    search.value = '';
    tipo.value = 'all';
    almacen.value = 'all';
    company.value = 'all';
    desde.value = null;
    hasta.value = null;
    applyFilters();
}

const activeFiltersCount = computed(
    () =>
        [tipo.value, almacen.value, company.value].filter((v) => v !== 'all')
            .length +
        (desde.value ? 1 : 0) +
        (hasta.value ? 1 : 0),
);
</script>

<template>
    <Head title="Movimientos de consumibles" />

    <div class="flex w-full flex-col gap-4 lg:gap-5">
        <PageHeader
            title="Movimientos de consumibles"
            description="Entradas, salidas y ajustes"
            :count="movimientos.total"
            help-text="Los movimientos no se editan ni se eliminan. Si hubo un error, registra un ajuste desde la ficha del consumible explicando el motivo."
        />

        <FilterBar
            :search="search"
            search-placeholder="Buscar por SKU, consumible, referencia o motivo..."
            :active-filters-count="activeFiltersCount"
            @update:search="applySearch"
            @clear="clearFilters"
        >
            <Combobox
                v-model="company"
                :options="companyOptions"
                placeholder="Empresa"
                class="w-full lg:w-44"
                @update:model-value="applyFilters"
            />
            <Combobox
                v-model="almacen"
                :options="almacenOptions"
                placeholder="Almacén"
                class="w-full lg:w-48"
                @update:model-value="applyFilters"
            />
            <Select v-model="tipo" @update:model-value="applyFilters">
                <SelectTrigger
                    class="w-full lg:w-48"
                    aria-label="Tipo de movimiento"
                >
                    <SelectValue />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">Todos los tipos</SelectItem>
                    <SelectItem
                        v-for="t in filterOptions.tipos"
                        :key="t.value"
                        :value="t.value"
                        >{{ t.label }}</SelectItem
                    >
                </SelectContent>
            </Select>
            <DatePicker
                v-model="desde"
                placeholder="Desde"
                class="w-full lg:w-40"
                @update:model-value="applyFilters"
            />
            <DatePicker
                v-model="hasta"
                placeholder="Hasta"
                class="w-full lg:w-40"
                @update:model-value="applyFilters"
            />
        </FilterBar>

        <EmptyState
            v-if="movimientos.data.length === 0"
            :icon="History"
            title="Sin movimientos"
            description="No hay movimientos con estos filtros."
        />

        <template v-else>
            <!-- Celular: lista en lugar de tabla -->
            <ul
                class="rich-list overflow-hidden rounded-xl border border-border bg-card shadow-[var(--shadow-soft)] md:hidden"
            >
                <li v-for="m in movimientos.data" :key="m.id">
                    <component
                        :is="m.consumible ? Link : 'div'"
                        :href="
                            m.consumible
                                ? `/consumibles/${m.consumible.public_id}`
                                : undefined
                        "
                        class="rich-row items-start py-3"
                    >
                        <div class="min-w-0 flex-1">
                            <p
                                class="truncate text-sm font-medium text-foreground"
                            >
                                {{ m.consumible?.nombre ?? m.tipo.label }}
                            </p>
                            <p class="truncate text-xs text-muted-foreground">
                                <span v-if="m.consumible" class="font-mono">{{
                                    m.consumible.sku
                                }}</span>
                                <template v-if="m.almacen">
                                    · {{ m.almacen.nombre }}</template
                                >
                            </p>
                            <div
                                class="mt-1.5 flex flex-wrap items-center gap-2"
                            >
                                <StatusBadge
                                    :label="m.tipo.label"
                                    :color="m.tipo.color"
                                />
                                <span class="text-xs text-ink-3 tabular-nums">
                                    {{ formatDateTime(m.created_at)
                                    }}<template v-if="m.user">
                                        · {{ m.user }}</template
                                    >
                                </span>
                            </div>
                            <p
                                v-if="m.referencia || m.responsable || m.motivo"
                                class="mt-1 line-clamp-2 text-xs text-muted-foreground"
                            >
                                {{
                                    [
                                        m.referencia && `Ref. ${m.referencia}`,
                                        m.responsable &&
                                            `Entregado a ${m.responsable}`,
                                        m.motivo,
                                    ]
                                        .filter(Boolean)
                                        .join(' · ')
                                }}
                            </p>
                        </div>
                        <div class="shrink-0 text-right">
                            <p
                                class="text-sm font-semibold tabular-nums"
                                :class="m.signo > 0 ? 'text-success' : ''"
                            >
                                {{ m.signo > 0 ? '+' : '−'
                                }}{{ formatCantidad(m.cantidad) }}
                            </p>
                            <p class="text-xs text-ink-3 tabular-nums">
                                Saldo {{ formatCantidad(m.saldo_resultante) }}
                            </p>
                        </div>
                    </component>
                </li>
            </ul>

            <div
                class="hidden overflow-x-auto rounded-xl border border-border bg-card shadow-[var(--shadow-soft)] md:block"
            >
                <table class="w-full text-sm">
                    <thead
                        class="border-b border-border text-xs text-muted-foreground"
                    >
                        <tr>
                            <th
                                scope="col"
                                class="px-3 py-2 text-left font-medium"
                            >
                                Fecha
                            </th>
                            <th
                                scope="col"
                                class="px-3 py-2 text-left font-medium"
                            >
                                Consumible
                            </th>
                            <th
                                scope="col"
                                class="px-3 py-2 text-left font-medium"
                            >
                                Movimiento
                            </th>
                            <th
                                scope="col"
                                class="hidden px-3 py-2 text-left font-medium md:table-cell"
                            >
                                Almacén
                            </th>
                            <th
                                scope="col"
                                class="px-3 py-2 text-right font-medium"
                            >
                                Cantidad
                            </th>
                            <th
                                scope="col"
                                class="hidden px-3 py-2 text-right font-medium sm:table-cell"
                            >
                                Saldo
                            </th>
                            <th
                                scope="col"
                                class="hidden px-3 py-2 text-left font-medium lg:table-cell"
                            >
                                Detalle
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="m in movimientos.data"
                            :key="m.id"
                            class="border-b border-border align-top last:border-0 hover:bg-accent/60"
                        >
                            <td
                                class="px-3 py-2 whitespace-nowrap text-muted-foreground tabular-nums"
                            >
                                {{ formatDateTime(m.created_at) }}
                                <div v-if="m.user" class="text-xs">
                                    {{ m.user }}
                                </div>
                            </td>
                            <td class="px-3 py-2">
                                <Link
                                    v-if="m.consumible"
                                    :href="`/consumibles/${m.consumible.public_id}`"
                                    class="hover:underline"
                                >
                                    <span
                                        class="font-mono text-xs text-muted-foreground"
                                        >{{ m.consumible.sku }}</span
                                    >
                                    <span
                                        class="block font-medium text-foreground"
                                        >{{ m.consumible.nombre }}</span
                                    >
                                </Link>
                            </td>
                            <td class="px-3 py-2">
                                <StatusBadge
                                    :label="m.tipo.label"
                                    :color="m.tipo.color"
                                />
                            </td>
                            <td class="hidden px-3 py-2 md:table-cell">
                                {{ m.almacen?.nombre }}
                            </td>
                            <td
                                class="px-3 py-2 text-right font-medium whitespace-nowrap tabular-nums"
                                :class="m.signo > 0 ? 'text-success' : ''"
                            >
                                {{ m.signo > 0 ? '+' : '−'
                                }}{{ formatCantidad(m.cantidad) }}
                                <span
                                    v-if="m.consumible"
                                    class="block text-xs font-normal text-muted-foreground"
                                    >{{
                                        m.consumible.unidad_label.toLowerCase()
                                    }}</span
                                >
                            </td>
                            <td
                                class="hidden px-3 py-2 text-right tabular-nums sm:table-cell"
                            >
                                {{ formatCantidad(m.saldo_resultante) }}
                            </td>
                            <td
                                class="hidden max-w-xs px-3 py-2 text-xs text-muted-foreground lg:table-cell"
                            >
                                <p v-if="m.referencia">
                                    Ref.
                                    <span class="text-foreground">{{
                                        m.referencia
                                    }}</span>
                                </p>
                                <p v-if="m.responsable">
                                    Entregado a {{ m.responsable }}
                                </p>
                                <p v-if="m.department">
                                    Área: {{ m.department }}
                                </p>
                                <p v-if="m.motivo" class="line-clamp-2">
                                    {{ m.motivo }}
                                </p>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <Pager :links="movimientos.links" />
        </template>
    </div>
</template>
