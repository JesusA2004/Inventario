<script setup lang="ts">
import { nextTick } from 'vue';
import {
    AlertDialog,
    AlertDialogCancel,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogFooter,
    AlertDialogHeader,
    AlertDialogTitle,
} from '@/components/ui/alert-dialog';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';

withDefaults(
    defineProps<{
        open: boolean;
        title: string;
        description?: string;
        confirmText?: string;
        cancelText?: string;
        destructive?: boolean;
        loading?: boolean;
    }>(),
    {
        confirmText: 'Confirmar',
        cancelText: 'Cancelar',
        destructive: false,
        loading: false,
    },
);

const emit = defineEmits<{
    'update:open': [value: boolean];
    confirm: [];
}>();

/*
 * Botón propio en vez de AlertDialogAction: aquél cierra el diálogo antes de
 * avisar, y quien guarda "qué se va a borrar" en el mismo estado que abre el
 * diálogo lo perdía (el borrado no llegaba a enviarse). Primero se confirma
 * y después se cierra.
 */
async function onConfirm() {
    emit('confirm');
    await nextTick();
    emit('update:open', false);
}
</script>

<template>
    <AlertDialog
        :open="open"
        @update:open="(value) => emit('update:open', value)"
    >
        <AlertDialogContent>
            <AlertDialogHeader>
                <AlertDialogTitle>{{ title }}</AlertDialogTitle>
                <AlertDialogDescription v-if="description">{{
                    description
                }}</AlertDialogDescription>
            </AlertDialogHeader>
            <AlertDialogFooter>
                <AlertDialogCancel :disabled="loading">{{
                    cancelText
                }}</AlertDialogCancel>
                <Button
                    :class="
                        destructive
                            ? 'bg-destructive text-destructive-foreground hover:bg-[color-mix(in_oklab,var(--destructive)_90%,black)] focus-visible:ring-destructive/25'
                            : ''
                    "
                    :disabled="loading"
                    @click="onConfirm"
                >
                    <Spinner v-if="loading" />
                    {{ confirmText }}
                </Button>
            </AlertDialogFooter>
        </AlertDialogContent>
    </AlertDialog>
</template>
