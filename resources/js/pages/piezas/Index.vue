<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import {
    Building2,
    Cpu,
    Link2,
    MoreHorizontal,
    Pencil,
    Plus,
    QrCode,
    SearchX,
    Tag,
    Trash2,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import Combobox from '@/components/Combobox.vue';
import EmptyState from '@/components/EmptyState.vue';
import FilterBar from '@/components/FilterBar.vue';
import IconTile from '@/components/IconTile.vue';
import InputError from '@/components/InputError.vue';
import PageHeader from '@/components/PageHeader.vue';
import Pager from '@/components/Pager.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { Badge } from '@/components/ui/badge';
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

    <div class="flex flex-col gap-6">
        <PageHeader
            title="Piezas"
            :count="parts.total"
            description="Sueltas o ensambladas en un activo"
            help-text="'Ensamblada' significa que la pieza forma parte física de un activo (RAM, SSD, cargador...) y aparece en su pestaña Piezas. Si no está ensamblada, existe suelta en almacén."
        >
            <template #actions>
                <Button as-child class="h-11 rounded-xl px-5">
                    <Link href="/piezas/crear">
                        <Plus class="size-[18px]" />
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
                class="w-full lg:w-44"
                @update:model-value="applyFilters"
            />
            <Select v-model="statusFilter" @update:model-value="applyFilters">
                <SelectTrigger class="w-full lg:w-40"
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
                    variant="ghost"
                    class="h-11 rounded-xl"
                    @click="clearFilters"
                >
                    Quitar filtros
                </Button>
                <Button v-else as-child class="h-11 rounded-xl px-6">
                    <Link href="/piezas/crear">
                        <Plus class="size-4" />
                        Nueva pieza
                    </Link>
                </Button>
            </template>
        </EmptyState>

        <template v-else>
            <ul
                class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4"
            >
                <li
                    v-for="part in parts.data"
                    :key="part.id"
                    class="group flex flex-col gap-3 rounded-2xl border border-border bg-card p-4 shadow-[var(--shadow-soft)] transition-shadow duration-200 hover:shadow-[var(--shadow-lift)]"
                    :class="!part.in_inventory && 'opacity-70'"
                >
                    <div class="flex items-start gap-3">
                        <IconTile
                            :icon="Cpu"
                            tone="lilac"
                            class="transition-transform duration-300 group-hover:scale-105 group-hover:-rotate-3"
                        />
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-medium text-foreground">
                                {{ part.name }}
                            </p>
                            <p
                                class="truncate font-mono text-xs text-muted-foreground"
                            >
                                {{ part.internal_code }}
                            </p>
                        </div>
                        <span
                            v-if="part.quantity > 1"
                            class="shrink-0 rounded-full bg-p-lilac px-2 py-0.5 text-xs font-semibold text-p-lilac-ink tabular-nums"
                            :aria-label="`Cantidad ${part.quantity}`"
                            >×{{ part.quantity }}</span
                        >
                        <DropdownMenu>
                            <DropdownMenuTrigger as-child>
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    class="-mt-1 -mr-1 size-11 shrink-0 rounded-xl"
                                    :aria-label="`Acciones de ${part.name}`"
                                    ><MoreHorizontal class="size-5"
                                /></Button>
                            </DropdownMenuTrigger>
                            <DropdownMenuContent
                                align="end"
                                class="w-52 rounded-2xl p-1.5"
                            >
                                <DropdownMenuItem
                                    as-child
                                    class="min-h-11 gap-3 rounded-xl px-3"
                                >
                                    <Link
                                        :href="`/piezas/${part.public_id}/editar`"
                                        ><Pencil />Editar</Link
                                    >
                                </DropdownMenuItem>
                                <DropdownMenuItem
                                    v-if="part.needs_label"
                                    as-child
                                    class="min-h-11 gap-3 rounded-xl px-3"
                                >
                                    <a
                                        :href="`/piezas/${part.public_id}/qr/descargar`"
                                        ><QrCode />Descargar QR</a
                                    >
                                </DropdownMenuItem>
                                <DropdownMenuItem
                                    v-if="part.in_inventory"
                                    variant="destructive"
                                    class="min-h-11 gap-3 rounded-xl px-3"
                                    @click="decommissionPart = part"
                                >
                                    <Trash2 />
                                    Dar de baja
                                </DropdownMenuItem>
                            </DropdownMenuContent>
                        </DropdownMenu>
                    </div>

                    <div class="flex flex-wrap items-center gap-1.5">
                        <StatusBadge
                            :label="part.status.label"
                            :color="part.status.color"
                        />
                        <StatusBadge
                            v-if="part.assembled"
                            label="Ensamblada"
                            color="violet"
                        />
                        <StatusBadge
                            v-if="!part.in_inventory"
                            label="Fuera de inventario"
                            color="gray"
                        />
                        <Badge
                            v-if="part.needs_label"
                            variant="outline"
                            class="gap-1 rounded-full"
                            ><QrCode class="size-3" />QR</Badge
                        >
                    </div>

                    <ul
                        class="mt-auto grid gap-1.5 border-t border-border pt-3 text-sm text-muted-foreground"
                    >
                        <li
                            v-if="part.company"
                            class="flex min-w-0 items-center gap-2"
                        >
                            <Building2 class="size-4 shrink-0 text-ink-3" />
                            <span class="truncate"
                                >{{ part.company.name
                                }}<template v-if="part.branch">
                                    · {{ part.branch.name }}</template
                                ></span
                            >
                        </li>
                        <li
                            v-if="part.brand"
                            class="flex min-w-0 items-center gap-2"
                        >
                            <Tag class="size-4 shrink-0 text-ink-3" />
                            <span class="truncate">{{ part.brand.name }}</span>
                        </li>
                        <li
                            v-if="part.relatedAsset?.public_id"
                            class="flex min-w-0 items-center gap-2"
                        >
                            <Link2 class="size-4 shrink-0 text-ink-3" />
                            <Link
                                :href="`/activos/${part.relatedAsset.public_id}`"
                                class="truncate font-mono text-primary hover:underline dark:text-ring"
                            >
                                {{ part.relatedAsset.internal_code }}
                            </Link>
                        </li>
                    </ul>
                </li>
            </ul>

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
