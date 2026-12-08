<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { toast } from 'vue-sonner';
import AssetForm from '@/components/assets/AssetForm.vue';
import {
    discardPendingPhotos,
    stashPendingPhotos,
} from '@/components/assets/photos/pendingPhotos';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { useCan } from '@/composables/useCan';
import { financialDefaults } from '@/types/asset-financials';
import type {
    AssetFormDataWithFinancials,
    AssetFormOptionsWithFinancials,
} from '@/types/asset-financials';

const props = defineProps<{
    formOptions: AssetFormOptionsWithFinancials;
    prefill: {
        company_id?: string;
        branch_id?: string;
        department_id?: string;
    };
    canOverrideGrantor: boolean;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Activos', href: '/activos' },
            { title: 'Nuevo activo', href: '/activos/crear' },
        ],
    },
});

/** Fotos que el alta acepta en la misma petición (AssetRequest: photos max 6). */
const INLINE_PHOTO_MAX = 6;

const { can } = useCan();

const today = new Date().toISOString().slice(0, 10);

const form = useForm<AssetFormDataWithFinancials>({
    company_id: props.prefill.company_id ?? '',
    branch_id: props.prefill.branch_id ?? '',
    department_id: props.prefill.department_id ?? '',
    asset_type_id: '',
    name: '',
    brand_id: '',
    model: '',
    serial_number: '',
    internal_code: '',
    status: 'activo',
    in_inventory: true,
    current_responsible_id: '',
    delivered_by_responsible_id: '',
    components: '',
    specifications: '',
    notes: '',
    invoice_url: '',
    invoice_file: null,
    photos: [],
    purchase_date: null,
    acquired_at: today,
    last_reviewed_at: null,
    ...financialDefaults(),
    // Las responsivas ahora se hacen en People: el alta ya no genera una.
    generate_responsibility: false,
    grantor_name: '',
    grantor_position: '',
    grantor_email: '',
});

/**
 * "Guardar": el activo se crea sin fotos y las fotos se suben desde su
 * ficha con avance por foto (ver usePhotoUploads). "Guardar y otro" no
 * pasa por la ficha, así que ahí las fotos viajan en la misma petición
 * (ya comprimidas en el teléfono). Lo mismo si quien da de alta no puede
 * editar activos, porque la subida desde la ficha pide ese permiso.
 */
function submit(createAnother: boolean) {
    const photos = [...form.photos];
    const inline = createAnother || !can('editar-activos');

    if (inline && photos.length > INLINE_PHOTO_MAX) {
        toast.error(
            createAnother
                ? `Con "Guardar y otro" caben ${INLINE_PHOTO_MAX} fotos. Usa "Guardar" para subir las ${photos.length}.`
                : `Puedes subir hasta ${INLINE_PHOTO_MAX} fotos al dar de alta.`,
        );

        return;
    }

    form.transform((data) => ({
        ...data,
        photos: inline ? data.photos : [],
        create_another: createAnother,
    })).post('/activos', {
        forceFormData: true,
        onBefore: () => {
            if (!inline) {
                stashPendingPhotos(photos);
            }
        },
        onError: () => discardPendingPhotos(),
        onSuccess: () => {
            if (createAnother) {
                form.photos = [];
            }
        },
    });
}
</script>

<template>
    <Head title="Nuevo activo" />

    <div class="mx-auto flex w-full max-w-4xl flex-col gap-5 pb-20 md:pb-0">
        <h1
            class="text-2xl font-semibold tracking-[-0.03em] text-foreground sm:text-3xl"
        >
            Nuevo activo
        </h1>

        <AssetForm
            :form="form"
            :form-options="formOptions"
            mode="create"
            :can-override-grantor="canOverrideGrantor"
        />

        <div
            class="fixed inset-x-3 bottom-[calc(88px+env(safe-area-inset-bottom))] z-30 flex items-center gap-2 rounded-2xl border border-border bg-card/95 p-2 shadow-[0_12px_40px_-12px_rgb(15_27_51/0.3)] backdrop-blur md:static md:inset-auto md:justify-end md:border-0 md:bg-transparent md:p-0 md:shadow-none md:backdrop-blur-none"
        >
            <Button
                type="button"
                variant="ghost"
                class="h-11 rounded-xl px-4"
                :disabled="form.processing"
                @click="submit(true)"
            >
                Guardar y otro
            </Button>
            <Button
                type="button"
                class="h-11 flex-1 rounded-xl text-[15px] sm:ml-auto sm:flex-none sm:px-8"
                :disabled="form.processing"
                @click="submit(false)"
            >
                <Spinner v-if="form.processing" />
                Guardar
            </Button>
        </div>
    </div>
</template>
