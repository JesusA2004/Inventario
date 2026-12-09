<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import PageHeader from '@/components/PageHeader.vue';
import PartForm from '@/components/parts/PartForm.vue';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import type { PartFormData, PartFormOptions } from '@/types/parts';

defineProps<{
    formOptions: PartFormOptions;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Piezas y refacciones', href: '/piezas' },
            { title: 'Nueva pieza', href: '/piezas/crear' },
        ],
    },
});

const form = useForm<PartFormData>({
    company_id: '',
    branch_id: '',
    related_asset_id: '',
    internal_code: '',
    name: '',
    brand_id: '',
    serial_number: '',
    part_number: '',
    status: 'funcional',
    in_inventory: true,
    quantity: 1,
    specifications: '',
    assembled: false,
    notes: '',
    purchase_date: null,
    responsible_id: '',
    invoice_url: '',
    needs_label: false,
});

function submit() {
    form.post('/piezas');
}
</script>

<template>
    <Head title="Nueva pieza" />

    <div class="flex w-full flex-col gap-4 pb-16 md:gap-5 md:pb-0">
        <PageHeader title="Nueva pieza" description="Pieza o refacción" />
        <PartForm :form="form" :form-options="formOptions" />
    </div>

    <div
        class="context-bar flex items-center gap-2 md:static md:z-auto md:mt-5 md:justify-end md:border-0 md:bg-transparent md:p-0"
    >
        <Button
            type="button"
            class="h-11 flex-1 text-[15px] md:h-9 md:flex-none md:px-6 md:text-sm"
            :disabled="form.processing"
            @click="submit"
        >
            <Spinner v-if="form.processing" />
            Guardar pieza
        </Button>
    </div>
</template>
