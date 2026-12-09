<script setup lang="ts">
import type { InertiaForm } from '@inertiajs/vue3';
import { AlertTriangle, ChevronDown, Plus, Sparkles } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import PhotoPicker from '@/components/assets/photos/PhotoPicker.vue';
import Combobox from '@/components/Combobox.vue';
import DatePicker from '@/components/DatePicker.vue';
import HelpTip from '@/components/HelpTip.vue';
import InputError from '@/components/InputError.vue';
import ProveedorSelect from '@/components/mantenimiento/ProveedorSelect.vue';
import QuickCreateAssetTypeDialog from '@/components/QuickCreateAssetTypeDialog.vue';
import QuickCreateBranchDialog from '@/components/QuickCreateBranchDialog.vue';
import QuickCreateBrandDialog from '@/components/QuickCreateBrandDialog.vue';
import QuickCreateDepartmentDialog from '@/components/QuickCreateDepartmentDialog.vue';
import QuickCreateResponsibleDialog from '@/components/QuickCreateResponsibleDialog.vue';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import {
    Collapsible,
    CollapsibleContent,
    CollapsibleTrigger,
} from '@/components/ui/collapsible';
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
import { Textarea } from '@/components/ui/textarea';
import { getJson, postJson } from '@/lib/http';
import type {
    AssetFormDataWithFinancials,
    AssetFormOptionsWithFinancials,
} from '@/types/asset-financials';

const props = defineProps<{
    form: InertiaForm<AssetFormDataWithFinancials>;
    formOptions: AssetFormOptionsWithFinancials;
    mode: 'create' | 'edit';
    assetId?: number;
    // Ya no se usa aquí (las responsivas se hacen en People); se conserva
    // para no romper a quien todavía lo pase.
    canOverrideGrantor?: boolean;
    // Máximo de fotos que acepta el formulario.
    photoMax?: number;
}>();

const form = props.form;
const options = ref({ ...props.formOptions });

const companyOptions = computed(() =>
    options.value.companies.map((c) => ({
        value: c.id,
        label: `${c.name} (${c.code})`,
    })),
);
const branchOptions = computed(() =>
    options.value.branches
        .filter((b) => String(b.company_id) === String(form.company_id))
        .map((b) => ({ value: b.id, label: b.name })),
);
const departmentOptions = computed(() =>
    options.value.departments
        .filter(
            (d) =>
                !d.company_id ||
                String(d.company_id) === String(form.company_id),
        )
        .map((d) => ({ value: d.id, label: d.name })),
);
const assetTypeOptions = computed(() =>
    options.value.assetTypes.map((t) => ({ value: t.id, label: t.name })),
);
const brandOptions = computed(() =>
    options.value.brands.map((b) => ({ value: b.id, label: b.name })),
);
const responsibleOptions = computed(() =>
    options.value.responsiblePeople
        .filter((r) => String(r.company_id) === String(form.company_id))
        .map((r) => ({ value: r.id, label: r.full_name })),
);

// Al cambiar de empresa, limpia cualquier sucursal/área/responsable
// seleccionado que ya no pertenezca a la nueva empresa: nunca dejar un ID
// oculto de la empresa anterior.
watch(
    () => form.company_id,
    (newCompanyId) => {
        const branch = options.value.branches.find(
            (b) => b.id === form.branch_id,
        );

        if (branch && String(branch.company_id) !== String(newCompanyId)) {
            form.branch_id = '';
        }

        const department = options.value.departments.find(
            (d) => d.id === form.department_id,
        );

        if (
            department &&
            department.company_id &&
            String(department.company_id) !== String(newCompanyId)
        ) {
            form.department_id = '';
        }

        const currentResponsible = options.value.responsiblePeople.find(
            (r) => r.id === form.current_responsible_id,
        );

        if (
            currentResponsible &&
            String(currentResponsible.company_id) !== String(newCompanyId)
        ) {
            form.current_responsible_id = '';
        }

        const deliveredBy = options.value.responsiblePeople.find(
            (r) => r.id === form.delivered_by_responsible_id,
        );

        if (
            deliveredBy &&
            String(deliveredBy.company_id) !== String(newCompanyId)
        ) {
            form.delivered_by_responsible_id = '';
        }
    },
);

// Encadenamiento inverso: si eligen la sucursal directamente, autoselecciona
// su empresa (están ligadas, nunca deben quedar desincronizadas).
watch(
    () => form.branch_id,
    (newBranchId) => {
        const branch = options.value.branches.find((b) => b.id === newBranchId);

        if (branch && String(branch.company_id) !== String(form.company_id)) {
            form.company_id = branch.company_id;
        }
    },
);

// Quick-create dialogs
const branchDialogOpen = ref(false);
const departmentDialogOpen = ref(false);
const assetTypeDialogOpen = ref(false);
const brandDialogOpen = ref(false);
const responsibleDialogOpen = ref<false | 'current' | 'delivered'>(false);

function onBranchCreated(branch: {
    id: number;
    name: string;
    company_id: number;
}) {
    options.value.branches.push(branch);
    form.branch_id = branch.id;
}
function onDepartmentCreated(department: {
    id: number;
    name: string;
    company_id: number | null;
}) {
    options.value.departments.push(department);
    form.department_id = department.id;
}
function onAssetTypeCreated(assetType: {
    id: number;
    name: string;
    code: string;
}) {
    options.value.assetTypes.push(assetType);
    form.asset_type_id = assetType.id;
}
function onBrandCreated(brand: { id: number; name: string }) {
    options.value.brands.push(brand);
    form.brand_id = brand.id;
}
function onResponsibleCreated(responsible: {
    id: number;
    full_name: string;
    company_id: number;
}) {
    options.value.responsiblePeople.push({
        ...responsible,
        branch_id: null,
        department_id: null,
    });

    if (responsibleDialogOpen.value === 'current') {
        form.current_responsible_id = responsible.id;
    } else if (responsibleDialogOpen.value === 'delivered') {
        form.delivered_by_responsible_id = responsible.id;
    }
}

// Clave interna generation
const generatingCode = ref(false);
async function generateCode() {
    if (!form.company_id || !form.asset_type_id) {
        return;
    }

    generatingCode.value = true;

    try {
        const data = await postJson<{ code: string }>(
            '/activos/generar-clave',
            {
                company_id: form.company_id,
                asset_type_id: form.asset_type_id,
            },
        );
        form.internal_code = data.code;
    } finally {
        generatingCode.value = false;
    }
}

// Duplicate serial number check
const serialMatch = ref<{
    public_id: string;
    internal_code: string;
    name: string;
} | null>(null);
let serialTimeout: ReturnType<typeof setTimeout> | undefined;
watch(
    () => form.serial_number,
    (value) => {
        clearTimeout(serialTimeout);
        serialMatch.value = null;

        if (!value || value.length < 3) {
            return;
        }

        serialTimeout = setTimeout(async () => {
            const result = await getJson<{ match: typeof serialMatch.value }>(
                '/activos/verificar-serie',
                {
                    serial_number: value,
                    except: props.assetId,
                },
            );
            serialMatch.value = result.match;
        }, 400);
    },
);

// Secciones plegables: "Lo básico" siempre visible; el resto se abre solo si
// ya tiene datos (al editar) o si trae un error de validación.
const technicalFields = [
    'brand_id',
    'model',
    'serial_number',
    'department_id',
    'delivered_by_responsible_id',
    'acquired_at',
    'last_reviewed_at',
    'in_inventory',
    'components',
    'specifications',
    'notes',
] as const;
const purchaseFields = [
    'purchase_date',
    'valor_adquisicion',
    'moneda',
    'proveedor_id',
    'numero_factura',
    'garantia_hasta',
    'vida_util_meses',
    'valor_residual',
    'invoice_url',
    'invoice_file',
] as const;

const technicalOpen = ref(
    props.mode === 'edit' &&
        Boolean(
            form.brand_id ||
            form.model ||
            form.serial_number ||
            form.specifications ||
            form.notes,
        ),
);
const purchaseOpen = ref(
    Boolean(
        form.valor_adquisicion ||
        form.proveedor_id ||
        form.numero_factura ||
        form.garantia_hasta ||
        form.vida_util_meses ||
        form.purchase_date,
    ),
);

watch(
    () => Object.keys(form.errors),
    (keys) => {
        const has = (fields: readonly string[]) =>
            keys.some((key) => fields.includes(key));

        if (has(technicalFields)) {
            technicalOpen.value = true;
        }

        if (has(purchaseFields)) {
            purchaseOpen.value = true;
        }
    },
);

const photoError = computed(() => {
    const errors = form.errors as Record<string, string | undefined>;
    const key = Object.keys(errors).find((k) => k.startsWith('photos'));

    return key ? errors[key] : undefined;
});

const vidaUtilTipo = computed(
    () =>
        options.value.assetTypes.find(
            (t) => String(t.id) === String(form.asset_type_id),
        )?.vida_util_meses ?? null,
);

const depreciacionMensual = computed(() => {
    const valor = Number(form.valor_adquisicion);
    const residual = Number(form.valor_residual) || 0;
    const vida = Number(form.vida_util_meses) || vidaUtilTipo.value || 0;

    if (!valor || !vida || residual > valor) {
        return null;
    }

    return (valor - residual) / vida;
});

function formatMonto(value: number): string {
    return new Intl.NumberFormat('es-MX', {
        style: 'currency',
        currency: form.moneda || 'MXN',
    }).format(value);
}

function onInvoiceFileChange(event: Event) {
    const input = event.target as HTMLInputElement;
    form.invoice_file = input.files?.[0] ?? null;
}
</script>

<template>
    <div class="asset-form space-y-4">
        <!-- Lo básico: lo único que hace falta para dar de alta un equipo -->
        <section
            class="space-y-5 border border-border bg-card p-4 shadow-[var(--shadow-soft)] sm:p-5"
            aria-labelledby="form-basico"
        >
            <h2 id="form-basico" class="text-sm font-semibold text-foreground">
                Lo básico
            </h2>

            <div class="grid gap-2">
                <Label>{{ mode === 'edit' ? 'Agregar fotos' : 'Fotos' }}</Label>
                <PhotoPicker
                    v-model="form.photos"
                    :max="photoMax ?? 20"
                    :error="photoError"
                />
            </div>

            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <div class="grid gap-2">
                    <Label>Tipo</Label>
                    <div class="flex gap-2">
                        <Combobox
                            v-model="form.asset_type_id"
                            :options="assetTypeOptions"
                            placeholder="Laptop, monitor…"
                            class="h-11 flex-1"
                        />
                        <Button
                            type="button"
                            variant="outline"
                            class="size-11 shrink-0"
                            aria-label="Nuevo tipo"
                            title="Nuevo tipo"
                            @click="assetTypeDialogOpen = true"
                        >
                            <Plus class="size-4" />
                        </Button>
                    </div>
                    <InputError :message="form.errors.asset_type_id" />
                </div>
                <div class="grid gap-2">
                    <Label for="asset-name">Nombre</Label>
                    <Input
                        id="asset-name"
                        v-model="form.name"
                        autocomplete="off"
                        autocapitalize="sentences"
                        enterkeyhint="next"
                        placeholder="Ej. Laptop Dell Latitude"
                        class="h-11"
                    />
                    <InputError :message="form.errors.name" />
                </div>

                <div class="grid gap-2">
                    <Label>Empresa</Label>
                    <Combobox
                        v-model="form.company_id"
                        :options="companyOptions"
                        placeholder="Elige la empresa"
                        class="h-11"
                    />
                    <InputError :message="form.errors.company_id" />
                </div>
                <div class="grid gap-2">
                    <Label>Sucursal</Label>
                    <div class="flex gap-2">
                        <Combobox
                            v-model="form.branch_id"
                            :options="branchOptions"
                            :placeholder="
                                form.company_id
                                    ? 'Elige la sucursal'
                                    : 'Primero la empresa'
                            "
                            :disabled="!form.company_id"
                            class="h-11 flex-1"
                        />
                        <Button
                            type="button"
                            variant="outline"
                            class="size-11 shrink-0"
                            :disabled="!form.company_id"
                            aria-label="Nueva sucursal"
                            title="Nueva sucursal"
                            @click="branchDialogOpen = true"
                        >
                            <Plus class="size-4" />
                        </Button>
                    </div>
                    <InputError :message="form.errors.branch_id" />
                </div>

                <div class="grid gap-2">
                    <Label for="asset-code">Clave</Label>
                    <div class="flex gap-2">
                        <Input
                            id="asset-code"
                            v-model="form.internal_code"
                            autocomplete="off"
                            autocapitalize="characters"
                            autocorrect="off"
                            spellcheck="false"
                            placeholder="CML-LAP-001"
                            class="h-11 min-w-0 flex-1 font-mono uppercase"
                        />
                        <Button
                            type="button"
                            variant="outline"
                            class="h-11"
                            :disabled="
                                !form.company_id ||
                                !form.asset_type_id ||
                                generatingCode
                            "
                            :title="
                                !form.company_id || !form.asset_type_id
                                    ? 'Elige empresa y tipo para generarla'
                                    : 'Generar clave'
                            "
                            @click="generateCode"
                        >
                            <Spinner v-if="generatingCode" />
                            <Sparkles v-else class="size-4" />
                            Generar
                        </Button>
                    </div>
                    <InputError :message="form.errors.internal_code" />
                </div>
                <div class="grid gap-2">
                    <Label>Estado</Label>
                    <Select v-model="form.status">
                        <SelectTrigger class="h-11! w-full">
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem
                                v-for="status in formOptions.statuses"
                                :key="status.value"
                                :value="status.value"
                            >
                                {{ status.label }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    <InputError :message="form.errors.status" />
                </div>

                <div class="grid gap-2 sm:col-span-2 lg:col-span-3">
                    <Label>Responsable</Label>
                    <div class="flex gap-2">
                        <Combobox
                            v-model="form.current_responsible_id"
                            :options="responsibleOptions"
                            :placeholder="
                                form.company_id
                                    ? 'Sin asignar (almacenado)'
                                    : 'Primero la empresa'
                            "
                            :disabled="!form.company_id"
                            class="h-11 flex-1"
                        />
                        <Button
                            type="button"
                            variant="outline"
                            class="size-11 shrink-0"
                            :disabled="!form.company_id"
                            aria-label="Nuevo responsable"
                            title="Nuevo responsable"
                            @click="responsibleDialogOpen = 'current'"
                        >
                            <Plus class="size-4" />
                        </Button>
                    </div>
                    <InputError :message="form.errors.current_responsible_id" />
                </div>
            </div>
        </section>

        <!-- Detalles técnicos -->
        <Collapsible
            v-model:open="technicalOpen"
            class="rounded-xl border border-border bg-card shadow-[var(--shadow-soft)]"
        >
            <CollapsibleTrigger
                class="flex min-h-14 w-full items-center gap-3 px-4 py-2.5 text-left transition-colors duration-[var(--dur-micro)] outline-none hover:bg-accent/60 focus-visible:ring-2 focus-visible:ring-ring sm:px-5"
            >
                <span class="min-w-0 flex-1">
                    <span class="block text-sm font-semibold text-foreground">
                        Detalles técnicos
                    </span>
                    <span
                        class="block truncate text-[13px] text-muted-foreground"
                    >
                        Marca, modelo, serie y notas
                    </span>
                </span>
                <ChevronDown
                    class="size-4 shrink-0 text-ink-3 transition-transform duration-[var(--dur-control)] motion-reduce:transition-none"
                    :class="technicalOpen && 'rotate-180'"
                />
            </CollapsibleTrigger>
            <CollapsibleContent>
                <div
                    class="grid gap-4 border-t border-border p-4 sm:grid-cols-2 sm:p-5 lg:grid-cols-3"
                >
                    <div class="grid gap-2">
                        <Label>Marca</Label>
                        <div class="flex gap-2">
                            <Combobox
                                v-model="form.brand_id"
                                :options="brandOptions"
                                placeholder="Opcional"
                                class="h-11 flex-1"
                            />
                            <Button
                                type="button"
                                variant="outline"
                                class="size-11 shrink-0"
                                aria-label="Nueva marca"
                                title="Nueva marca"
                                @click="brandDialogOpen = true"
                            >
                                <Plus class="size-4" />
                            </Button>
                        </div>
                        <InputError :message="form.errors.brand_id" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="asset-model">Modelo</Label>
                        <Input
                            id="asset-model"
                            v-model="form.model"
                            autocomplete="off"
                            autocorrect="off"
                            placeholder="Opcional"
                            class="h-11"
                        />
                        <InputError :message="form.errors.model" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="asset-serial">Número de serie</Label>
                        <Input
                            id="asset-serial"
                            v-model="form.serial_number"
                            autocomplete="off"
                            autocapitalize="characters"
                            autocorrect="off"
                            spellcheck="false"
                            placeholder="Opcional"
                            class="h-11 font-mono"
                        />
                        <InputError :message="form.errors.serial_number" />
                    </div>
                    <Alert
                        v-if="serialMatch"
                        variant="destructive"
                        class="sm:col-span-2 lg:col-span-3"
                    >
                        <AlertTriangle class="size-4" />
                        <AlertTitle>Esa serie ya existe</AlertTitle>
                        <AlertDescription>
                            <a
                                :href="`/activos/${serialMatch.public_id}`"
                                target="_blank"
                                class="font-medium underline"
                            >
                                {{ serialMatch.internal_code }} ·
                                {{ serialMatch.name }}
                            </a>
                        </AlertDescription>
                    </Alert>

                    <div class="grid gap-2">
                        <Label>Área</Label>
                        <div class="flex gap-2">
                            <Combobox
                                v-model="form.department_id"
                                :options="departmentOptions"
                                placeholder="Opcional"
                                class="h-11 flex-1"
                            />
                            <Button
                                type="button"
                                variant="outline"
                                class="size-11 shrink-0"
                                aria-label="Nueva área"
                                title="Nueva área"
                                @click="departmentDialogOpen = true"
                            >
                                <Plus class="size-4" />
                            </Button>
                        </div>
                        <InputError :message="form.errors.department_id" />
                    </div>
                    <div class="grid gap-2">
                        <Label>
                            Entregó
                            <HelpTip
                                text="Quién entregó físicamente el equipo o hizo la última revisión. Suele ser alguien de sistemas."
                            />
                        </Label>
                        <div class="flex gap-2">
                            <Combobox
                                v-model="form.delivered_by_responsible_id"
                                :options="responsibleOptions"
                                :placeholder="
                                    form.company_id
                                        ? 'Opcional'
                                        : 'Primero la empresa'
                                "
                                :disabled="!form.company_id"
                                class="h-11 flex-1"
                            />
                            <Button
                                type="button"
                                variant="outline"
                                class="size-11 shrink-0"
                                :disabled="!form.company_id"
                                aria-label="Nuevo responsable"
                                title="Nuevo responsable"
                                @click="responsibleDialogOpen = 'delivered'"
                            >
                                <Plus class="size-4" />
                            </Button>
                        </div>
                        <InputError
                            :message="form.errors.delivered_by_responsible_id"
                        />
                    </div>
                    <div
                        class="flex min-h-11 items-center justify-between gap-3 rounded-md border border-border px-3 py-2 sm:self-end"
                    >
                        <Label for="asset-in-inventory" class="font-normal">
                            Sigue en inventario
                        </Label>
                        <Switch
                            id="asset-in-inventory"
                            v-model="form.in_inventory"
                        />
                    </div>

                    <div class="grid gap-2">
                        <Label>Fecha de alta</Label>
                        <DatePicker
                            v-model="form.acquired_at"
                            from-today
                            class="h-11"
                        />
                        <InputError :message="form.errors.acquired_at" />
                    </div>
                    <div class="grid gap-2">
                        <Label>Última revisión</Label>
                        <DatePicker
                            v-model="form.last_reviewed_at"
                            placeholder="Opcional"
                            from-today
                            class="h-11"
                        />
                        <InputError :message="form.errors.last_reviewed_at" />
                    </div>

                    <div
                        class="grid gap-4 sm:col-span-2 lg:col-span-3 lg:grid-cols-3"
                    >
                        <div class="grid gap-2">
                            <Label for="asset-specs">Especificaciones</Label>
                            <Textarea
                                id="asset-specs"
                                v-model="form.specifications"
                                rows="2"
                                placeholder="Core i5, 16 GB RAM, 512 GB SSD"
                            />
                            <InputError :message="form.errors.specifications" />
                        </div>
                        <div class="grid gap-2">
                            <Label for="asset-components">
                                Incluye
                                <HelpTip
                                    text="Accesorios que se entregan con el equipo. Para darles seguimiento con su propio QR, regístralos como piezas."
                                />
                            </Label>
                            <Textarea
                                id="asset-components"
                                v-model="form.components"
                                rows="2"
                                placeholder="Cargador, mochila, mouse"
                            />
                            <InputError :message="form.errors.components" />
                        </div>
                        <div class="grid content-start gap-2">
                            <Label for="asset-notes">Observaciones</Label>
                            <Textarea
                                id="asset-notes"
                                v-model="form.notes"
                                rows="2"
                                placeholder="Sin contraseñas ni credenciales"
                            />
                            <InputError :message="form.errors.notes" />
                        </div>
                    </div>
                </div>
            </CollapsibleContent>
        </Collapsible>

        <!-- Compra y garantía -->
        <Collapsible
            v-model:open="purchaseOpen"
            class="rounded-xl border border-border bg-card shadow-[var(--shadow-soft)]"
        >
            <CollapsibleTrigger
                class="flex min-h-14 w-full items-center gap-3 px-4 py-2.5 text-left transition-colors duration-[var(--dur-micro)] outline-none hover:bg-accent/60 focus-visible:ring-2 focus-visible:ring-ring sm:px-5"
            >
                <span class="min-w-0 flex-1">
                    <span class="block text-sm font-semibold text-foreground">
                        Compra y garantía
                    </span>
                    <span
                        class="block truncate text-[13px] text-muted-foreground"
                    >
                        Valor, factura y garantía
                    </span>
                </span>
                <ChevronDown
                    class="size-4 shrink-0 text-ink-3 transition-transform duration-[var(--dur-control)] motion-reduce:transition-none"
                    :class="purchaseOpen && 'rotate-180'"
                />
            </CollapsibleTrigger>
            <CollapsibleContent>
                <div class="space-y-4 border-t border-border p-4 sm:p-5">
                    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        <div class="grid gap-2">
                            <Label for="asset-valor">Valor</Label>
                            <div class="flex gap-2">
                                <Input
                                    id="asset-valor"
                                    v-model="form.valor_adquisicion"
                                    type="number"
                                    inputmode="decimal"
                                    min="0"
                                    step="0.01"
                                    placeholder="0.00"
                                    class="h-11 flex-1 tabular-nums"
                                />
                                <Select v-model="form.moneda">
                                    <SelectTrigger
                                        class="h-11! w-24"
                                        aria-label="Moneda"
                                    >
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem
                                            v-for="moneda in formOptions.monedas"
                                            :key="moneda"
                                            :value="moneda"
                                            >{{ moneda }}</SelectItem
                                        >
                                    </SelectContent>
                                </Select>
                            </div>
                            <InputError
                                :message="form.errors.valor_adquisicion"
                            />
                            <InputError :message="form.errors.moneda" />
                        </div>
                        <div class="grid gap-2">
                            <Label>Fecha de compra</Label>
                            <DatePicker
                                v-model="form.purchase_date"
                                placeholder="Opcional"
                                from-today
                                class="h-11"
                            />
                            <InputError :message="form.errors.purchase_date" />
                        </div>
                        <div class="grid gap-2">
                            <Label>Garantía hasta</Label>
                            <DatePicker
                                v-model="form.garantia_hasta"
                                placeholder="Sin garantía"
                                from-today
                                class="h-11"
                            />
                            <InputError :message="form.errors.garantia_hasta" />
                        </div>
                        <div class="grid gap-2">
                            <Label>Proveedor</Label>
                            <ProveedorSelect
                                v-model="form.proveedor_id"
                                :proveedores="formOptions.proveedores"
                            />
                            <InputError :message="form.errors.proveedor_id" />
                        </div>
                        <div class="grid gap-2">
                            <Label for="asset-numero-factura"
                                >Número de factura</Label
                            >
                            <Input
                                id="asset-numero-factura"
                                v-model="form.numero_factura"
                                autocomplete="off"
                                autocapitalize="characters"
                                placeholder="Opcional"
                                maxlength="100"
                                class="h-11"
                            />
                            <InputError :message="form.errors.numero_factura" />
                        </div>
                        <div class="grid gap-2">
                            <Label for="asset-invoice-file">Factura</Label>
                            <Input
                                id="asset-invoice-file"
                                type="file"
                                accept=".pdf,image/*"
                                class="h-11 py-2"
                                @change="onInvoiceFileChange"
                            />
                            <InputError :message="form.errors.invoice_file" />
                        </div>
                        <div class="grid gap-2">
                            <Label for="asset-vida-util">
                                Vida útil (meses)
                                <HelpTip
                                    text="Meses para depreciarlo por completo en línea recta. Vacío = la del tipo de activo."
                                />
                            </Label>
                            <Input
                                id="asset-vida-util"
                                v-model="form.vida_util_meses"
                                type="number"
                                inputmode="numeric"
                                min="1"
                                max="600"
                                step="1"
                                :placeholder="
                                    vidaUtilTipo
                                        ? `${vidaUtilTipo} (del tipo)`
                                        : 'Ej. 36'
                                "
                                class="h-11 tabular-nums"
                            />
                            <InputError
                                :message="form.errors.vida_util_meses"
                            />
                        </div>
                        <div class="grid gap-2">
                            <Label for="asset-valor-residual">
                                Valor residual
                                <HelpTip
                                    text="Lo que valdrá al final de su vida útil. Vacío = se deprecia a cero."
                                />
                            </Label>
                            <Input
                                id="asset-valor-residual"
                                v-model="form.valor_residual"
                                type="number"
                                inputmode="decimal"
                                min="0"
                                step="0.01"
                                placeholder="0.00"
                                class="h-11 tabular-nums"
                            />
                            <InputError :message="form.errors.valor_residual" />
                        </div>
                        <div class="grid gap-2">
                            <Label for="asset-invoice-url"
                                >Liga de factura</Label
                            >
                            <Input
                                id="asset-invoice-url"
                                v-model="form.invoice_url"
                                type="url"
                                inputmode="url"
                                autocomplete="off"
                                autocapitalize="none"
                                placeholder="https://…"
                                class="h-11"
                            />
                            <InputError :message="form.errors.invoice_url" />
                        </div>
                    </div>
                    <p
                        v-if="depreciacionMensual !== null"
                        class="border-t border-border pt-3 text-[13px] text-muted-foreground"
                    >
                        Se deprecia
                        <span class="font-medium text-foreground tabular-nums">
                            {{ formatMonto(depreciacionMensual) }}
                        </span>
                        al mes.
                    </p>
                </div>
            </CollapsibleContent>
        </Collapsible>

        <QuickCreateBranchDialog
            v-model:open="branchDialogOpen"
            :company-id="
                typeof form.company_id === 'number'
                    ? form.company_id
                    : Number(form.company_id) || null
            "
            @created="onBranchCreated"
        />
        <QuickCreateDepartmentDialog
            v-model:open="departmentDialogOpen"
            :company-id="
                typeof form.company_id === 'number'
                    ? form.company_id
                    : Number(form.company_id) || null
            "
            @created="onDepartmentCreated"
        />
        <QuickCreateAssetTypeDialog
            v-model:open="assetTypeDialogOpen"
            @created="onAssetTypeCreated"
        />
        <QuickCreateBrandDialog
            v-model:open="brandDialogOpen"
            @created="onBrandCreated"
        />
        <QuickCreateResponsibleDialog
            :open="!!responsibleDialogOpen"
            :company-id="
                typeof form.company_id === 'number'
                    ? form.company_id
                    : Number(form.company_id) || null
            "
            :branch-id="
                typeof form.branch_id === 'number'
                    ? form.branch_id
                    : Number(form.branch_id) || null
            "
            :department-id="
                typeof form.department_id === 'number'
                    ? form.department_id
                    : Number(form.department_id) || null
            "
            @update:open="
                (value) =>
                    (responsibleDialogOpen = value
                        ? responsibleDialogOpen
                        : false)
            "
            @created="onResponsibleCreated"
        />
    </div>
</template>
