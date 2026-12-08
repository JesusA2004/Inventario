<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { watch } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import type { Mantenimiento } from '@/types/mantenimiento';

const props = defineProps<{ mantenimiento: Mantenimiento | null }>();

const open = defineModel<boolean>('open', { default: false });

const form = useForm({ motivo: '' });

watch(open, (value) => {
    if (value) {
        form.reset();
        form.clearErrors();
    }
});

function submit() {
    if (!props.mantenimiento) {
        return;
    }

    form.post(`/mantenimientos/${props.mantenimiento.id}/cancelar`, {
        preserveScroll: true,
        onSuccess: () => (open.value = false),
    });
}
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>¿Cancelar este mantenimiento?</DialogTitle>
                <DialogDescription>
                    Si ya estaba en proceso, el activo recupera el estatus que
                    tenía antes de iniciarlo.
                </DialogDescription>
            </DialogHeader>
            <form class="grid gap-4" @submit.prevent="submit">
                <div class="grid gap-2">
                    <Label for="cancelar-motivo">Motivo</Label>
                    <Textarea
                        id="cancelar-motivo"
                        v-model="form.motivo"
                        rows="3"
                        placeholder="Ej. El proveedor reprogramó la visita"
                    />
                    <InputError :message="form.errors.motivo" />
                    <InputError
                        :message="
                            (form.errors as Record<string, string | undefined>)
                                .estado
                        "
                    />
                </div>
                <DialogFooter>
                    <Button
                        type="button"
                        variant="outline"
                        @click="open = false"
                    >
                        Volver
                    </Button>
                    <Button
                        type="submit"
                        variant="destructive"
                        :disabled="form.processing || form.motivo.length < 5"
                    >
                        <Spinner v-if="form.processing" class="mr-1" />
                        Cancelar mantenimiento
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
