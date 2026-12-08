<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import Combobox from '@/components/Combobox.vue';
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
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';

const props = defineProps<{
    assetPublicId: string;
    currentResponsibleId: number | null;
    responsiblePeople: { id: number; full_name: string }[];
    documentSettings?: {
        default_grantor_name: string | null;
        default_grantor_position: string | null;
        auto_generate_on_assignment: boolean;
    };
    canOverrideGrantor?: boolean;
}>();

const open = defineModel<boolean>('open', { default: false });

const dialogTitle = computed(() =>
    props.currentResponsibleId ? 'Cambiar responsable' : 'Asignar responsable',
);

const form = useForm({
    current_responsible_id:
        props.currentResponsibleId ?? ('' as number | string),
    comment: '',
    delivery_date: new Date().toISOString().slice(0, 10),
    // Las responsivas ahora se hacen en People: asignar desde aquí ya no
    // genera una.
    generate_responsibility: false,
    grantor_name: '',
    grantor_position: '',
    grantor_email: '',
});

function submit() {
    form.post(`/activos/${props.assetPublicId}/cambiar-responsable`, {
        preserveScroll: true,
        onSuccess: () => (open.value = false),
    });
}
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>{{ dialogTitle }}</DialogTitle>
                <DialogDescription
                    >Se guardará en el historial del activo.</DialogDescription
                >
            </DialogHeader>

            <form class="space-y-4" @submit.prevent="submit">
                <div class="grid gap-2">
                    <Label>Nuevo responsable</Label>
                    <Combobox
                        v-model="form.current_responsible_id"
                        :options="
                            responsiblePeople.map((r) => ({
                                value: r.id,
                                label: r.full_name,
                            }))
                        "
                        placeholder="Sin asignar (almacenado)"
                    />
                    <InputError :message="form.errors.current_responsible_id" />
                </div>

                <div class="grid gap-2 sm:grid-cols-2 sm:gap-3">
                    <div class="grid gap-2">
                        <Label for="delivery-date">Fecha de entrega</Label>
                        <Input
                            id="delivery-date"
                            v-model="form.delivery_date"
                            type="date"
                        />
                    </div>
                </div>

                <div class="grid gap-2">
                    <Label for="responsible-comment"
                        >Observaciones (opcional)</Label
                    >
                    <Textarea
                        id="responsible-comment"
                        v-model="form.comment"
                        rows="2"
                    />
                    <InputError :message="form.errors.comment" />
                </div>

                <DialogFooter>
                    <Button
                        type="submit"
                        class="h-11 rounded-xl px-6"
                        :disabled="form.processing"
                    >
                        <Spinner v-if="form.processing" />
                        Guardar
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
