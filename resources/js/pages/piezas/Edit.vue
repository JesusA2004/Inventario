<script setup lang="ts">
import { Head, setLayoutProps, useForm } from '@inertiajs/vue3';
import PageHeader from '@/components/PageHeader.vue';
import PartForm from '@/components/parts/PartForm.vue';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import type { PartFormData, PartFormOptions } from '@/types/parts';

type Part = {
    id: number;
    public_id: string;
    internal_code: string;
    name: string;
    company_id: number | null;
    branch_id: number | null;
    related_asset_id: number | null;
    relatedAsset?: {
        id: number;
        public_id: string;
        internal_code: string;
        name: string;
    } | null;
    brand_id: number | null;
    serial_number: string | null;
    part_number: string | null;
    status: string;
    in_inventory: boolean;
    quantity: number;
    specifications: string | null;
    assembled: boolean;
    notes: string | null;
    purchase_date: string | null;
    responsible_id: number | null;
    invoice_url: string | null;
    needs_label: boolean;
};

const props = defineProps<{
    part: Part;
    formOptions: PartFormOptions;
}>();

setLayoutProps({
    breadcrumbs: [
        { title: 'Piezas y refacciones', href: '/piezas' },
        {
            title: 'Editar pieza',
            href: `/piezas/${props.part.public_id}/editar`,
        },
    ],
});

const form = useForm<PartFormData>({
    company_id: props.part.company_id ?? '',
    branch_id: props.part.branch_id ?? '',
    related_asset_id: props.part.related_asset_id ?? '',
    internal_code: props.part.internal_code,
    name: props.part.name,
    brand_id: props.part.brand_id ?? '',
    serial_number: props.part.serial_number ?? '',
    part_number: props.part.part_number ?? '',
    status: props.part.status,
    in_inventory: props.part.in_inventory,
    quantity: props.part.quantity,
    specifications: props.part.specifications ?? '',
    assembled: props.part.assembled,
    notes: props.part.notes ?? '',
    purchase_date: props.part.purchase_date,
    responsible_id: props.part.responsible_id ?? '',
    invoice_url: props.part.invoice_url ?? '',
    needs_label: props.part.needs_label,
});

function submit() {
    form.put(`/piezas/${props.part.public_id}`);
}
</script>

<template>
    <Head :title="`Editar ${part.internal_code}`" />

    <div class="flex w-full flex-col gap-4 pb-16 md:gap-5 md:pb-0">
        <PageHeader :title="part.name" :description="part.internal_code" />
        <PartForm
            :form="form"
            :form-options="formOptions"
            :initial-related-asset="part.relatedAsset"
        />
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
            Guardar cambios
        </Button>
    </div>
</template>
