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
import IconTile from '@/components/IconTile.vue';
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
import type { Tone } from '@/lib/tones';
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

/* Ícono y color por tipo de movimiento: se reconoce sin leer. */
const movementStyles: Record<string, { icon: LucideIcon; tone: Tone }> = {
    alta: { icon: PackagePlus, tone: 'mint' },
    asignacion: { icon: UserRoundCheck, tone: 'sky' },
    cambio_responsable: { icon: UserRoundCheck, tone: 'sky' },
    cambio_sucursal: { icon: MapPin, tone: 'peach' },
    cambio_area: { icon: MapPin, tone: 'peach' },
    cambio_estado: { icon: SearchCheck, tone: 'lemon' },
    revision: { icon: SearchCheck, tone: 'lemon' },
    prestamo: { icon: ArrowLeftRight, tone: 'aqua' },
    devolucion: { icon: ArrowLeftRight, tone: 'aqua' },
    baja: { icon: PackageX, tone: 'rose' },
    reactivacion: { icon: RotateCcw, tone: 'mint' },
    edicion: { icon: Pencil, tone: 'lilac' },
    responsiva: { icon: FileSignature, tone: 'aqua' },
};

function movementIcon(type: string): LucideIcon {
    return movementStyles[type]?.icon ?? History;
}

function movementTone(type: string): Tone {
    return movementStyles[type]?.tone ?? 'slate';
}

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

    <div class="flex w-full flex-col gap-6">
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
                class="w-full lg:w-44"
                @update:model-value="applyFilters"
            />
            <DatePicker
                v-model="from"
                placeholder="Desde"
                @update:model-value="applyFilters"
            />
            <DatePicker
                v-model="to"
                placeholder="Hasta"
                @update:model-value="applyFilters"
            />
        </FilterBar>

        <EmptyState
            v-if="movements.data.length === 0"
            :icon="ArrowLeftRight"
            title="Sin movimientos"
            description="Prueba con otros filtros."
        />

        <template v-else>
            <!-- Celular y tableta: tarjetas -->
            <ul class="grid gap-3 md:grid-cols-2 xl:hidden">
                <li v-for="movement in movements.data" :key="movement.id">
                    <component
                        :is="movement.asset?.public_id ? Link : 'div'"
                        :href="
                            movement.asset?.public_id
                                ? `/activos/${movement.asset.public_id}`
                                : undefined
                        "
                        :class="
                            cn(
                                'flex h-full items-start gap-3 rounded-2xl border border-border bg-card p-4 shadow-[var(--shadow-soft)]',
                                movement.asset?.public_id &&
                                    'lift focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none',
                            )
                        "
                    >
                        <IconTile
                            :icon="movementIcon(movement.type.value)"
                            :tone="movementTone(movement.type.value)"
                        />
                        <div class="min-w-0 flex-1 space-y-1">
                            <div class="flex items-start justify-between gap-2">
                                <p class="truncate font-medium">
                                    {{
                                        movement.asset?.name ??
                                        movement.type.label
                                    }}
                                </p>
                                <span
                                    class="shrink-0 text-xs text-muted-foreground tabular-nums"
                                    >{{ formatDate(movement.created_at) }}</span
                                >
                            </div>
                            <p class="truncate text-sm text-muted-foreground">
                                <span class="font-medium text-foreground">{{
                                    movement.type.label
                                }}</span>
                                <span v-if="movement.asset">
                                    ·
                                    <span class="font-mono text-xs">{{
                                        movement.asset.internal_code
                                    }}</span></span
                                >
                            </p>
                            <p
                                v-if="movement.old_value || movement.new_value"
                                class="flex min-w-0 items-center gap-1.5 text-xs"
                            >
                                <span
                                    class="truncate text-muted-foreground line-through decoration-muted-foreground/40"
                                    >{{ movement.old_value ?? '—' }}</span
                                >
                                <ArrowRight
                                    class="size-3 shrink-0 text-muted-foreground"
                                />
                                <span class="truncate font-medium">{{
                                    movement.new_value ?? '—'
                                }}</span>
                            </p>
                            <p
                                class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-muted-foreground"
                            >
                                <span class="inline-flex items-center gap-1">
                                    <UserRound class="size-3.5" />
                                    {{ movement.user ?? 'Sistema' }}
                                </span>
                                <span
                                    v-if="movement.asset?.branch"
                                    class="inline-flex min-w-0 items-center gap-1"
                                >
                                    <MapPin class="size-3.5 shrink-0" />
                                    <span class="truncate">{{
                                        movement.asset.branch
                                    }}</span>
                                </span>
                            </p>
                            <p
                                v-if="movement.comment"
                                class="line-clamp-2 text-xs text-foreground/80"
                            >
                                “{{ movement.comment }}”
                            </p>
                        </div>
                    </component>
                </li>
            </ul>

            <!-- Escritorio: tabla -->
            <div
                class="hidden overflow-hidden rounded-2xl border border-border bg-card shadow-[var(--shadow-soft)] xl:block"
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
                                <div class="flex items-center gap-2.5">
                                    <IconTile
                                        :icon="
                                            movementIcon(movement.type.value)
                                        "
                                        :tone="
                                            movementTone(movement.type.value)
                                        "
                                        size="sm"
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
                                    class="font-mono text-sm text-primary hover:underline dark:text-ring"
                                >
                                    {{ movement.asset.internal_code }}
                                </Link>
                                <span v-else class="text-muted-foreground"
                                    >—</span
                                >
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
                                    class="max-w-48 truncate text-xs"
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
                                        class="truncate text-muted-foreground"
                                        :title="movement.old_value ?? undefined"
                                        >{{ movement.old_value ?? '—' }}</span
                                    >
                                    <ArrowRight
                                        class="size-3.5 shrink-0 text-muted-foreground"
                                    />
                                    <span
                                        class="truncate font-medium"
                                        :title="movement.new_value ?? undefined"
                                        >{{ movement.new_value ?? '—' }}</span
                                    >
                                </div>
                                <span v-else class="text-muted-foreground"
                                    >—</span
                                >
                            </TableCell>
                            <TableCell
                                class="max-w-56 truncate text-sm text-muted-foreground"
                                :title="movement.comment ?? undefined"
                                >{{ movement.comment ?? '—' }}</TableCell
                            >
                            <TableCell
                                class="pr-4 text-right text-sm whitespace-nowrap text-muted-foreground tabular-nums"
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
                <p class="text-sm text-muted-foreground tabular-nums">
                    {{ movements.total }} movimientos
                </p>
                <Pager :links="movements.links" />
            </div>
        </template>
    </div>
</template>
