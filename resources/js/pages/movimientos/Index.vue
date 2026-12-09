<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    ArrowLeftRight,
    ArrowRight,
    FileSignature,
    History,
    MapPin,
    PackagePlus,
    PackageX,
    Pencil,
    RotateCcw,
    SearchCheck,
    UserRound,
    UserRoundCheck,
} from '@lucide/vue';
import type { LucideIcon } from '@lucide/vue';
import { computed, ref } from 'vue';
import Combobox from '@/components/Combobox.vue';
import DatePicker from '@/components/DatePicker.vue';
import EmptyState from '@/components/EmptyState.vue';
import FilterBar from '@/components/FilterBar.vue';
import PageHeader from '@/components/PageHeader.vue';
import Pager from '@/components/Pager.vue';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { cn } from '@/lib/utils';
import type { Paginated } from '@/types/assets';

type Movement = {
    id: number;
    type: { value: string; label: string };
    field: string | null;
    old_value: string | null;
    new_value: string | null;
    comment: string | null;
    created_at: string | null;
    user: string | null;
    asset: {
        public_id: string;
        internal_code: string;
        name: string;
        company: string | null;
        branch: string | null;
    } | null;
};

type FilterOptions = {
    companies: { id: number; name: string }[];
    branches: { id: number; name: string; company_id: number }[];
    users: { id: number; name: string }[];
    types: { value: string; label: string }[];
};

const props = defineProps<{
    movements: Paginated<Movement>;
    filters: Record<string, string | undefined>;
    filterOptions: FilterOptions;
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'Movimientos', href: '/movimientos' }] },
});

const search = ref(props.filters.q ?? '');
const companyFilter = ref(props.filters.company_id ?? 'all');
const branchFilter = ref(props.filters.branch_id ?? 'all');
const userFilter = ref(props.filters.user_id ?? 'all');
const typeFilter = ref(props.filters.type ?? 'all');
const from = ref<string | null>(props.filters.from ?? null);
const to = ref<string | null>(props.filters.to ?? null);

const branchOptions = computed(() =>
    companyFilter.value === 'all'
        ? props.filterOptions.branches
        : props.filterOptions.branches.filter(
              (b) => String(b.company_id) === companyFilter.value,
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
const userComboOptions = computed(() => [
    { value: 'all', label: 'Todos los usuarios' },
    ...props.filterOptions.users.map((u) => ({
        value: String(u.id),
        label: u.name,
    })),
]);
const typeComboOptions = computed(() => [
    { value: 'all', label: 'Todos los tipos' },
    ...props.filterOptions.types.map((t) => ({
        value: t.value,
        label: t.label,
    })),
]);

function applyFilters() {
    router.get(
        '/movimientos',
        {
            q: search.value || undefined,
            company_id:
                companyFilter.value !== 'all' ? companyFilter.value : undefined,
            branch_id:
                branchFilter.value !== 'all' ? branchFilter.value : undefined,
            user_id: userFilter.value !== 'all' ? userFilter.value : undefined,
            type: typeFilter.value !== 'all' ? typeFilter.value : undefined,
            from: from.value || undefined,
            to: to.value || undefined,
        },
        { preserveState: true, replace: true },
    );
}

function applySearch(value: string) {
    search.value = value;
    applyFilters();
}

function clearFilters() {
    search.value = '';
    companyFilter.value = 'all';
    branchFilter.value = 'all';
    userFilter.value = 'all';
    typeFilter.value = 'all';
    from.value = null;
    to.value = null;
    applyFilters();
}

function onCompanyChange() {
    const branch = props.filterOptions.branches.find(
        (b) => String(b.id) === branchFilter.value,
    );

    if (branch && String(branch.company_id) !== companyFilter.value) {
        branchFilter.value = 'all';
    }

    applyFilters();
}

function onBranchChange() {
    if (branchFilter.value !== 'all') {
        const branch = props.filterOptions.branches.find(
            (b) => String(b.id) === branchFilter.value,
        );

        if (branch) {
            companyFilter.value = String(branch.company_id);
        }
    }

    applyFilters();
}

const activeFiltersCount = computed(
    () =>
        [
            companyFilter.value,
            branchFilter.value,
            userFilter.value,
            typeFilter.value,
        ].filter((v) => v !== 'all').length +
        (from.value ? 1 : 0) +
        (to.value ? 1 : 0),
);

/* Ícono por tipo de movimiento: se reconoce sin leer. Sin color: sólo la baja
   se marca, porque es el único movimiento que retira el equipo. */
const movementIcons: Record<string, LucideIcon> = {
    alta: PackagePlus,
    asignacion: UserRoundCheck,
    cambio_responsable: UserRoundCheck,
    cambio_sucursal: MapPin,
    cambio_area: MapPin,
    cambio_estado: SearchCheck,
    revision: SearchCheck,
    prestamo: ArrowLeftRight,
    devolucion: ArrowLeftRight,
    baja: PackageX,
    reactivacion: RotateCcw,
    edicion: Pencil,
    responsiva: FileSignature,
};

function movementIcon(type: string): LucideIcon {
    return movementIcons[type] ?? History;
}

function setType(value: string) {
    typeFilter.value = value;
    applyFilters();
}

function dayKey(value: string | null): string {
    if (!value) {
        return '';
    }

    const date = new Date(value);

    return `${date.getFullYear()}-${date.getMonth()}-${date.getDate()}`;
}

function dayLabel(value: string | null): string {
    if (!value) {
        return 'Sin fecha';
    }

    const date = new Date(value);
    const today = new Date();
    const yesterday = new Date();
    yesterday.setDate(today.getDate() - 1);

    if (dayKey(value) === dayKey(today.toISOString())) {
        return 'Hoy';
    }

    if (dayKey(value) === dayKey(yesterday.toISOString())) {
        return 'Ayer';
    }

    return date.toLocaleDateString('es-MX', {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
        year:
            date.getFullYear() === today.getFullYear() ? undefined : 'numeric',
    });
}

function formatTime(value: string | null): string {
    if (!value) {
        return '';
    }

    return new Date(value).toLocaleTimeString('es-MX', {
        hour: '2-digit',
        minute: '2-digit',
    });
}

/* Línea de tiempo del celular: los movimientos de la página, por día. */
const days = computed(() => {
    const groups: { key: string; label: string; items: Movement[] }[] = [];

    for (const movement of props.movements.data) {
        const key = dayKey(movement.created_at);
        const last = groups[groups.length - 1];

        if (last && last.key === key) {
            last.items.push(movement);
        } else {
            groups.push({
                key,
                label: dayLabel(movement.created_at),
                items: [movement],
            });
        }
    }

    return groups;
});

function formatDate(value: string | null): string {
    if (!value) {
        return '—';
    }

    return new Date(value).toLocaleString('es-MX', {
        dateStyle: 'short',
        timeStyle: 'short',
    });
}
</script>

<template>
    <Head title="Movimientos" />

    <div class="flex w-full flex-col gap-4 lg:gap-5">
        <PageHeader
            title="Movimientos"
            description="Historial de cambios"
            :count="movements.total"
        />

        <FilterBar
            :search="search"
            search-placeholder="Clave o nombre del activo"
            :active-filters-count="activeFiltersCount"
            @update:search="applySearch"
            @clear="clearFilters"
        >
            <Combobox
                v-model="companyFilter"
                :options="companyComboOptions"
                placeholder="Empresa"
                search-placeholder="Buscar empresa..."
                class="w-full lg:w-40"
                @update:model-value="onCompanyChange"
            />
            <Combobox
                v-model="branchFilter"
                :options="branchComboOptions"
                placeholder="Sucursal"
                search-placeholder="Buscar sucursal..."
                class="w-full lg:w-40"
                @update:model-value="onBranchChange"
            />
            <Combobox
                v-model="userFilter"
                :options="userComboOptions"
                placeholder="Usuario"
                search-placeholder="Buscar usuario..."
                class="w-full lg:w-40"
                @update:model-value="applyFilters"
            />
            <Combobox
                v-model="typeFilter"
                :options="typeComboOptions"
                placeholder="Tipo"
                search-placeholder="Buscar tipo..."
                class="hidden w-full lg:flex lg:w-44"
                @update:model-value="applyFilters"
            />
            <DatePicker
                v-model="from"
                placeholder="Desde"
                class="w-full lg:w-40"
                @update:model-value="applyFilters"
            />
            <DatePicker
                v-model="to"
                placeholder="Hasta"
                class="w-full lg:w-40"
                @update:model-value="applyFilters"
            />
        </FilterBar>

        <!-- Celular: el tipo se filtra con chips, sin abrir la hoja. -->
        <div
            class="chip-row -mx-4 px-4 sm:-mx-6 sm:px-6 lg:hidden"
            role="group"
            aria-label="Tipo de movimiento"
        >
            <button
                type="button"
                class="chip"
                :aria-pressed="typeFilter === 'all'"
                @click="setType('all')"
            >
                Todos
            </button>
            <button
                v-for="type in filterOptions.types"
                :key="type.value"
                type="button"
                class="chip"
                :aria-pressed="typeFilter === type.value"
                @click="setType(type.value)"
            >
                <component
                    :is="movementIcon(type.value)"
                    class="size-3.5"
                    stroke-width="1.75"
                    aria-hidden="true"
                />
                {{ type.label }}
            </button>
        </div>

        <EmptyState
            v-if="movements.data.length === 0"
            :icon="ArrowLeftRight"
            title="Sin movimientos"
            description="Prueba con otros filtros."
        />

        <template v-else>
            <!-- Celular y tableta: línea de tiempo por día -->
            <div class="flex flex-col gap-4 lg:hidden">
                <section v-for="day in days" :key="day.key">
                    <h2
                        class="mb-1.5 px-1 text-xs font-medium tracking-normal text-muted-foreground first-letter:uppercase"
                    >
                        {{ day.label }}
                    </h2>
                    <ul
                        class="rich-list overflow-hidden rounded-xl border border-border bg-card shadow-[var(--shadow-soft)]"
                    >
                        <li v-for="movement in day.items" :key="movement.id">
                            <component
                                :is="movement.asset?.public_id ? Link : 'div'"
                                :href="
                                    movement.asset?.public_id
                                        ? `/activos/${movement.asset.public_id}`
                                        : undefined
                                "
                                class="rich-row items-start py-3 focus-visible:bg-accent focus-visible:outline-none"
                            >
                                <span
                                    aria-hidden="true"
                                    :class="
                                        cn(
                                            'mt-0.5 grid size-9 shrink-0 place-items-center rounded-lg bg-muted text-muted-foreground',
                                            movement.type.value === 'baja' &&
                                                'bg-coral-soft text-destructive',
                                        )
                                    "
                                >
                                    <component
                                        :is="movementIcon(movement.type.value)"
                                        class="size-[18px]"
                                        stroke-width="1.75"
                                    />
                                </span>
                                <div class="min-w-0 flex-1">
                                    <div
                                        class="flex items-baseline justify-between gap-2"
                                    >
                                        <p
                                            class="truncate text-sm font-medium text-foreground"
                                        >
                                            {{ movement.type.label }}
                                        </p>
                                        <time
                                            class="shrink-0 text-xs text-ink-3 tabular-nums"
                                            >{{
                                                formatTime(movement.created_at)
                                            }}</time
                                        >
                                    </div>
                                    <p
                                        v-if="movement.asset"
                                        class="mt-0.5 truncate text-[13px] text-muted-foreground"
                                    >
                                        {{ movement.asset.name }}
                                        <span
                                            class="font-mono text-xs text-ink-3"
                                            >·
                                            {{
                                                movement.asset.internal_code
                                            }}</span
                                        >
                                    </p>
                                    <p
                                        v-if="
                                            movement.old_value ||
                                            movement.new_value
                                        "
                                        class="mt-1.5 flex min-w-0 items-center gap-1.5 text-[13px]"
                                    >
                                        <span
                                            class="truncate text-ink-3 line-through decoration-ink-3/50"
                                            >{{
                                                movement.old_value ?? '—'
                                            }}</span
                                        >
                                        <ArrowRight
                                            class="size-3 shrink-0 text-ink-3"
                                            aria-hidden="true"
                                        />
                                        <span
                                            class="truncate font-medium text-foreground"
                                            >{{
                                                movement.new_value ?? '—'
                                            }}</span
                                        >
                                    </p>
                                    <p
                                        v-if="movement.comment"
                                        class="mt-1.5 line-clamp-2 border-l-2 border-border pl-2 text-[13px] text-muted-foreground"
                                    >
                                        {{ movement.comment }}
                                    </p>
                                    <p
                                        class="mt-1.5 flex flex-wrap items-center gap-x-3 gap-y-0.5 text-xs text-ink-3"
                                    >
                                        <span
                                            class="inline-flex items-center gap-1"
                                        >
                                            <UserRound
                                                class="size-3.5"
                                                stroke-width="1.75"
                                                aria-hidden="true"
                                            />
                                            {{ movement.user ?? 'Sistema' }}
                                        </span>
                                        <span
                                            v-if="movement.asset?.branch"
                                            class="inline-flex min-w-0 items-center gap-1"
                                        >
                                            <MapPin
                                                class="size-3.5 shrink-0"
                                                stroke-width="1.75"
                                                aria-hidden="true"
                                            />
                                            <span class="truncate">{{
                                                movement.asset.branch
                                            }}</span>
                                        </span>
                                    </p>
                                </div>
                            </component>
                        </li>
                    </ul>
                </section>
            </div>

            <!-- Escritorio: tabla densa -->
            <div
                class="hidden overflow-hidden rounded-xl border border-border bg-card shadow-[var(--shadow-soft)] lg:block"
            >
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead class="pl-4">Movimiento</TableHead>
                            <TableHead>Activo</TableHead>
                            <TableHead>Ubicación</TableHead>
                            <TableHead>Usuario</TableHead>
                            <TableHead>Cambio</TableHead>
                            <TableHead>Comentario</TableHead>
                            <TableHead class="pr-4 text-right">Fecha</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow
                            v-for="movement in movements.data"
                            :key="movement.id"
                        >
                            <TableCell class="pl-4">
                                <div class="flex items-center gap-2">
                                    <component
                                        :is="movementIcon(movement.type.value)"
                                        :class="
                                            cn(
                                                'size-4 shrink-0 text-ink-3',
                                                movement.type.value ===
                                                    'baja' &&
                                                    'text-destructive',
                                            )
                                        "
                                        stroke-width="1.75"
                                        aria-hidden="true"
                                    />
                                    <span
                                        class="text-sm font-medium whitespace-nowrap"
                                        >{{ movement.type.label }}</span
                                    >
                                </div>
                            </TableCell>
                            <TableCell>
                                <Link
                                    v-if="movement.asset?.public_id"
                                    :href="`/activos/${movement.asset.public_id}`"
                                    class="font-mono text-[13px] text-primary hover:underline"
                                >
                                    {{ movement.asset.internal_code }}
                                </Link>
                                <span v-else class="text-ink-3">—</span>
                                <p
                                    v-if="movement.asset"
                                    class="max-w-56 truncate text-xs text-muted-foreground"
                                >
                                    {{ movement.asset.name }}
                                </p>
                            </TableCell>
                            <TableCell class="text-sm text-muted-foreground">
                                <p class="max-w-48 truncate">
                                    {{ movement.asset?.branch ?? '—' }}
                                </p>
                                <p
                                    v-if="movement.asset?.company"
                                    class="max-w-48 truncate text-xs text-ink-3"
                                >
                                    {{ movement.asset.company }}
                                </p>
                            </TableCell>
                            <TableCell
                                class="text-sm whitespace-nowrap text-muted-foreground"
                                >{{ movement.user ?? 'Sistema' }}</TableCell
                            >
                            <TableCell class="text-sm">
                                <div
                                    v-if="
                                        movement.old_value || movement.new_value
                                    "
                                    class="flex max-w-72 items-center gap-1.5"
                                >
                                    <span
                                        class="truncate text-ink-3"
                                        :title="movement.old_value ?? undefined"
                                        >{{ movement.old_value ?? '—' }}</span
                                    >
                                    <ArrowRight
                                        class="size-3.5 shrink-0 text-ink-3"
                                        aria-hidden="true"
                                    />
                                    <span
                                        class="truncate font-medium"
                                        :title="movement.new_value ?? undefined"
                                        >{{ movement.new_value ?? '—' }}</span
                                    >
                                </div>
                                <span v-else class="text-ink-3">—</span>
                            </TableCell>
                            <TableCell
                                class="max-w-56 truncate text-sm text-muted-foreground"
                                :title="movement.comment ?? undefined"
                                >{{ movement.comment ?? '—' }}</TableCell
                            >
                            <TableCell
                                class="pr-4 text-right text-[13px] whitespace-nowrap text-muted-foreground tabular-nums"
                                >{{
                                    formatDate(movement.created_at)
                                }}</TableCell
                            >
                        </TableRow>
                    </TableBody>
                </Table>
            </div>

            <div
                class="flex flex-col items-center justify-between gap-2 sm:flex-row"
            >
                <p class="text-[13px] text-muted-foreground tabular-nums">
                    {{ movements.total }} movimientos
                </p>
                <Pager :links="movements.links" />
            </div>
        </template>
    </div>
</template>
