<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { FileSignature, ImageIcon, QrCode, Save } from '@lucide/vue';
import Combobox from '@/components/Combobox.vue';
import HelpTip from '@/components/HelpTip.vue';
import IconTile from '@/components/IconTile.vue';
import InputError from '@/components/InputError.vue';
import PageHeader from '@/components/PageHeader.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Spinner } from '@/components/ui/spinner';

type Settings = {
    system_name: string;
    logo_path: string | null;
    qr_base_url: string | null;
    internal_code_format: string;
    label_template: string;
    default_company_id: number | null;
};

const props = defineProps<{
    settings: Settings;
    companies: { id: number; name: string }[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Configuración', href: '/configuracion' }],
    },
});

const form = useForm({
    system_name: props.settings.system_name,
    logo: null as File | null,
    qr_base_url: props.settings.qr_base_url ?? '',
    internal_code_format: props.settings.internal_code_format,
    label_template: props.settings.label_template,
    default_company_id: props.settings.default_company_id ?? '',
});

function onLogoChange(event: Event) {
    form.logo = (event.target as HTMLInputElement).files?.[0] ?? null;
}

function submit() {
    form.transform((data) => ({ ...data, _method: 'put' })).post(
        '/configuracion',
        { forceFormData: true, preserveScroll: true },
    );
}
</script>

<template>
    <Head title="Configuración" />

    <div class="flex w-full flex-col gap-5 md:gap-6">
        <PageHeader title="Configuración" description="Preferencias generales">
            <template #actions>
                <Button
                    as-child
                    variant="outline"
                    class="h-11 rounded-xl sm:h-10"
                >
                    <Link href="/configuracion/responsivas">
                        <FileSignature class="size-4" />
                        Responsivas
                    </Link>
                </Button>
            </template>
        </PageHeader>

        <form class="flex flex-col gap-6" @submit.prevent="submit">
            <div class="grid gap-4 xl:grid-cols-2">
                <!-- Identidad -->
                <section
                    class="rounded-2xl border border-border bg-card p-5 shadow-[var(--shadow-soft)]"
                    aria-labelledby="sec-identidad"
                >
                    <div class="mb-5 flex items-center gap-3">
                        <IconTile :icon="ImageIcon" tone="lilac" />
                        <h2 id="sec-identidad" class="text-lg font-semibold">
                            Identidad
                        </h2>
                    </div>

                    <div class="grid gap-5 lg:grid-cols-2">
                        <div class="grid content-start gap-2">
                            <Label for="system-name">Nombre del sistema</Label>
                            <Input
                                id="system-name"
                                v-model="form.system_name"
                                class="h-11"
                            />
                            <InputError :message="form.errors.system_name" />
                        </div>

                        <div class="grid content-start gap-2">
                            <Label for="logo">Logo</Label>
                            <div class="flex items-center gap-3">
                                <span
                                    class="grid size-11 shrink-0 place-items-center overflow-hidden rounded-xl border border-border bg-p-slate"
                                >
                                    <img
                                        v-if="settings.logo_path"
                                        :src="`/storage/${settings.logo_path}`"
                                        alt="Logo actual"
                                        class="size-full object-contain"
                                    />
                                    <ImageIcon
                                        v-else
                                        class="size-5 text-p-slate-ink"
                                    />
                                </span>
                                <Input
                                    id="logo"
                                    type="file"
                                    accept="image/*"
                                    class="h-11 min-w-0 flex-1"
                                    @change="onLogoChange"
                                />
                            </div>
                            <InputError :message="form.errors.logo" />
                        </div>
                    </div>
                </section>

                <!-- QR y etiquetas -->
                <section
                    class="rounded-2xl border border-border bg-card p-5 shadow-[var(--shadow-soft)]"
                    aria-labelledby="sec-qr"
                >
                    <div class="mb-5 flex items-center gap-3">
                        <IconTile :icon="QrCode" tone="aqua" />
                        <h2 id="sec-qr" class="text-lg font-semibold">
                            QR y etiquetas
                        </h2>
                    </div>

                    <div class="grid gap-5 lg:grid-cols-2">
                        <div class="grid content-start gap-2">
                            <Label
                                for="qr-domain"
                                class="flex items-center gap-1.5"
                            >
                                Dominio de los QR
                                <HelpTip
                                    text="Cada QR impreso empieza con este dominio. Déjalo vacío para usar la URL de la aplicación; cámbialo solo si publicas el sistema en un dominio propio."
                                />
                            </Label>
                            <Input
                                id="qr-domain"
                                v-model="form.qr_base_url"
                                placeholder="Automático"
                                class="h-11"
                            />
                            <InputError :message="form.errors.qr_base_url" />
                        </div>

                        <div class="grid content-start gap-2">
                            <Label
                                for="code-format"
                                class="flex items-center gap-1.5"
                            >
                                Formato de clave
                                <HelpTip
                                    text="Referencia informativa: {empresa}-{tipo}-{consecutivo}."
                                />
                            </Label>
                            <Input
                                id="code-format"
                                v-model="form.internal_code_format"
                                class="h-11"
                            />
                        </div>

                        <div class="grid content-start gap-2">
                            <Label class="flex items-center gap-1.5">
                                Plantilla de etiquetas
                                <HelpTip
                                    text="Columnas por hoja al imprimir en lote. El tamaño de cada etiqueta se elige en Etiquetas QR."
                                />
                            </Label>
                            <Select v-model="form.label_template">
                                <SelectTrigger class="h-11 w-full"
                                    ><SelectValue
                                /></SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="standard"
                                        >Estándar (2 columnas)</SelectItem
                                    >
                                    <SelectItem value="compact"
                                        >Compacta (3 columnas)</SelectItem
                                    >
                                </SelectContent>
                            </Select>
                        </div>

                        <div class="grid content-start gap-2">
                            <Label>Empresa predeterminada</Label>
                            <Combobox
                                v-model="form.default_company_id"
                                :options="
                                    companies.map((c) => ({
                                        value: c.id,
                                        label: c.name,
                                    }))
                                "
                                placeholder="Ninguna"
                            />
                        </div>
                    </div>
                </section>
            </div>

            <div class="flex justify-end">
                <Button
                    type="submit"
                    :disabled="form.processing"
                    class="h-11 w-full rounded-xl px-6 sm:w-auto"
                >
                    <Spinner v-if="form.processing" />
                    <Save v-else class="size-4" />
                    Guardar
                </Button>
            </div>
        </form>
    </div>
</template>
