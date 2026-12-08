<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import ConsumibleForm from '@/components/consumibles/ConsumibleForm.vue';
import PageHeader from '@/components/PageHeader.vue';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import type {
    ConsumibleFormData,
    ConsumibleFormOptions,
} from '@/types/consumibles';

const props = defineProps<{
    formOptions: ConsumibleFormOptions;
    prefill: { company_id?: string };
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Consumibles', href: '/consumibles' },
            { title: 'Nuevo consumible', href: '/consumibles/crear' },
        ],
    },
});

const form = useForm<ConsumibleFormData>({
    company_id: props.prefill.company_id
        ? Number(props.prefill.company_id)
        : props.formOptions.companies.length === 1
          ? props.formOptions.companies[0].id
          : '',
    sku: '',
    nombre: '',
    descripcion: '',
    categoria: '',
    unidad: 'pieza',
    marca: '',
    stock_minimo: 0,
    stock_maximo: '',
    activo: true,
    needs_label: false,
    existencia_inicial: '',
    almacen_inicial_id: '',
    costo_inicial: '',
});

function submit() {
    form.post('/consumibles');
}
</script>

<template>
    <Head title="Nuevo consumible" />

    <form class="flex w-full flex-col gap-6 pb-24" @submit.prevent="submit">
        <PageHeader
            title="Nuevo consumible"
            description="Producto que se controla por cantidad, no por pieza individual"
            help-text="Usa consumibles para artículos que se gastan o se entregan por cantidad (hojas, tóner, cables). Un equipo con número de serie que se asigna a una persona se registra como activo."
        />

        <ConsumibleForm
            :form="form"
            :form-options="formOptions"
            mode="create"
        />

        <div
            class="sticky bottom-0 -mx-4 flex justify-end gap-2 border-t border-border bg-background/95 px-4 py-3 backdrop-blur sm:mx-0 sm:rounded-t-xl sm:border sm:px-6"
        >
            <Button type="submit" :disabled="form.processing">
                <Spinner v-if="form.processing" class="mr-1" />
                Guardar consumible
            </Button>
        </div>
    </form>
</template>
