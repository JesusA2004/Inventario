<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import {
    Cpu,
    Laptop,
    MoreHorizontal,
    Pencil,
    Plus,
    Power,
    Tag,
    Trash2,
} from '@lucide/vue';
import { ref } from 'vue';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import EmptyState from '@/components/EmptyState.vue';
import FilterBar from '@/components/FilterBar.vue';
import HelpTip from '@/components/HelpTip.vue';
import IconTile from '@/components/IconTile.vue';
import InputError from '@/components/InputError.vue';
import PageHeader from '@/components/PageHeader.vue';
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
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { Switch } from '@/components/ui/switch';
import { cn } from '@/lib/utils';

type Brand = {
    id: number;
    name: string;
    active: boolean;
    assets_count: number;
    parts_count: number;
};

const props = defineProps<{
    brands: Brand[];
    filters: { q?: string };
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'Marcas', href: '/marcas' }] },
});

const search = ref(props.filters.q ?? '');

function applySearch(value: string) {
    search.value = value;
    router.get(
        '/marcas',
        { q: value || undefined },
        { preserveState: true, replace: true },
    );
}

const dialogOpen = ref(false);
const editing = ref<Brand | null>(null);
const form = useForm({ name: '', active: true });

function openCreate() {
    editing.value = null;
    form.reset();
    form.clearErrors();
    dialogOpen.value = true;
}

function openEdit(brand: Brand) {
    editing.value = brand;
    form.name = brand.name;
    form.active = brand.active;
    form.clearErrors();
    dialogOpen.value = true;
}

function submit() {
    const options = {
        preserveScroll: true,
        onSuccess: () => (dialogOpen.value = false),
    };

    if (editing.value) {
        form.put(`/marcas/${editing.value.id}`, options);
    } else {
        form.post('/marcas', options);
    }
}

function toggleActive(brand: Brand) {
    router.put(
        `/marcas/${brand.id}`,
        { name: brand.name, active: !brand.active },
        { preserveScroll: true },
    );
}

const confirmDelete = ref<Brand | null>(null);
const deleting = ref(false);

function destroy() {
    if (!confirmDelete.value) {
        return;
    }

    deleting.value = true;
    router.delete(`/marcas/${confirmDelete.value.id}`, {
        preserveScroll: true,
        onFinish: () => {
            deleting.value = false;
            confirmDelete.value = null;
        },
    });
}
</script>

<template>
    <Head title="Marcas" />

    <div class="flex w-full flex-col gap-5 md:gap-6">
        <PageHeader title="Marcas" :count="brands.length">
            <template #actions>
                <Button class="h-11 rounded-xl px-5" @click="openCreate">
                    <Plus class="size-4" />
                    Nueva marca
                </Button>
            </template>
        </PageHeader>

        <FilterBar
            :search="search"
            search-placeholder="Buscar marca..."
            @update:search="applySearch"
        />

        <EmptyState
            v-if="brands.length === 0"
            :title="search ? 'Sin resultados' : 'Aún no hay marcas'"
        >
            <template v-if="!search" #action>
                <Button @click="openCreate">
                    <Plus class="size-4" />
                    Nueva marca
                </Button>
            </template>
        </EmptyState>

        <ul
            v-else
            class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4"
        >
            <li
                v-for="brand in brands"
                :key="brand.id"
                :class="
                    cn(
                        'lift group flex items-center gap-3 rounded-2xl border border-border bg-card p-4 shadow-[var(--shadow-soft)]',
                        !brand.active && 'opacity-70',
                    )
                "
            >
                <button
                    type="button"
                    class="flex min-w-0 flex-1 items-center gap-3 rounded-xl text-left outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50"
                    @click="openEdit(brand)"
                >
                    <span
                        class="icon-tile grid size-12 shrink-0 place-items-center rounded-2xl text-lg font-semibold"
                        :class="
                            brand.active
                                ? 'bg-p-rose text-p-rose-ink'
                                : 'bg-p-slate text-p-slate-ink'
                        "
                        aria-hidden="true"
                    >
                        {{ brand.name.charAt(0).toUpperCase() }}
                    </span>
                    <span class="min-w-0 flex-1">
                        <span
                            class="block truncate font-semibold text-foreground"
                        >
                            {{ brand.name }}
                        </span>
                        <span
                            class="mt-1 flex flex-wrap items-center gap-1.5 text-xs"
                        >
                            <span
                                class="inline-flex items-center gap-1 rounded-full bg-p-sky px-2 py-0.5 font-semibold text-p-sky-ink tabular-nums"
                                :title="`${brand.assets_count} activos`"
                            >
                                <Laptop class="size-3" aria-hidden="true" />
                                {{ brand.assets_count }}
                            </span>
                            <span
                                class="inline-flex items-center gap-1 rounded-full bg-p-lilac px-2 py-0.5 font-semibold text-p-lilac-ink tabular-nums"
                                :title="`${brand.parts_count} piezas`"
                            >
                                <Cpu class="size-3" aria-hidden="true" />
                                {{ brand.parts_count }}
                            </span>
                            <StatusBadge
                                v-if="!brand.active"
                                label="Inactiva"
                                color="gray"
                            />
                        </span>
                    </span>
                </button>
                <DropdownMenu>
                    <DropdownMenuTrigger as-child>
                        <Button
                            variant="ghost"
                            size="icon"
                            class="size-11 shrink-0 rounded-xl"
                            :aria-label="`Opciones de ${brand.name}`"
                        >
                            <MoreHorizontal class="size-5" />
                        </Button>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent align="end">
                        <DropdownMenuItem @click="openEdit(brand)">
                            <Pencil class="size-4" />
                            Editar
                        </DropdownMenuItem>
                        <DropdownMenuItem @click="toggleActive(brand)">
                            <Power class="size-4" />
                            {{ brand.active ? 'Desactivar' : 'Activar' }}
                        </DropdownMenuItem>
                        <DropdownMenuItem
                            class="text-destructive focus:text-destructive"
                            @click="confirmDelete = brand"
                        >
                            <Trash2 class="size-4" />
                            Eliminar
                        </DropdownMenuItem>
                    </DropdownMenuContent>
                </DropdownMenu>
            </li>
        </ul>
    </div>

    <Dialog v-model:open="dialogOpen">
        <DialogContent class="sm:max-w-sm">
            <DialogHeader>
                <DialogTitle class="flex items-center gap-3">
                    <IconTile :icon="Tag" tone="rose" size="sm" />
                    {{ editing ? 'Editar marca' : 'Nueva marca' }}
                </DialogTitle>
            </DialogHeader>

            <form class="space-y-4" @submit.prevent="submit">
                <div class="grid gap-2">
                    <Label for="brand-name">Nombre</Label>
                    <Input
                        id="brand-name"
                        v-model="form.name"
                        autofocus
                        placeholder="Ej. HP"
                        class="h-11"
                    />
                    <InputError :message="form.errors.name" />
                </div>
                <label
                    class="flex min-h-11 items-center justify-between gap-3 rounded-xl border border-border p-3"
                >
                    <span class="flex items-center gap-1.5 text-sm font-medium">
                        Activa
                        <HelpTip
                            text="Las marcas inactivas no aparecen en formularios nuevos."
                        />
                    </span>
                    <Switch v-model="form.active" />
                </label>

                <DialogFooter>
                    <Button
                        type="submit"
                        class="h-11"
                        :disabled="form.processing"
                    >
                        <Spinner v-if="form.processing" class="mr-1" />
                        {{ editing ? 'Guardar cambios' : 'Crear marca' }}
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>

    <ConfirmDialog
        :open="!!confirmDelete"
        title="¿Eliminar esta marca?"
        description="No se puede deshacer. No se elimina si tiene activos o piezas."
        confirm-text="Eliminar"
        destructive
        :loading="deleting"
        @update:open="(value) => !value && (confirmDelete = null)"
        @confirm="destroy"
    />
</template>
