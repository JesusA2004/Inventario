<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import {
    Crown,
    Eye,
    PencilLine,
    SearchCheck,
    ShieldCheck,
    Sparkles,
    UsersRound,
    Wrench,
} from '@lucide/vue';
import type { LucideIcon } from '@lucide/vue';
import IconTile from '@/components/IconTile.vue';
import PageHeader from '@/components/PageHeader.vue';
import type { Tone } from '@/lib/tones';

type Role = {
    name: string;
    label: string;
    permissions: string[];
    users_count: number;
};

defineProps<{
    roles: Role[];
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'Roles y permisos', href: '/roles' }] },
});

const roleIcons: Record<string, LucideIcon> = {
    superadministrador: Crown,
    sistemas: Wrench,
    auditor: SearchCheck,
    consulta: Eye,
};

const roleTones: Record<string, Tone> = {
    superadministrador: 'slate',
    sistemas: 'slate',
    auditor: 'slate',
    consulta: 'slate',
};

const permissionLabels: Record<string, string> = {
    'ver-activos': 'Ver activos',
    'crear-activos': 'Crear activos',
    'editar-activos': 'Editar activos',
    'dar-de-baja-activos': 'Dar de baja activos',
    'ver-piezas': 'Ver piezas',
    'gestionar-piezas': 'Gestionar piezas',
    'ver-prestamos': 'Ver préstamos',
    'gestionar-prestamos': 'Gestionar préstamos',
    'ver-auditorias': 'Ver auditorías',
    'gestionar-auditorias': 'Gestionar auditorías',
    'ver-reportes': 'Ver reportes',
    'ver-catalogos': 'Ver catálogos',
    'gestionar-catalogos': 'Gestionar catálogos',
    'gestionar-usuarios': 'Gestionar usuarios',
    'gestionar-configuracion': 'Gestionar configuración',
};
</script>

<template>
    <Head title="Roles y permisos" />

    <div class="flex w-full flex-col gap-4 lg:gap-5">
        <PageHeader title="Roles y permisos" :count="roles.length" />

        <div class="grid gap-4 md:grid-cols-2 2xl:grid-cols-4">
            <article
                v-for="role in roles"
                :key="role.name"
                class="lift flex flex-col gap-4 rounded-xl border border-border bg-card p-5 shadow-[var(--shadow-soft)]"
            >
                <header class="flex items-center gap-3">
                    <IconTile
                        :icon="roleIcons[role.name] ?? ShieldCheck"
                        :tone="roleTones[role.name] ?? 'slate'"
                        size="lg"
                    />
                    <div class="min-w-0 flex-1">
                        <h2 class="truncate font-semibold text-foreground">
                            {{ role.label }}
                        </h2>
                        <p
                            class="flex items-center gap-1 text-sm text-muted-foreground tabular-nums"
                        >
                            <UsersRound class="size-3.5" aria-hidden="true" />
                            {{ role.users_count }}
                            {{
                                role.users_count === 1 ? 'usuario' : 'usuarios'
                            }}
                        </p>
                    </div>
                </header>
                <p
                    v-if="role.name === 'superadministrador'"
                    class="flex items-center gap-2 rounded-xl bg-muted px-3 py-2.5 text-sm font-medium text-muted-foreground"
                >
                    <Sparkles class="size-4" aria-hidden="true" />
                    Acceso total
                </p>
                <ul v-else class="flex flex-wrap gap-1.5">
                    <li
                        v-for="permission in role.permissions"
                        :key="permission"
                        class="inline-flex items-center gap-1 rounded-md px-2 py-0.5 text-xs font-medium"
                        :class="
                            permission.startsWith('ver-')
                                ? 'bg-muted text-muted-foreground'
                                : 'border border-border bg-card text-foreground'
                        "
                    >
                        <component
                            :is="
                                permission.startsWith('ver-') ? Eye : PencilLine
                            "
                            class="size-3"
                            aria-hidden="true"
                        />
                        {{ permissionLabels[permission] ?? permission }}
                    </li>
                </ul>
            </article>
        </div>
    </div>
</template>
