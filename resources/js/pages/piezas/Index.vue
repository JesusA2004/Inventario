<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import {
    Cpu,
    MoreHorizontal,
    Pencil,
    Plus,
    QrCode,
    SearchX,
    Trash2,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import Combobox from '@/components/Combobox.vue';
import EmptyState from '@/components/EmptyState.vue';
import FilterBar from '@/components/FilterBar.vue';
import InputError from '@/components/InputError.vue';
import PageHeader from '@/components/PageHeader.vue';
import Pager from '@/components/Pager.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import type { Paginated } from '@/types/assets';

type Part = {
    id: number;
    public_id: string;
    internal_code: string;
    name: string;
    part_number: string | null;
    status: { value: string; label: string; color: string };
    in_inventory: boolean;
    assembled: boolean;
    quantity: number;
    needs_label: boolean;
    company: { id: number; name: string } | null;
    branch: { id: number; name: string } | null;
    brand: { id: number; name: string } | null;
    relatedAsset: {
        id: number;
        public_id: string;
        internal_code: string;
    } | null;
};

const props = defineProps<{
    parts: Paginated<Part>;
    filters: { q?: string; company_id?: string; status?: string };
    filterOptions: {
        companies: { id: number; name: string }[];
        statuses: { value: string; label: string; color: string }[];
    };
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Piezas y refacciones', href: '/piezas' }],
    },
});

const search = ref(props.filters.q ?? '');
const companyFilter = ref(props.filters.company_id ?? 'all');
const statusFilter = ref(props.filters.status ?? 'all');

const companyComboOptions = computed(() => [
    { value: 'all', label: 'Todas las empresas' },
    ...props.filterOptions.companies.map((c) => ({
        value: String(c.id),
        label: c.name,
    })),
]);

function applyFilters() {
    router.get(
        '/piezas',
        {
            q: search.value || undefined,
            company_id:
                companyFilter.value !== 'all' ? companyFilter.value : undefined,
            status:
                statusFilter.value !== 'all' ? statusFilter.value : undefined,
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
    statusFilter.value = 'all';
    applyFilters();
}

const activeFiltersCount = computed(
    () =>
        [companyFilter.value, statusFilter.value].filter((v) => v !== 'all')
            .length,
);

/** Empresa · sucursal · marca en una línea (celular). */
function meta(part: Part): string {
    return [part.company?.name, part.branch?.name, part.brand?.name]
        .filter(Boolean)
        .join(' · ');
}

const decommissionPart = ref<Part | null>(null);
const decommissionForm = useForm({ reason: '', notes: '' });

function submitDecommission() {
    if (!decommissionPart.value) {
        return;
    }

    decommissionForm.post(`/piezas/${decommissionPart.value.public_id}/baja`, {
        preserveScroll: true,
        onSuccess: () => (decommissionPart.value = null),
    });
}
</script>

<template>
    <Head title="Piezas y refacciones" />

    <div class="flex flex-col gap-4 md:gap-5">
        <PageHeader
            title="Piezas"
            :count="parts.total"
            description="Sueltas o ensambladas en un activo"
            help-text="'Ensamblada' significa que la pieza forma parte física de un activo (RAM, SSD, cargador...) y aparece en su pestaña Piezas. Si no está ensamblada, existe suelta en almacén."
        >
            <template #actions>
                <Button as-child class="h-11 px-4 md:h-9">
                    <Link href="/piezas/crear">
                        <Plus stroke-width="1.75" />
                        Nueva pieza
                    </Link>
                </Button>
            </template>
        </PageHeader>

        <FilterBar
            :search="search"
            search-placeholder="Clave, nombre o número de parte"
            :active-filters-count="activeFiltersCount"
            @update:search="applySearch"
            @clear="clearFilters"
        >
            <Combobox
                v-model="companyFilter"
                :options="companyComboOptions"
                placeholder="Empresa"
                search-placeholder="Buscar empresa..."
                class="h-11 w-full lg:h-9 lg:w-44"
                @update:model-value="applyFilters"
            />
            <Select v-model="statusFilter" @update:model-value="applyFilters">
                <SelectTrigger
                    class="h-11! w-full lg:h-9! lg:w-40"
                    aria-label="Estatus"
                    ><SelectValue placeholder="Estatus"
                /></SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">Todos los estatus</SelectItem>
                    <SelectItem
                        v-for="s in filterOptions.statuses"
                        :key="s.value"
                        :value="s.value"
                        >{{ s.label }}</SelectItem
                    >
                </SelectContent>
            </Select>
        </FilterBar>

        <EmptyState
            v-if="parts.data.length === 0"
            :icon="search || activeFiltersCount ? SearchX : undefined"
            :title="
                search || activeFiltersCount
                    ? 'Nada coincide con la búsqueda'
                    : 'Aún no hay piezas'
            "
        >
            <template #action>
                <Button
                    v-if="search || activeFiltersCount"
                    variant="outline"
                    class="h-11 md:h-9"
                    @click="clearFilters"
                >
                    Quitar filtros
                </Button>
                <Button v-else as-child class="h-11 px-5 md:h-9">
                    <Link href="/piezas/crear">
                        <Plus stroke-width="1.75" />
                        Nueva pieza
                    </Link>
                </Button>
            </template>
        </EmptyState>

        <template v-else>
            <div
                class="overflow-hidden rounded-xl border border-border bg-card shadow-[var(--shadow-soft)]"
            >
                <!-- Encabezado de columnas (escritorio) -->
                <div
                    class="part-row hidden border-b border-border py-2 text-xs font-medium text-muted-foreground md:grid"
                    aria-hidden="true"
                >
                    <span>Pieza</span>
                    <span>Ubicación</span>
                    <span>Marca y activo</span>
                    <span>Estado</span>
                    <span class="w-9" />
                </div>
                <ul class="divide-y divide-border">
                    <li
                        v-for="part in parts.data"
                        :key="part.id"
                        class="part-row flex items-start gap-3 py-3 md:grid md:py-2"
                        :class="!part.in_inventory && 'opacity-70'"
                    >
                        <div
                            class="flex min-w-0 flex-1 items-start gap-3 md:items-center"
                        >
                            <span
                                aria-hidden="true"
                                class="grid size-10 shrink-0 place-items-center rounded-md bg-muted text-ink-3"
                            >
                                <Cpu class="size-[18px]" stroke-width="1.75" />
                            </span>
                            <div class="min-w-0 flex-1">
                                <p
                                    class="flex min-w-0 items-baseline gap-2 text-sm font-medium text-foreground"
                                >
                                    <span class="truncate">{{
                                        part.name
                                    }}</span>
                                    <span
                                        v-if="part.quantity > 1"
                                        class="shrink-0 text-xs font-medium text-muted-foreground tabular-nums"
                                        :aria-label="`Cantidad ${part.quantity}`"
                                        >×{{ part.quantity }}</span
                                    >
                                </p>
                                <p
                                    class="truncate font-mono text-xs text-muted-foreground"
                                >
                                    {{ part.internal_code
                                    }}<template v-if="part.part_number">
                                        · {{ part.part_number }}</template
                                    >
                                </p>

                                <!-- Celular: el resto de los datos bajo el nombre -->
                                <p
                                    v-if="meta(part)"
                                    class="mt-0.5 truncate text-[13px] text-muted-foreground md:hidden"
                                >
                                    {{ meta(part) }}
                                </p>
                                <div
                                    class="mt-2 flex flex-wrap items-center gap-1.5 md:hidden"
                                >
                                    <StatusBadge
                                        :label="part.status.label"
                                        :color="part.status.color"
                                    />
                                    <StatusBadge
                                        v-if="part.assembled"
                                        label="Ensamblada"
                                        color="gray"
                                    />
                                    <StatusBadge
                                        v-if="!part.in_inventory"
                                        label="Fuera de inventario"
                                        color="gray"
                                    />
                                    <Link
                                        v-if="part.relatedAsset?.public_id"
                                        :href="`/activos/${part.relatedAsset.public_id}`"
                                        class="inline-flex min-h-6 items-center font-mono text-xs text-primary underline-offset-4 hover:underline"
                                    >
                                        {{ part.relatedAsset.internal_code }}
                                    </Link>
                                </div>
                            </div>
                        </div>

                        <div class="hidden min-w-0 text-sm md:block">
                            <p class="truncate text-foreground">
                                {{ part.company?.name ?? '—' }}
                            </p>
                            <p
                                v-if="part.branch"
                                class="truncate text-xs text-muted-foreground"
                            >
                                {{ part.branch.name }}
                            </p>
                        </div>
                        <div class="hidden min-w-0 text-sm md:block">
                            <p class="truncate text-foreground">
                                {{ part.brand?.name ?? '—' }}
                            </p>
                            <Link
                                v-if="part.relatedAsset?.public_id"
                                :href="`/activos/${part.relatedAsset.public_id}`"
                                class="block truncate font-mono text-xs text-primary underline-offset-4 hover:underline"
                            >
                                {{ part.relatedAsset.internal_code }}
                            </Link>
                        </div>
                        <div
                            class="hidden min-w-0 flex-wrap items-center gap-1.5 md:flex"
                        >
                            <StatusBadge
                                :label="part.status.label"
                                :color="part.status.color"
                            />
                            <StatusBadge
                                v-if="part.assembled"
                                label="Ensamblada"
                                color="gray"
                            />
                            <StatusBadge
                                v-if="!part.in_inventory"
                                label="Fuera de inventario"
                                color="gray"
                            />
                        </div>

                        <DropdownMenu>
                            <DropdownMenuTrigger as-child>
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    class="-mt-1 -mr-1.5 size-11 shrink-0 text-muted-foreground md:m-0 md:size-9"
                                    :aria-label="`Acciones de ${part.name}`"
                                    ><MoreHorizontal stroke-width="1.75"
                                /></Button>
                            </DropdownMenuTrigger>
                            <DropdownMenuContent align="end" class="w-52">
                                <DropdownMenuItem
                                    as-child
                                    class="min-h-11 md:min-h-8"
                                >
                                    <Link
                                        :href="`/piezas/${part.public_id}/editar`"
                                        ><Pencil />Editar</Link
                                    >
                                </DropdownMenuItem>
                                <DropdownMenuItem
                                    v-if="part.needs_label"
                                    as-child
                                    class="min-h-11 md:min-h-8"
                                >
                                    <a
                                        :href="`/piezas/${part.public_id}/qr/descargar`"
                                        ><QrCode />Descargar QR</a
                                    >
                                </DropdownMenuItem>
                                <DropdownMenuItem
                                    v-if="part.in_inventory"
                                    variant="destructive"
                                    class="min-h-11 md:min-h-8"
                                    @click="decommissionPart = part"
                                >
                                    <Trash2 />
                                    Dar de baja
                                </DropdownMenuItem>
                            </DropdownMenuContent>
                        </DropdownMenu>
                    </li>
                </ul>
            </div>

            <Pager :links="parts.links" />
        </template>
    </div>

    <Dialog
        :open="!!decommissionPart"
        @update:open="(value) => !value && (decommissionPart = null)"
    >
        <DialogContent class="sm:max-w-sm">
            <DialogHeader>
                <DialogTitle>Dar de baja esta pieza</DialogTitle>
            </DialogHeader>
            <form class="space-y-4" @submit.prevent="submitDecommission">
                <div class="grid gap-2">
                    <Label for="part-reason">Motivo</Label>
                    <Textarea
                        id="part-reason"
                        v-model="decommissionForm.reason"
                        rows="2"
                        required
                    />
                    <InputError :message="decommissionForm.errors.reason" />
                </div>
                <div class="grid gap-2">
                    <Label for="part-decommission-notes"
                        >Observaciones (opcional)</Label
                    >
                    <Textarea
                        id="part-decommission-notes"
                        v-model="decommissionForm.notes"
                        rows="2"
                    />
                    <InputError :message="decommissionForm.errors.notes" />
                </div>
                <DialogFooter>
                    <Button
                        type="submit"
                        variant="destructive"
                        class="h-11 md:h-9"
                        :disabled="decommissionForm.processing"
                    >
                        <Spinner
                            v-if="decommissionForm.processing"
                            class="mr-1"
                        />
                        Dar de baja
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>

<style scoped>
/* Fila de pieza: en el celular es una fila flexible; en escritorio, columnas
   alineadas con el encabezado. */
.part-row {
    padding-inline: 0.875rem;
}
@media (min-width: 768px) {
    .part-row {
        grid-template-columns:
            minmax(0, 2.2fr) minmax(0, 1.3fr) minmax(0, 1.2fr)
            minmax(0, 1.6fr) auto;
        align-items: center;
        column-gap: 1rem;
        padding-inline: 1rem;
    }
}
</style>
