<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import {
    Cable,
    Camera,
    Cpu,
    HardDrive,
    Keyboard,
    Laptop,
    Monitor,
    MoreHorizontal,
    Mouse,
    Package,
    Pencil,
    Plus,
    Power,
    Printer,
    Router,
    Server,
    Shapes,
    Smartphone,
    Tablet,
    Trash2,
    Tv,
} from '@lucide/vue';
import type { LucideIcon } from '@lucide/vue';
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
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Spinner } from '@/components/ui/spinner';
import { Switch } from '@/components/ui/switch';
import type { Tone } from '@/lib/tones';
import { cn } from '@/lib/utils';

type AssetType = {
    id: number;
    name: string;
    code: string;
    icon: string | null;
    active: boolean;
    assets_count: number;
    responsibility_profile: string;
};

const props = defineProps<{
    assetTypes: AssetType[];
    filters: { q?: string };
    responsibilityProfileOptions: { value: string; label: string }[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Tipos de activo', href: '/tipos-activo' }],
    },
});

const search = ref(props.filters.q ?? '');

const cardTones: Tone[] = ['lilac', 'sky', 'mint', 'peach', 'aqua', 'rose'];

/* Ícono por palabra clave del nombre, código o ícono guardado. */
const iconRules: [RegExp, LucideIcon][] = [
    [/lap|port[aá]til|notebook/, Laptop],
    [/monitor|pantalla|display/, Monitor],
    [/tel|cel|phone|m[oó]vil|smart/, Smartphone],
    [/tablet|ipad/, Tablet],
    [/impres|printer|multifun/, Printer],
    [/server|servidor|nas/, Server],
    [/router|switch|red|wifi|access|ap\b|modem|m[oó]dem/, Router],
    [/teclado|keyboard/, Keyboard],
    [/mouse|rat[oó]n/, Mouse],
    [/c[aá]mara|camera|cctv|dvr/, Camera],
    [/disco|ssd|hdd|usb|memoria/, HardDrive],
    [/tv|televis|proyector/, Tv],
    [/cable|cargador|adaptador/, Cable],
    [/cpu|desktop|escritorio|pc|equipo|torre/, Cpu],
];

function iconFor(assetType: AssetType): LucideIcon {
    const text =
        `${assetType.icon ?? ''} ${assetType.name} ${assetType.code}`.toLowerCase();

    return iconRules.find(([pattern]) => pattern.test(text))?.[1] ?? Package;
}

function applySearch(value: string) {
    search.value = value;
    router.get(
        '/tipos-activo',
        { q: value || undefined },
        { preserveState: true, replace: true },
    );
}

const dialogOpen = ref(false);
const editing = ref<AssetType | null>(null);
const form = useForm({
    name: '',
    code: '',
    icon: '',
    active: true,
    responsibility_profile: 'general',
});

function openCreate() {
    editing.value = null;
    form.reset();
    form.clearErrors();
    dialogOpen.value = true;
}

function openEdit(assetType: AssetType) {
    editing.value = assetType;
    form.name = assetType.name;
    form.code = assetType.code;
    form.icon = assetType.icon ?? '';
    form.active = assetType.active;
    form.responsibility_profile = assetType.responsibility_profile;
    form.clearErrors();
    dialogOpen.value = true;
}

function submit() {
    const options = {
        preserveScroll: true,
        onSuccess: () => (dialogOpen.value = false),
    };

    if (editing.value) {
        form.put(`/tipos-activo/${editing.value.id}`, options);
    } else {
        form.post('/tipos-activo', options);
    }
}

function toggleActive(assetType: AssetType) {
    router.put(
        `/tipos-activo/${assetType.id}`,
        {
            name: assetType.name,
            code: assetType.code,
            icon: assetType.icon,
            active: !assetType.active,
            responsibility_profile: assetType.responsibility_profile,
        },
        { preserveScroll: true },
    );
}

const confirmDelete = ref<AssetType | null>(null);
const deleting = ref(false);

function destroy() {
    if (!confirmDelete.value) {
        return;
    }

    deleting.value = true;
    router.delete(`/tipos-activo/${confirmDelete.value.id}`, {
        preserveScroll: true,
        onFinish: () => {
            deleting.value = false;
            confirmDelete.value = null;
        },
    });
}
</script>

<template>
    <Head title="Tipos de activo" />

    <div class="flex w-full flex-col gap-5 md:gap-6">
        <PageHeader title="Tipos de activo" :count="assetTypes.length">
            <template #actions>
                <Button class="h-11 rounded-xl px-5" @click="openCreate">
                    <Plus class="size-4" />
                    Nuevo tipo
                </Button>
            </template>
        </PageHeader>

        <FilterBar
            :search="search"
            search-placeholder="Buscar tipo..."
            @update:search="applySearch"
        />

        <EmptyState
            v-if="assetTypes.length === 0"
            :title="search ? 'Sin resultados' : 'Aún no hay tipos de activo'"
            :description="search ? undefined : 'Por ejemplo, Laptop o Monitor.'"
        >
            <template v-if="!search" #action>
                <Button @click="openCreate">
                    <Plus class="size-4" />
                    Nuevo tipo
                </Button>
            </template>
        </EmptyState>

        <ul
            v-else
            class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4"
        >
            <li
                v-for="(assetType, index) in assetTypes"
                :key="assetType.id"
                :class="
                    cn(
                        'lift flex items-center gap-3 rounded-2xl border border-border bg-card p-4 shadow-[var(--shadow-soft)]',
                        !assetType.active && 'opacity-70',
                    )
                "
            >
                <button
                    type="button"
                    class="flex min-w-0 flex-1 items-center gap-3 rounded-xl text-left outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50"
                    @click="openEdit(assetType)"
                >
                    <IconTile
                        :icon="iconFor(assetType)"
                        :tone="
                            assetType.active
                                ? cardTones[index % cardTones.length]
                                : 'slate'
                        "
                        size="lg"
                    />
                    <span class="min-w-0 flex-1">
                        <span
                            class="block truncate font-semibold text-foreground"
                        >
                            {{ assetType.name }}
                        </span>
                        <span
                            class="mt-1 flex flex-wrap items-center gap-1.5 text-xs"
                        >
                            <span
                                class="rounded-md bg-muted px-1.5 py-0.5 font-mono text-muted-foreground"
                                >{{ assetType.code }}</span
                            >
                            <span
                                class="inline-flex items-center gap-1 rounded-full bg-p-sky px-2 py-0.5 font-semibold text-p-sky-ink tabular-nums"
                                :title="`${assetType.assets_count} activos`"
                            >
                                <Laptop class="size-3" aria-hidden="true" />
                                {{ assetType.assets_count }}
                            </span>
                            <StatusBadge
                                v-if="!assetType.active"
                                label="Inactivo"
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
                            :aria-label="`Opciones de ${assetType.name}`"
                        >
                            <MoreHorizontal class="size-5" />
                        </Button>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent align="end">
                        <DropdownMenuItem @click="openEdit(assetType)">
                            <Pencil class="size-4" />
                            Editar
                        </DropdownMenuItem>
                        <DropdownMenuItem @click="toggleActive(assetType)">
                            <Power class="size-4" />
                            {{ assetType.active ? 'Desactivar' : 'Activar' }}
                        </DropdownMenuItem>
                        <DropdownMenuItem
                            class="text-destructive focus:text-destructive"
                            @click="confirmDelete = assetType"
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
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle class="flex items-center gap-3">
                    <IconTile :icon="Shapes" tone="lilac" size="sm" />
                    {{ editing ? 'Editar tipo' : 'Nuevo tipo' }}
                </DialogTitle>
            </DialogHeader>

            <form class="space-y-4" @submit.prevent="submit">
                <div class="grid gap-4 sm:grid-cols-[minmax(0,1fr)_7.5rem]">
                    <div class="grid gap-2">
                        <Label for="type-name">Nombre</Label>
                        <Input
                            id="type-name"
                            v-model="form.name"
                            autofocus
                            placeholder="Ej. Laptop"
                            class="h-11"
                        />
                        <InputError :message="form.errors.name" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="type-code">Código</Label>
                        <Input
                            id="type-code"
                            v-model="form.code"
                            maxlength="10"
                            class="h-11 uppercase"
                            placeholder="Ej. LAP"
                        />
                        <InputError :message="form.errors.code" />
                    </div>
                </div>
                <div class="grid gap-2">
                    <Label class="flex items-center gap-1.5">
                        Perfil de responsiva
                        <HelpTip
                            text="Define el título de la responsiva de este tipo (p. ej. «Responsiva de dispositivo móvil»)."
                        />
                    </Label>
                    <Select v-model="form.responsibility_profile">
                        <SelectTrigger class="h-11 w-full">
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem
                                v-for="profile in responsibilityProfileOptions"
                                :key="profile.value"
                                :value="profile.value"
                            >
                                {{ profile.label }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    <InputError :message="form.errors.responsibility_profile" />
                </div>

                <label
                    class="flex min-h-11 items-center justify-between gap-3 rounded-xl border border-border p-3"
                >
                    <span class="flex items-center gap-1.5 text-sm font-medium">
                        Activo
                        <HelpTip
                            text="Los tipos inactivos no aparecen en formularios nuevos."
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
                        {{ editing ? 'Guardar cambios' : 'Crear tipo' }}
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>

    <ConfirmDialog
        :open="!!confirmDelete"
        title="¿Eliminar este tipo de activo?"
        description="No se puede deshacer. No se elimina si tiene activos."
        confirm-text="Eliminar"
        destructive
        :loading="deleting"
        @update:open="(value) => !value && (confirmDelete = null)"
        @confirm="destroy"
    />
</template>
