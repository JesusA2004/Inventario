<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import {
    Building2,
    FilePlus2,
    Image as ImageIcon,
    Info,
    PenLine,
    Save,
    ScrollText,
    ShieldCheck,
    UserRoundPen,
    X,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import { toast } from 'vue-sonner';
import Combobox from '@/components/Combobox.vue';
import EmptyState from '@/components/EmptyState.vue';
import HelpTip from '@/components/HelpTip.vue';
import IconTile from '@/components/IconTile.vue';
import InputError from '@/components/InputError.vue';
import PageHeader from '@/components/PageHeader.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { Badge } from '@/components/ui/badge';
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
import { Switch } from '@/components/ui/switch';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { Textarea } from '@/components/ui/textarea';

type Settings = {
    legal_business_name: string | null;
    issuing_city: string | null;
    institutional_receiver_name: string | null;
    institutional_receiver_position: string | null;
    default_grantor_name: string | null;
    default_grantor_position: string | null;
    default_grantor_email: string | null;
    letterhead_path: string | null;
    header_logo_path: string | null;
    watermark_path: string | null;
    footer_path: string | null;
    active_responsibility_template_id: number | null;
    privacy_contact_email: string | null;
    privacy_notice_url: string | null;
    signing_link_valid_days: number;
    auto_generate_on_assignment: boolean;
};

type Template = {
    id: number;
    company_id: number | null;
    name: string;
    title: string;
    document_title: string | null;
    recipient_block: string | null;
    receiver_label: string | null;
    grantor_label: string | null;
    version: number;
    body: string;
    active: boolean;
    legal_review_status: 'draft' | 'approved';
};

type PrivacyNotice = {
    id: number;
    version: number;
    body: string;
    active: boolean;
};

const props = defineProps<{
    companies: { id: number; name: string }[];
    selectedCompanyId: number | null;
    settings: Settings | null;
    templates: Template[];
    privacyNotices: PrivacyNotice[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Configuración', href: '/configuracion' },
            {
                title: 'Documentos / Responsivas',
                href: '/configuracion/responsivas',
            },
        ],
    },
});

const companyId = ref(props.selectedCompanyId ?? '');

function switchCompany(value: string | number | null) {
    if (value === null) {
        return;
    }

    router.get(
        '/configuracion/responsivas',
        { company_id: value },
        { preserveState: false },
    );
}

// --- Datos generales + otorgante ---
const form = useForm({
    legal_business_name: props.settings?.legal_business_name ?? '',
    issuing_city: props.settings?.issuing_city ?? '',
    institutional_receiver_name:
        props.settings?.institutional_receiver_name ?? '',
    institutional_receiver_position:
        props.settings?.institutional_receiver_position ?? '',
    default_grantor_name: props.settings?.default_grantor_name ?? '',
    default_grantor_position: props.settings?.default_grantor_position ?? '',
    default_grantor_email: props.settings?.default_grantor_email ?? '',
    active_responsibility_template_id: props.settings
        ?.active_responsibility_template_id
        ? String(props.settings.active_responsibility_template_id)
        : '',
    privacy_contact_email: props.settings?.privacy_contact_email ?? '',
    privacy_notice_url: props.settings?.privacy_notice_url ?? '',
    signing_link_valid_days: props.settings?.signing_link_valid_days ?? 7,
    auto_generate_on_assignment:
        props.settings?.auto_generate_on_assignment ?? true,
});

function submit() {
    form.transform((data) => ({
        ...data,
        active_responsibility_template_id:
            data.active_responsibility_template_id || null,
        _method: 'patch',
    })).post(`/configuracion/responsivas/${companyId.value}`, {
        forceFormData: true,
        preserveScroll: true,
    });
}

// --- Branding: 4 imágenes independientes ---
type BrandingKey = 'letterhead' | 'header_logo' | 'watermark' | 'footer';

const brandingLabels: Record<
    BrandingKey,
    { title: string; hint: string; column: keyof Settings }
> = {
    letterhead: {
        title: 'Membrete completo',
        hint: 'Hoja carta con logo, fondo y franja ya compuestos. Si existe, reemplaza a las otras tres piezas.',
        column: 'letterhead_path',
    },
    header_logo: {
        title: 'Logo',
        hint: 'Esquina superior izquierda. Solo si no hay membrete completo.',
        column: 'header_logo_path',
    },
    watermark: {
        title: 'Marca de agua',
        hint: 'Centrada y semitransparente detrás del texto.',
        column: 'watermark_path',
    },
    footer: {
        title: 'Franja inferior',
        hint: 'Tira decorativa al pie de cada página.',
        column: 'footer_path',
    },
};

const brandingForm = useForm({
    letterhead: null as File | null,
    header_logo: null as File | null,
    watermark: null as File | null,
    footer: null as File | null,
    remove_letterhead: false,
    remove_header_logo: false,
    remove_watermark: false,
    remove_footer: false,
});

function pickFile(key: BrandingKey, event: Event) {
    brandingForm[key] = (event.target as HTMLInputElement).files?.[0] ?? null;
}

function removeExisting(key: BrandingKey) {
    brandingForm[key] = null;
    brandingForm[`remove_${key}` as const] = true;
    submitBranding();
}

function submitBranding() {
    brandingForm.post(`/configuracion/responsivas/${companyId.value}`, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            brandingForm.reset();
            toast.success('Branding actualizado.');
        },
    });
}

// --- Plantillas legales ---
const templateForm = useForm({
    name: 'default',
    title: '',
    document_title: '',
    recipient_block: '',
    receiver_label: '',
    grantor_label: '',
    body: '',
});
const showTemplateForm = ref(false);

const placeholderCheatsheet = [
    '{{ receiver_name }}',
    '{{ receiver_position }}',
    '{{ company_name }}',
    '{{ grantor_name }}',
    '{{ grantor_position }}',
    '{{ issued_city }}',
    '{{ issued_date_long }}',
    '{{ asset_name }}',
    '{{ asset_brand }}',
    '{{ asset_model }}',
    '{{ asset_condition }}',
    '{{ characteristics_table }}',
];

function submitTemplate() {
    templateForm
        .transform((data) => ({ ...data, company_id: companyId.value }))
        .post('/configuracion/responsivas/plantillas', {
            preserveScroll: true,
            onSuccess: () => {
                templateForm.reset();
                showTemplateForm.value = false;
            },
        });
}

function approveTemplate(template: Template) {
    router.post(
        `/configuracion/responsivas/plantillas/${template.id}/aprobar`,
        {},
        { preserveScroll: true },
    );
}

// --- Aviso de privacidad ---
const privacyForm = useForm({ body: '' });
const showPrivacyForm = ref(false);

function submitPrivacy() {
    privacyForm.post('/configuracion/responsivas/aviso-privacidad', {
        preserveScroll: true,
        onSuccess: () => {
            privacyForm.reset();
            showPrivacyForm.value = false;
            toast.success('Aviso de privacidad publicado.');
        },
    });
}

const selectedCompanyName = computed(
    () =>
        props.companies.find((c) => String(c.id) === String(companyId.value))
            ?.name ?? '',
);
</script>

<template>
    <Head title="Documentos / Responsivas" />

    <div class="flex w-full flex-col gap-5 md:gap-6">
        <PageHeader title="Responsivas" description="Formato legal por empresa">
            <template #actions>
                <div class="w-full sm:w-72">
                    <Combobox
                        :model-value="String(companyId)"
                        :options="
                            companies.map((c) => ({
                                value: String(c.id),
                                label: c.name,
                            }))
                        "
                        placeholder="Empresa"
                        @update:model-value="switchCompany"
                    />
                </div>
            </template>
        </PageHeader>

        <EmptyState
            v-if="!settings"
            :icon="Building2"
            title="Elige una empresa"
        />

        <Tabs v-else default-value="general" class="w-full gap-4">
            <TabsList
                class="h-auto w-full justify-start gap-1 overflow-x-auto rounded-2xl p-1 sm:w-fit"
            >
                <TabsTrigger
                    value="general"
                    class="h-10 flex-none gap-2 rounded-xl px-3"
                >
                    <PenLine class="size-4" />
                    General
                </TabsTrigger>
                <TabsTrigger
                    value="plantilla"
                    class="h-10 flex-none gap-2 rounded-xl px-3"
                >
                    <ScrollText class="size-4" />
                    Plantilla
                </TabsTrigger>
                <TabsTrigger
                    value="branding"
                    class="h-10 flex-none gap-2 rounded-xl px-3"
                >
                    <ImageIcon class="size-4" />
                    Branding
                </TabsTrigger>
                <TabsTrigger
                    value="privacidad"
                    class="h-10 flex-none gap-2 rounded-xl px-3"
                >
                    <ShieldCheck class="size-4" />
                    Privacidad
                </TabsTrigger>
            </TabsList>

            <!-- General -->
            <TabsContent value="general">
                <form class="flex flex-col gap-4" @submit.prevent="submit">
                    <div class="grid gap-4 xl:grid-cols-2">
                        <section
                            class="rounded-2xl border border-border bg-card p-5 shadow-[var(--shadow-soft)]"
                        >
                            <div class="mb-5 flex items-center gap-3">
                                <IconTile :icon="Building2" tone="sky" />
                                <h2 class="text-lg font-semibold">Documento</h2>
                            </div>
                            <div class="grid gap-4 lg:grid-cols-2">
                                <div class="grid content-start gap-2">
                                    <Label for="legal-business-name"
                                        >Razón social</Label
                                    >
                                    <Input
                                        id="legal-business-name"
                                        v-model="form.legal_business_name"
                                        placeholder="Nombre de la empresa"
                                        class="h-11"
                                    />
                                </div>
                                <div class="grid content-start gap-2">
                                    <Label for="issuing-city"
                                        >Ciudad de emisión</Label
                                    >
                                    <Input
                                        id="issuing-city"
                                        v-model="form.issuing_city"
                                        placeholder="Cuernavaca, Morelos"
                                        class="h-11"
                                    />
                                </div>
                                <div class="grid content-start gap-2">
                                    <Label for="institutional-receiver-name"
                                        >Destinatario institucional</Label
                                    >
                                    <Input
                                        id="institutional-receiver-name"
                                        v-model="
                                            form.institutional_receiver_name
                                        "
                                        placeholder="Opcional"
                                        class="h-11"
                                    />
                                </div>
                                <div class="grid content-start gap-2">
                                    <Label for="institutional-receiver-position"
                                        >Puesto del destinatario</Label
                                    >
                                    <Input
                                        id="institutional-receiver-position"
                                        v-model="
                                            form.institutional_receiver_position
                                        "
                                        class="h-11"
                                    />
                                </div>
                            </div>
                        </section>

                        <section
                            class="rounded-2xl border border-border bg-card p-5 shadow-[var(--shadow-soft)]"
                        >
                            <div class="mb-5 flex items-center gap-3">
                                <IconTile :icon="UserRoundPen" tone="peach" />
                                <h2
                                    class="flex items-center gap-1.5 text-lg font-semibold"
                                >
                                    Quien entrega
                                    <HelpTip
                                        text="Otorgante predeterminado: quien entrega el equipo en la responsiva. Se puede cambiar sin tocar código."
                                    />
                                </h2>
                            </div>
                            <div class="grid gap-4 lg:grid-cols-2">
                                <div class="grid content-start gap-2">
                                    <Label for="grantor-name">Nombre</Label>
                                    <Input
                                        id="grantor-name"
                                        v-model="form.default_grantor_name"
                                        class="h-11"
                                    />
                                    <InputError
                                        :message="
                                            form.errors.default_grantor_name
                                        "
                                    />
                                </div>
                                <div class="grid content-start gap-2">
                                    <Label for="grantor-position">Puesto</Label>
                                    <Input
                                        id="grantor-position"
                                        v-model="form.default_grantor_position"
                                        placeholder="Encargado de sistemas"
                                        class="h-11"
                                    />
                                </div>
                                <div
                                    class="grid content-start gap-2 lg:col-span-2"
                                >
                                    <Label for="grantor-email">Correo</Label>
                                    <Input
                                        id="grantor-email"
                                        v-model="form.default_grantor_email"
                                        type="email"
                                        class="h-11"
                                    />
                                </div>
                            </div>
                        </section>

                        <section
                            class="rounded-2xl border border-border bg-card p-5 shadow-[var(--shadow-soft)]"
                        >
                            <div class="mb-5 flex items-center gap-3">
                                <IconTile :icon="FilePlus2" tone="mint" />
                                <h2 class="text-lg font-semibold">Firma</h2>
                            </div>
                            <div class="grid gap-4 lg:grid-cols-2">
                                <div class="grid content-start gap-2">
                                    <Label for="signing-days"
                                        >Vigencia del enlace (días)</Label
                                    >
                                    <Input
                                        id="signing-days"
                                        v-model.number="
                                            form.signing_link_valid_days
                                        "
                                        type="number"
                                        min="1"
                                        max="90"
                                        class="h-11"
                                    />
                                </div>
                                <div class="grid content-start gap-2">
                                    <Label for="template-select"
                                        >Plantilla activa</Label
                                    >
                                    <Select
                                        v-model="
                                            form.active_responsibility_template_id
                                        "
                                    >
                                        <SelectTrigger
                                            id="template-select"
                                            class="h-11 w-full"
                                            ><SelectValue
                                                placeholder="Automática (última aprobada)"
                                        /></SelectTrigger>
                                        <SelectContent>
                                            <SelectItem
                                                v-for="template in templates"
                                                :key="template.id"
                                                :value="String(template.id)"
                                            >
                                                {{ template.title }} — v{{
                                                    template.version
                                                }}
                                                ({{
                                                    template.legal_review_status ===
                                                    'approved'
                                                        ? 'aprobada'
                                                        : 'borrador'
                                                }})
                                            </SelectItem>
                                        </SelectContent>
                                    </Select>
                                </div>
                                <div
                                    class="flex min-h-14 items-center justify-between gap-3 rounded-xl border border-border px-4 py-3 lg:col-span-2"
                                >
                                    <span
                                        class="flex items-center gap-1.5 text-sm font-medium"
                                    >
                                        Generar al asignar
                                        <HelpTip
                                            text="Valor por defecto del interruptor al asignar un responsable."
                                        />
                                    </span>
                                    <Switch
                                        v-model="
                                            form.auto_generate_on_assignment
                                        "
                                        aria-label="Generar responsiva al asignar"
                                    />
                                </div>
                            </div>
                        </section>

                        <section
                            class="rounded-2xl border border-border bg-card p-5 shadow-[var(--shadow-soft)]"
                        >
                            <div class="mb-5 flex items-center gap-3">
                                <IconTile :icon="ShieldCheck" tone="lilac" />
                                <h2 class="text-lg font-semibold">
                                    Privacidad
                                </h2>
                            </div>
                            <div class="grid gap-4 lg:grid-cols-2">
                                <div class="grid content-start gap-2">
                                    <Label for="privacy-email"
                                        >Correo ARCO</Label
                                    >
                                    <Input
                                        id="privacy-email"
                                        v-model="form.privacy_contact_email"
                                        type="email"
                                        class="h-11"
                                    />
                                </div>
                                <div class="grid content-start gap-2">
                                    <Label for="privacy-url"
                                        >URL del aviso</Label
                                    >
                                    <Input
                                        id="privacy-url"
                                        v-model="form.privacy_notice_url"
                                        placeholder="/aviso-de-privacidad"
                                        class="h-11"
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
            </TabsContent>

            <!-- Plantilla legal -->
            <TabsContent value="plantilla" class="flex flex-col gap-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex min-w-0 items-center gap-3">
                        <IconTile :icon="ScrollText" tone="aqua" />
                        <h2
                            class="flex min-w-0 items-center gap-1.5 text-lg font-semibold"
                        >
                            <span class="truncate">{{
                                selectedCompanyName || 'Plantillas'
                            }}</span>
                            <HelpTip
                                text="El texto se imprime exacto, tal cual se captura. Solo se sustituyen los marcadores reconocidos."
                            />
                        </h2>
                    </div>
                    <Button
                        variant="outline"
                        class="h-11 rounded-xl sm:h-10"
                        @click="showTemplateForm = !showTemplateForm"
                    >
                        <FilePlus2 class="size-4" />
                        Nueva versión
                    </Button>
                </div>

                <form
                    v-if="showTemplateForm"
                    class="grid gap-4 rounded-2xl border border-dashed border-border bg-card p-5 xl:grid-cols-[minmax(0,1fr)_minmax(0,1.4fr)]"
                    @submit.prevent="submitTemplate"
                >
                    <div class="grid content-start gap-4">
                        <div class="grid gap-2">
                            <Label>Nombre de la versión</Label>
                            <Input
                                v-model="templateForm.title"
                                placeholder="Responsiva de equipo"
                                class="h-11"
                            />
                            <InputError :message="templateForm.errors.title" />
                        </div>
                        <div class="grid gap-2">
                            <Label>Título del documento</Label>
                            <Input
                                v-model="templateForm.document_title"
                                placeholder="RESPONSIVA DE EQUIPO DE CÓMPUTO"
                                class="h-11"
                            />
                            <InputError
                                :message="templateForm.errors.document_title"
                            />
                        </div>
                        <div class="grid gap-2">
                            <Label>Destinatario</Label>
                            <Textarea
                                v-model="templateForm.recipient_block"
                                rows="3"
                                placeholder="A QUIEN CORRESPONDA&#10;PRODUCTOS Y SERVICIOS MR LANA SAPI DE C.V.&#10;PRESENTE."
                            />
                        </div>
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div class="grid gap-2">
                                <Label>Firma receptor</Label>
                                <Input
                                    v-model="templateForm.receiver_label"
                                    placeholder="Receptor"
                                    class="h-11"
                                />
                            </div>
                            <div class="grid gap-2">
                                <Label>Firma otorgante</Label>
                                <Input
                                    v-model="templateForm.grantor_label"
                                    placeholder="Otorgante"
                                    class="h-11"
                                />
                            </div>
                        </div>
                    </div>
                    <div class="grid content-start gap-2">
                        <Label>Clausulado</Label>
                        <Textarea
                            v-model="templateForm.body"
                            rows="14"
                            class="font-mono text-xs"
                            placeholder="Clausulado completo. Usa {{ characteristics_table }} donde va la tabla de características."
                        />
                        <InputError :message="templateForm.errors.body" />
                        <div class="flex flex-wrap gap-1">
                            <Badge
                                v-for="token in placeholderCheatsheet"
                                :key="token"
                                variant="secondary"
                                class="font-mono text-[10px]"
                            >
                                {{ token }}
                            </Badge>
                        </div>
                        <div class="mt-2 flex justify-end">
                            <Button
                                type="submit"
                                class="h-11 w-full rounded-xl sm:w-auto"
                                :disabled="templateForm.processing"
                            >
                                <Spinner v-if="templateForm.processing" />
                                Crear borrador
                            </Button>
                        </div>
                    </div>
                </form>

                <EmptyState
                    v-if="!templates.length && !showTemplateForm"
                    :icon="ScrollText"
                    tone="aqua"
                    title="Sin plantillas"
                />

                <ul
                    v-else
                    class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4"
                >
                    <li
                        v-for="template in templates"
                        :key="template.id"
                        class="flex flex-col gap-4 rounded-2xl border border-border bg-card p-4 shadow-[var(--shadow-soft)]"
                    >
                        <div class="flex items-start gap-3">
                            <IconTile
                                :icon="ScrollText"
                                :tone="
                                    template.legal_review_status === 'approved'
                                        ? 'mint'
                                        : 'lemon'
                                "
                                size="sm"
                            />
                            <div class="min-w-0 flex-1">
                                <p class="truncate font-medium">
                                    {{ template.title }}
                                </p>
                                <p class="text-xs text-muted-foreground">
                                    v{{ template.version }} ·
                                    {{
                                        template.company_id
                                            ? 'Esta empresa'
                                            : 'Global'
                                    }}
                                </p>
                            </div>
                        </div>
                        <div
                            class="mt-auto flex flex-wrap items-center justify-between gap-2"
                        >
                            <StatusBadge
                                :label="
                                    template.legal_review_status === 'approved'
                                        ? 'Aprobada'
                                        : 'Falta revisión jurídica'
                                "
                                :color="
                                    template.legal_review_status === 'approved'
                                        ? 'green'
                                        : 'amber'
                                "
                            />
                            <Button
                                v-if="
                                    template.legal_review_status !== 'approved'
                                "
                                size="sm"
                                variant="outline"
                                class="h-10 rounded-xl"
                                @click="approveTemplate(template)"
                            >
                                <ShieldCheck class="size-4" />
                                Aprobar
                            </Button>
                        </div>
                    </li>
                </ul>
            </TabsContent>

            <!-- Branding -->
            <TabsContent value="branding" class="flex flex-col gap-4">
                <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                    <div
                        v-for="(meta, key) in brandingLabels"
                        :key="key"
                        class="flex flex-col gap-3 rounded-2xl border border-border bg-card p-4 shadow-[var(--shadow-soft)]"
                    >
                        <p
                            class="flex items-center gap-1.5 text-sm font-medium text-foreground"
                        >
                            {{ meta.title }}
                            <HelpTip :text="meta.hint" />
                        </p>

                        <div
                            v-if="settings[meta.column]"
                            class="relative flex h-32 items-center justify-center overflow-hidden rounded-xl border border-border bg-p-slate/50"
                        >
                            <img
                                :src="`/storage/${settings[meta.column]}`"
                                :alt="meta.title"
                                class="max-h-full max-w-full object-contain"
                            />
                            <Button
                                type="button"
                                variant="destructive"
                                size="icon"
                                class="absolute top-2 right-2 size-9 rounded-full"
                                title="Quitar"
                                aria-label="Quitar"
                                @click="removeExisting(key)"
                            >
                                <X class="size-4" />
                            </Button>
                        </div>
                        <div
                            v-else
                            class="flex h-32 items-center justify-center rounded-xl border border-dashed border-border bg-p-slate/30 text-p-slate-ink"
                        >
                            <ImageIcon class="size-7" />
                        </div>

                        <Input
                            type="file"
                            accept="image/*"
                            class="h-11"
                            @change="pickFile(key, $event)"
                        />
                        <InputError :message="brandingForm.errors[key]" />
                    </div>
                </div>

                <div
                    class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
                >
                    <p
                        v-if="
                            !settings.letterhead_path &&
                            !settings.header_logo_path
                        "
                        class="flex items-center gap-2 text-sm text-muted-foreground"
                    >
                        <Info class="size-4 shrink-0" />
                        Sin imágenes, se usa el membrete oficial de MR LANA.
                    </p>
                    <Button
                        class="h-11 w-full rounded-xl px-6 sm:ml-auto sm:w-auto"
                        :disabled="
                            brandingForm.processing ||
                            !(
                                brandingForm.letterhead ||
                                brandingForm.header_logo ||
                                brandingForm.watermark ||
                                brandingForm.footer
                            )
                        "
                        @click="submitBranding"
                    >
                        <Spinner v-if="brandingForm.processing" />
                        <Save v-else class="size-4" />
                        Guardar branding
                    </Button>
                </div>
            </TabsContent>

            <!-- Aviso de privacidad -->
            <TabsContent value="privacidad" class="flex flex-col gap-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <IconTile :icon="ShieldCheck" tone="lilac" />
                        <h2 class="text-lg font-semibold">
                            Aviso de privacidad
                        </h2>
                    </div>
                    <Button
                        variant="outline"
                        class="h-11 rounded-xl sm:h-10"
                        @click="showPrivacyForm = !showPrivacyForm"
                    >
                        <FilePlus2 class="size-4" />
                        Nueva versión
                    </Button>
                </div>

                <form
                    v-if="showPrivacyForm"
                    class="flex flex-col gap-3 rounded-2xl border border-dashed border-border bg-card p-4"
                    @submit.prevent="submitPrivacy"
                >
                    <Textarea
                        v-model="privacyForm.body"
                        rows="10"
                        placeholder="Contenido completo del aviso..."
                    />
                    <div class="flex justify-end">
                        <Button
                            type="submit"
                            class="h-11 w-full rounded-xl sm:w-auto"
                            :disabled="privacyForm.processing"
                        >
                            <Spinner v-if="privacyForm.processing" />
                            Publicar versión
                        </Button>
                    </div>
                </form>

                <EmptyState
                    v-if="!privacyNotices.length && !showPrivacyForm"
                    :icon="ShieldCheck"
                    tone="lilac"
                    title="Sin aviso publicado"
                />

                <ul
                    v-else
                    class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4"
                >
                    <li
                        v-for="notice in privacyNotices"
                        :key="notice.id"
                        class="flex min-h-16 items-center justify-between gap-3 rounded-2xl border border-border bg-card p-4 shadow-[var(--shadow-soft)]"
                    >
                        <span class="flex items-center gap-3 font-medium">
                            <IconTile
                                :icon="ShieldCheck"
                                :tone="notice.active ? 'lilac' : 'slate'"
                                size="sm"
                            />
                            Versión {{ notice.version }}
                        </span>
                        <StatusBadge
                            :label="notice.active ? 'Vigente' : 'Histórica'"
                            :color="notice.active ? 'violet' : 'gray'"
                        />
                    </li>
                </ul>
            </TabsContent>
        </Tabs>
    </div>
</template>
