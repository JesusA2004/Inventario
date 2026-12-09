<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import {
    KeyRound,
    MoreHorizontal,
    Pencil,
    Plus,
    Power,
    ShieldCheck,
    UserRound,
} from '@lucide/vue';
import { ref } from 'vue';
import EmptyState from '@/components/EmptyState.vue';
import FilterBar from '@/components/FilterBar.vue';
import IconTile from '@/components/IconTile.vue';
import InputError from '@/components/InputError.vue';
import PageHeader from '@/components/PageHeader.vue';
import Pager from '@/components/Pager.vue';
import PersonAvatar from '@/components/PersonAvatar.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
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
import { toneClasses } from '@/lib/tones';
import type { Tone } from '@/lib/tones';
import { cn } from '@/lib/utils';
import type { Paginated } from '@/types/assets';

type UserRow = {
    id: number;
    name: string;
    email: string;
    is_active: boolean;
    email_verified_at: string | null;
    roles: string[];
};

const props = defineProps<{
    users: Paginated<UserRow>;
    filters: { q?: string };
    roles: string[];
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'Usuarios', href: '/usuarios' }] },
});

const search = ref(props.filters.q ?? '');

function applySearch(value: string) {
    search.value = value;
    router.get(
        '/usuarios',
        { q: value || undefined },
        { preserveState: true, replace: true },
    );
}

const roleLabels: Record<string, string> = {
    superadministrador: 'Superadministrador',
    sistemas: 'Sistemas',
    auditor: 'Auditor',
    consulta: 'Consulta',
};

const roleTones: Record<string, Tone> = {
    superadministrador: 'lilac',
    sistemas: 'sky',
    auditor: 'peach',
    consulta: 'mint',
};

function roleTone(role: string | undefined): Tone {
    return (role && roleTones[role]) || 'slate';
}

const dialogOpen = ref(false);
const editing = ref<UserRow | null>(null);
const form = useForm({ name: '', email: '', role: 'consulta' });

function openCreate() {
    editing.value = null;
    form.reset();
    form.clearErrors();
    dialogOpen.value = true;
}

function openEdit(user: UserRow) {
    editing.value = user;
    form.name = user.name;
    form.email = user.email;
    form.role = user.roles[0] ?? 'consulta';
    form.clearErrors();
    dialogOpen.value = true;
}

function submit() {
    const options = {
        preserveScroll: true,
        onSuccess: () => (dialogOpen.value = false),
    };

    if (editing.value) {
        form.put(`/usuarios/${editing.value.id}`, options);
    } else {
        form.post('/usuarios', options);
    }
}

function toggleActive(user: UserRow) {
    router.post(`/usuarios/${user.id}/estado`, {}, { preserveScroll: true });
}

function resetPassword(user: UserRow) {
    router.post(
        `/usuarios/${user.id}/restablecer-contrasena`,
        {},
        { preserveScroll: true },
    );
}
</script>

<template>
    <Head title="Usuarios" />

    <div class="flex w-full flex-col gap-5 md:gap-6">
        <PageHeader title="Usuarios" :count="users.total">
            <template #actions>
                <Button class="h-11 rounded-xl px-5" @click="openCreate">
                    <Plus class="size-4" />
                    Nuevo usuario
                </Button>
            </template>
        </PageHeader>

        <FilterBar
            :search="search"
            search-placeholder="Buscar por nombre o correo..."
            @update:search="applySearch"
        />

        <EmptyState
            v-if="users.data.length === 0"
            :title="search ? 'Sin resultados' : 'Aún no hay usuarios'"
        >
            <template v-if="!search" #action>
                <Button @click="openCreate">
                    <Plus class="size-4" />
                    Nuevo usuario
                </Button>
            </template>
        </EmptyState>

        <template v-else>
            <ul
                class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4"
            >
                <li
                    v-for="user in users.data"
                    :key="user.id"
                    :class="
                        cn(
                            'lift flex items-center gap-3 rounded-2xl border border-border bg-card p-4 shadow-[var(--shadow-soft)]',
                            !user.is_active && 'opacity-70',
                        )
                    "
                >
                    <button
                        type="button"
                        class="flex min-w-0 flex-1 items-center gap-3 rounded-xl text-left outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50"
                        @click="openEdit(user)"
                    >
                        <PersonAvatar
                            :name="user.name"
                            :muted="!user.is_active"
                            size="lg"
                        />
                        <span class="min-w-0 flex-1">
                            <span
                                class="block truncate font-semibold text-foreground"
                            >
                                {{ user.name }}
                            </span>
                            <span
                                class="block truncate text-sm text-muted-foreground"
                            >
                                {{ user.email }}
                            </span>
                            <span class="mt-1.5 flex flex-wrap gap-1.5">
                                <span
                                    class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-xs font-semibold"
                                    :class="
                                        toneClasses[roleTone(user.roles[0])]
                                    "
                                >
                                    <ShieldCheck
                                        class="size-3"
                                        aria-hidden="true"
                                    />
                                    {{
                                        roleLabels[user.roles[0]] ??
                                        user.roles[0] ??
                                        'Sin rol'
                                    }}
                                </span>
                                <StatusBadge
                                    v-if="!user.is_active"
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
                                :aria-label="`Opciones de ${user.name}`"
                            >
                                <MoreHorizontal class="size-5" />
                            </Button>
                        </DropdownMenuTrigger>
                        <DropdownMenuContent align="end">
                            <DropdownMenuItem @click="openEdit(user)">
                                <Pencil class="size-4" />
                                Editar
                            </DropdownMenuItem>
                            <DropdownMenuItem @click="resetPassword(user)">
                                <KeyRound class="size-4" />
                                Restablecer contraseña
                            </DropdownMenuItem>
                            <DropdownMenuItem @click="toggleActive(user)">
                                <Power class="size-4" />
                                {{ user.is_active ? 'Desactivar' : 'Activar' }}
                            </DropdownMenuItem>
                        </DropdownMenuContent>
                    </DropdownMenu>
                </li>
            </ul>
            <Pager :links="users.links" />
        </template>
    </div>

    <Dialog v-model:open="dialogOpen">
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle class="flex items-center gap-3">
                    <IconTile :icon="UserRound" tone="sky" size="sm" />
                    {{ editing ? 'Editar usuario' : 'Nuevo usuario' }}
                </DialogTitle>
                <DialogDescription v-if="!editing"
                    >La contraseña temporal se muestra una sola
                    vez.</DialogDescription
                >
            </DialogHeader>
            <form class="space-y-4" @submit.prevent="submit">
                <div class="grid gap-2">
                    <Label for="user-name">Nombre</Label>
                    <Input
                        id="user-name"
                        v-model="form.name"
                        autofocus
                        class="h-11"
                    />
                    <InputError :message="form.errors.name" />
                </div>
                <div class="grid gap-2">
                    <Label for="user-email">Correo</Label>
                    <Input
                        id="user-email"
                        v-model="form.email"
                        type="email"
                        class="h-11"
                    />
                    <InputError :message="form.errors.email" />
                </div>
                <div class="grid gap-2">
                    <Label>Rol</Label>
                    <Select v-model="form.role">
                        <SelectTrigger class="h-11 w-full"
                            ><SelectValue
                        /></SelectTrigger>
                        <SelectContent>
                            <SelectItem
                                v-for="role in roles"
                                :key="role"
                                :value="role"
                                >{{ roleLabels[role] ?? role }}</SelectItem
                            >
                        </SelectContent>
                    </Select>
                    <InputError :message="form.errors.role" />
                </div>
                <DialogFooter>
                    <Button
                        type="submit"
                        class="h-11"
                        :disabled="form.processing"
                    >
                        <Spinner v-if="form.processing" class="mr-1" />
                        {{ editing ? 'Guardar cambios' : 'Crear usuario' }}
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
