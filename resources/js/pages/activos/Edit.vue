<script setup lang="ts">
import { Head, router, setLayoutProps, useForm } from '@inertiajs/vue3';
import { FileText, Images, Trash2 } from '@lucide/vue';
import { computed, ref } from 'vue';
import AssetForm from '@/components/assets/AssetForm.vue';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import IconTile from '@/components/IconTile.vue';
import PageHeader from '@/components/PageHeader.vue';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { financialDefaults } from '@/types/asset-financials';
import type {
    AssetFinancialFields,
    AssetFormDataWithFinancials,
    AssetFormOptionsWithFinancials,
} from '@/types/asset-financials';

type AssetFile = {
    id: number;
    type: string;
    original_name: string;
    mime: string | null;
    url: string;
};

type Asset = {
    id: number;
    public_id: string;
    internal_code: string;
    name: string;
    company_id: number;
    branch_id: number;
    department_id: number | null;
    asset_type_id: number;
    brand_id: number | null;
    model: string | null;
    serial_number: string | null;
    status: string;
    in_inventory: boolean;
    current_responsible_id: number | null;
    delivered_by_responsible_id: number | null;
    components: string | null;
    specifications: string | null;
    notes: string | null;
    invoice_url: string | null;
    purchase_date: string | null;
    acquired_at: string | null;
    last_reviewed_at: string | null;
    files: AssetFile[];
} & Partial<Record<keyof AssetFinancialFields, unknown>>;

const props = defineProps<{
    asset: Asset;
    formOptions: AssetFormOptionsWithFinancials;
}>();

setLayoutProps({
    breadcrumbs: [
        { title: 'Activos', href: '/activos' },
        {
            title: props.asset.internal_code,
            href: `/activos/${props.asset.public_id}`,
        },
        {
            title: 'Editar',
            href: `/activos/${props.asset.public_id}/editar`,
        },
    ],
});

const form = useForm<AssetFormDataWithFinancials>({
    company_id: props.asset.company_id,
    branch_id: props.asset.branch_id,
    department_id: props.asset.department_id ?? '',
    asset_type_id: props.asset.asset_type_id,
    name: props.asset.name,
    brand_id: props.asset.brand_id ?? '',
    model: props.asset.model ?? '',
    serial_number: props.asset.serial_number ?? '',
    internal_code: props.asset.internal_code,
    status: props.asset.status,
    in_inventory: props.asset.in_inventory,
    current_responsible_id: props.asset.current_responsible_id ?? '',
    delivered_by_responsible_id: props.asset.delivered_by_responsible_id ?? '',
    components: props.asset.components ?? '',
    specifications: props.asset.specifications ?? '',
    notes: props.asset.notes ?? '',
    invoice_url: props.asset.invoice_url ?? '',
    invoice_file: null,
    photos: [],
    purchase_date: props.asset.purchase_date,
    acquired_at: props.asset.acquired_at,
    last_reviewed_at: props.asset.last_reviewed_at,
    ...financialDefaults(props.asset),
});

function submit() {
    form.transform((data) => ({ ...data, _method: 'put' })).post(
        `/activos/${props.asset.public_id}`,
        {
            forceFormData: true,
        },
    );
}

const photoFiles = computed(() =>
    props.asset.files.filter((file) => file.type === 'foto'),
);
const documentFiles = computed(() =>
    props.asset.files.filter((file) => file.type !== 'foto'),
);

const confirmDeleteFile = ref<AssetFile | null>(null);
const deletingFile = ref(false);

function destroyFile() {
    if (!confirmDeleteFile.value) {
        return;
    }

    deletingFile.value = true;
    router.delete(
        `/activos/${props.asset.public_id}/archivos/${confirmDeleteFile.value.id}`,
        {
            preserveScroll: true,
            onFinish: () => {
                deletingFile.value = false;
                confirmDeleteFile.value = null;
            },
        },
    );
}
</script>

<template>
    <Head :title="`Editar ${asset.internal_code}`" />

    <div class="flex w-full flex-col gap-5 pb-20 md:pb-0">
        <div class="min-w-0">
            <PageHeader
                :title="asset.name"
                :description="asset.internal_code"
            />
            <p class="mt-1 font-mono text-sm text-muted-foreground sm:hidden">
                {{ asset.internal_code }}
            </p>
        </div>

        <section
            v-if="asset.files.length"
            class="space-y-4 rounded-[20px] border border-border bg-card p-4 shadow-[var(--shadow-soft)] sm:p-6"
            aria-labelledby="archivos-actuales"
        >
            <h2
                id="archivos-actuales"
                class="flex items-center gap-3 text-base font-semibold tracking-[-0.02em] text-foreground"
            >
                <IconTile :icon="Images" tone="sky" />
                Ya guardado
                <span
                    class="text-sm font-normal text-muted-foreground tabular-nums"
                    >{{ asset.files.length }}</span
                >
            </h2>
            <ul v-if="photoFiles.length" class="flex flex-wrap gap-2.5">
                <li v-for="file in photoFiles" :key="file.id" class="relative">
                    <a
                        :href="file.url"
                        target="_blank"
                        class="group block overflow-hidden rounded-2xl"
                    >
                        <img
                            :src="file.url"
                            :alt="file.original_name"
                            loading="lazy"
                            class="size-20 object-cover transition-transform duration-300 group-hover:scale-105 motion-reduce:transition-none sm:size-24"
                        />
                    </a>
                    <button
                        type="button"
                        class="absolute -top-1.5 -right-1.5 flex size-7 items-center justify-center rounded-full border-2 border-card bg-foreground text-background"
                        :aria-label="`Eliminar ${file.original_name}`"
                        @click="confirmDeleteFile = file"
                    >
                        <Trash2 class="size-3.5" />
                    </button>
                </li>
            </ul>
            <ul
                v-if="documentFiles.length"
                class="grid gap-2 md:grid-cols-2 2xl:grid-cols-3"
            >
                <li
                    v-for="file in documentFiles"
                    :key="file.id"
                    class="flex min-h-12 items-center justify-between gap-2 rounded-xl border border-border pr-1 pl-2 text-sm transition-colors hover:bg-p-aqua/40"
                >
                    <a
                        :href="file.url"
                        target="_blank"
                        class="flex min-w-0 items-center gap-2 hover:underline"
                    >
                        <IconTile :icon="FileText" tone="aqua" size="sm" />
                        <span class="truncate">{{ file.original_name }}</span>
                    </a>
                    <Button
                        variant="ghost"
                        size="icon"
                        class="size-10 shrink-0 rounded-xl"
                        :aria-label="`Eliminar ${file.original_name}`"
                        @click="confirmDeleteFile = file"
                    >
                        <Trash2 class="size-4 text-destructive" />
                    </Button>
                </li>
            </ul>
        </section>

        <AssetForm
            :form="form"
            :form-options="formOptions"
            mode="edit"
            :asset-id="asset.id"
            :photo-max="6"
        />

        <div
            class="fixed inset-x-3 bottom-[calc(88px+env(safe-area-inset-bottom))] z-30 flex items-center justify-end gap-2 rounded-2xl border border-border bg-card/95 p-2 shadow-[0_12px_40px_-12px_rgb(15_27_51/0.3)] backdrop-blur md:static md:inset-auto md:justify-end md:border-0 md:bg-transparent md:p-0 md:shadow-none md:backdrop-blur-none"
        >
            <Button
                type="button"
                class="h-11 flex-1 rounded-xl text-[15px] sm:flex-none sm:px-8"
                :disabled="form.processing"
                @click="submit"
            >
                <Spinner v-if="form.processing" />
                Guardar cambios
            </Button>
        </div>
    </div>

    <ConfirmDialog
        :open="!!confirmDeleteFile"
        :title="
            confirmDeleteFile?.type === 'foto'
                ? '¿Eliminar esta foto?'
                : '¿Eliminar este archivo?'
        "
        description="No se puede deshacer."
        confirm-text="Eliminar"
        destructive
        :loading="deletingFile"
        @update:open="(value) => !value && (confirmDeleteFile = null)"
        @confirm="destroyFile"
    />
</template>
