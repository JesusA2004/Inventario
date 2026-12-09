<script setup lang="ts">
import { Lock, Pencil, Trash2 } from '@lucide/vue';
import { Button } from '@/components/ui/button';

/**
 * Pie de cada tarjeta de Organización. Lo propio muestra Editar y Eliminar a
 * la vista, con su nombre (nada escondido en un menú). Lo que viene de People
 * dice por qué no se puede tocar. El servidor vuelve a comprobar ambas cosas.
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
    <div
        v-if="fromPeople || canManage"
        class="mt-auto flex min-h-11 items-center justify-between gap-2 border-t border-border bg-muted/40 px-3 py-1.5"
    >
        <template v-if="fromPeople">
            <span
                class="flex items-center gap-1.5 py-1.5 text-xs text-muted-foreground"
            >
                <Lock class="size-3.5 shrink-0" stroke-width="1.75" />
                Viene de People · se cambia allá
            </span>
        </template>
        <template v-else>
            <span class="text-xs text-ink-3">Creado en Inventario</span>
            <span class="flex items-center gap-1">
                <Button
                    variant="ghost"
                    size="sm"
                    class="text-foreground"
                    :aria-label="`Editar ${name}`"
                    @click="emit('edit')"
                >
                    <Pencil stroke-width="1.75" />
                    Editar
                </Button>
                <Button
                    variant="ghost"
                    size="sm"
                    class="text-destructive hover:bg-destructive/10 hover:text-destructive"
                    :aria-label="`Eliminar ${name}`"
                    @click="emit('delete')"
                >
                    <Trash2 stroke-width="1.75" />
                    Eliminar
                </Button>
            </span>
        </template>
    </div>
</template>
