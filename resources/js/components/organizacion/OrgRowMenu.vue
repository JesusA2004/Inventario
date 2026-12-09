<script setup lang="ts">
import { MoreHorizontal, Pencil, Trash2 } from '@lucide/vue';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';

/**
 * Esquina de cada fila de Organización: lo que viene de People lleva una
 * etiqueta discreta y nada más; lo propio, el menú de acciones (si hay
 * permiso). El servidor vuelve a comprobar ambas cosas.
 */
defineProps<{
    fromPeople: boolean;
    canManage: boolean;
    /** Nombre del registro, para lectores de pantalla. */
    name: string;
}>();

const emit = defineEmits<{
    edit: [];
    delete: [];
}>();
</script>

<template>
    <span
        v-if="fromPeople"
        class="shrink-0 rounded-md border border-border px-1.5 py-0.5 text-[11px] leading-none font-medium text-ink-3"
        title="Viene de People. Se cambia en People."
    >
        People
    </span>
    <DropdownMenu v-else-if="canManage">
        <DropdownMenuTrigger as-child>
            <button
                type="button"
                class="-mr-2 grid size-9 shrink-0 place-items-center rounded-md text-ink-3 transition-colors duration-(--dur-micro) outline-none hover:bg-accent hover:text-foreground focus-visible:ring-[3px] focus-visible:ring-ring/25 data-[state=open]:bg-accent data-[state=open]:text-foreground pointer-coarse:size-11"
                :aria-label="`Acciones de ${name}`"
            >
                <MoreHorizontal
                    class="size-[18px]"
                    stroke-width="1.75"
                    aria-hidden="true"
                />
            </button>
        </DropdownMenuTrigger>
        <DropdownMenuContent align="end" class="min-w-40">
            <DropdownMenuItem @select="emit('edit')">
                <Pencil stroke-width="1.75" />
                Editar
            </DropdownMenuItem>
            <DropdownMenuItem variant="destructive" @select="emit('delete')">
                <Trash2 stroke-width="1.75" />
                Eliminar
            </DropdownMenuItem>
        </DropdownMenuContent>
    </DropdownMenu>
</template>
