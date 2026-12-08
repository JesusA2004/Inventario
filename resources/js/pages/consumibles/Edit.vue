<script setup lang="ts">
import { Head, setLayoutProps, useForm } from '@inertiajs/vue3';
import ConsumibleForm from '@/components/consumibles/ConsumibleForm.vue';
import PageHeader from '@/components/PageHeader.vue';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import type {
    ConsumibleFormData,
    ConsumibleFormOptions,
} from '@/types/consumibles';

const props = defineProps<{
    consumible: {
        public_id: string;
        company_id: number;
        sku: string;
        nombre: string;
        descripcion: string | null;
        categoria: string | null;
        unidad: string;
        marca: string | null;
        stock_minimo: number;
        stock_maximo: number | null;
        activo: boolean;
        needs_label: boolean;
        tiene_movimientos: boolean;
    };
    formOptions: ConsumibleFormOptions;
}>();

setLayoutProps({
    breadcrumbs: [
        { title: 'Consumibles', href: '/consumibles' },
        {
            title: props.consumible.sku,
            href: `/consumibles/${props.consumible.public_id}`,
        },
        {
            title: 'Editar',
            href: `/consumibles/${props.consumible.public_id}/editar`,
        },
    ],
});

const form = useForm<ConsumibleFormData>({
    company_id: props.consumible.company_id,
    sku: props.consumible.sku,
    nombre: props.consumible.nombre,
    descripcion: props.consumible.descripcion ?? '',
    categoria: props.consumible.categoria ?? '',
    unidad: props.consumible.unidad,
    marca: props.consumible.marca ?? '',
    stock_minimo: props.consumible.stock_minimo,
    stock_maximo: props.consumible.stock_maximo ?? '',
    activo: props.consumible.activo,
    needs_label: props.consumible.needs_label,
});

function submit() {
    form.put(`/consumibles/${props.consumible.public_id}`);
}
</script>

<template>
    <Head :title="`Editar ${consumible.sku}`" />

    <form class="flex w-full flex-col gap-6 pb-24" @submit.prevent="submit">
        <PageHeader
            :title="`Editar ${consumible.sku}`"
            :description="consumible.nombre"
        />

        <ConsumibleForm
            :form="form"
            :form-options="formOptions"
            mode="edit"
            :company-locked="consumible.tiene_movimientos"
        />

        <p class="text-xs text-muted-foreground">
            Las existencias no se editan aquí: usa entradas, salidas o ajustes
            desde la ficha del consumible para que quede registro en el kárdex.
        </p>

        <div
            class="sticky bottom-0 -mx-4 flex justify-end gap-2 border-t border-border bg-background/95 px-4 py-3 backdrop-blur sm:mx-0 sm:rounded-t-xl sm:border sm:px-6"
        >
            <Button type="submit" :disabled="form.processing">
                <Spinner v-if="form.processing" class="mr-1" />
                Guardar cambios
            </Button>
        </div>
    </form>
</template>
