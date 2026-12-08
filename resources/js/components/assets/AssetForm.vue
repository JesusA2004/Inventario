<script setup lang="ts">
import type { InertiaForm } from '@inertiajs/vue3';
import { AlertTriangle, ChevronDown, Sparkles } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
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
    canOverrideGrantor?: boolean;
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

// La responsiva de entrega solo aplica en el alta (al editar, cambiar de
// responsable pasa por el diálogo dedicado de la ficha) y solo cuando en
// verdad se está asignando a alguien, no al dejarlo "sin asignar".
const showResponsibilitySection = computed(
    () => props.mode === 'create' && form.current_responsible_id !== '',
);
const documentSettings = computed(
    () => options.value.documentSettingsByCompany[Number(form.company_id)],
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

// Al elegir empresa, la responsiva sigue el valor por defecto configurado
// para ella (el usuario puede seguir sobreescribiéndolo después).
watch(
    () => form.company_id,
    () => {
        form.generate_responsibility =
            documentSettings.value?.auto_generate_on_assignment ?? true;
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

const additionalOpen = ref(props.mode === 'edit');

// Datos financieros: se abre de entrada si el activo ya tiene alguno.
const financialOpen = ref(
    Boolean(
        form.valor_adquisicion ||
        form.proveedor_id ||
        form.numero_factura ||
        form.garantia_hasta ||
        form.vida_util_meses,
    ),
);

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

const photoPreviewNames = computed(() =>
    form.photos?.map((f) => f.name).join(', '),
);

function onPhotosChange(event: Event) {
    const input = event.target as HTMLInputElement;
    form.photos = input.files ? Array.from(input.files) : [];
}

function onInvoiceFileChange(event: Event) {
    const input = event.target as HTMLInputElement;
    form.invoice_file = input.files?.[0] ?? null;
}
</script>

<template>
    <div class="space-y-8">
        <!-- Ubicación -->
        <section class="space-y-4">
            <h2 class="text-sm font-semibold text-foreground">Ubicación</h2>
            <div class="grid gap-4 sm:grid-cols-3">
                <div class="grid gap-2">
                    <Label>Empresa</Label>
                    <Combobox
                        v-model="form.company_id"
                        :options="companyOptions"
                        placeholder="Selecciona una empresa"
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
                                    ? 'Selecciona una sucursal'
                                    : 'Primero selecciona una empresa'
                            "
                            :disabled="!form.company_id"
                            class="flex-1"
                        />
                        <Button
                            type="button"
                            variant="outline"
                            size="icon"
                            :disabled="!form.company_id"
                            :title="
                                form.company_id
                                    ? 'Nueva sucursal'
                                    : 'Primero selecciona una empresa'
                            "
                            @click="branchDialogOpen = true"
                        >
                            +
                        </Button>
                    </div>
                    <InputError :message="form.errors.branch_id" />
                </div>
                <div class="grid gap-2">
                    <Label>Área / departamento</Label>
                    <div class="flex gap-2">
                        <Combobox
                            v-model="form.department_id"
                            :options="departmentOptions"
                            placeholder="Opcional"
                            class="flex-1"
                        />
                        <Button
                            type="button"
                            variant="outline"
                            size="icon"
                            title="Nueva área"
                            @click="departmentDialogOpen = true"
                        >
                            +
                        </Button>
                    </div>
                </div>
            </div>
        </section>

        <!-- Identificación -->
        <section class="space-y-4">
            <h2 class="text-sm font-semibold text-foreground">
                Identificación
            </h2>
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <div class="grid gap-2">
                    <Label>Tipo de activo</Label>
                    <div class="flex gap-2">
                        <Combobox
                            v-model="form.asset_type_id"
                            :options="assetTypeOptions"
                            placeholder="Selecciona un tipo"
                            class="flex-1"
                        />
                        <Button
                            type="button"
                            variant="outline"
                            size="icon"
                            title="Nuevo tipo"
                            @click="assetTypeDialogOpen = true"
                        >
                            +
                        </Button>
                    </div>
                    <InputError :message="form.errors.asset_type_id" />
                </div>
                <div class="grid gap-2">
                    <Label for="asset-name">Nombre del dispositivo</Label>
                    <Input
                        id="asset-name"
                        v-model="form.name"
                        placeholder="Ej. Laptop Dell OptiPlex"
                    />
                    <InputError :message="form.errors.name" />
                </div>
                <div class="grid gap-2">
                    <Label>Marca</Label>
                    <div class="flex gap-2">
                        <Combobox
                            v-model="form.brand_id"
                            :options="brandOptions"
                            placeholder="Opcional"
                            class="flex-1"
                        />
                        <Button
                            type="button"
                            variant="outline"
                            size="icon"
                            title="Nueva marca"
                            @click="brandDialogOpen = true"
                        >
                            +
                        </Button>
                    </div>
                </div>
                <div class="grid gap-2">
                    <Label for="asset-model">Modelo</Label>
                    <Input
                        id="asset-model"
                        v-model="form.model"
                        placeholder="Opcional"
                    />
                </div>
                <div class="grid gap-2">
                    <Label for="asset-serial"
                        >Número de serie del fabricante</Label
                    >
                    <Input
                        id="asset-serial"
                        v-model="form.serial_number"
                        placeholder="Opcional"
                    />
                    <Alert
                        v-if="serialMatch"
                        variant="destructive"
                        class="mt-1"
                    >
                        <AlertTriangle class="size-4" />
                        <AlertTitle>Número de serie duplicado</AlertTitle>
                        <AlertDescription>
                            Ya existe un activo con este número de serie:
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
                </div>
                <div class="grid gap-2">
                    <Label for="asset-code">Clave interna</Label>
                    <div class="flex gap-2">
                        <Input
                            id="asset-code"
                            v-model="form.internal_code"
                            placeholder="Ej. CML-LAP-001"
                            class="flex-1 font-mono uppercase"
                        />
                        <Button
                            type="button"
                            variant="outline"
                            :disabled="
                                !form.company_id ||
                                !form.asset_type_id ||
                                generatingCode
                            "
                            @click="generateCode"
                        >
                            <Spinner v-if="generatingCode" class="mr-1" />
                            <Sparkles v-else class="mr-1 size-4" />
                            Generar
                        </Button>
                    </div>
                    <p
                        v-if="!form.company_id || !form.asset_type_id"
                        class="text-xs text-muted-foreground"
                    >
                        Escribe la clave a mano o selecciona empresa y tipo de
                        activo arriba para generarla automáticamente.
                    </p>
                    <InputError :message="form.errors.internal_code" />
                </div>
            </div>
        </section>

        <!-- Asignación -->
        <section class="space-y-4">
            <h2 class="text-sm font-semibold text-foreground">Asignación</h2>
            <p v-if="!form.company_id" class="text-xs text-muted-foreground">
                Selecciona una empresa en "Ubicación" para poder elegir quién
                tiene el equipo y quién lo entregó.
            </p>
            <div class="grid gap-4 sm:grid-cols-2">
                <div class="grid gap-2">
                    <Label>Responsable actual</Label>
                    <div class="flex gap-2">
                        <Combobox
                            v-model="form.current_responsible_id"
                            :options="responsibleOptions"
                            :placeholder="
                                form.company_id
                                    ? 'Opcional (almacenado)'
                                    : 'Primero selecciona una empresa'
                            "
                            :disabled="!form.company_id"
                            class="flex-1"
                        />
                        <Button
                            type="button"
                            variant="outline"
                            size="icon"
                            :disabled="!form.company_id"
                            :title="
                                form.company_id
                                    ? 'Nuevo responsable'
                                    : 'Primero selecciona una empresa'
                            "
                            @click="responsibleDialogOpen = 'current'"
                        >
                            +
                        </Button>
                    </div>
                </div>
                <div class="grid gap-2">
                    <Label>
                        Entregó / responsable de revisión
                        <HelpTip
                            text="Quién hizo la entrega física del equipo o realizó la última revisión, no necesariamente quien lo usa. Suele ser alguien de sistemas o del área que lo resguarda."
                        />
                    </Label>
                    <div class="flex gap-2">
                        <Combobox
                            v-model="form.delivered_by_responsible_id"
                            :options="responsibleOptions"
                            :placeholder="
                                form.company_id
                                    ? 'Opcional'
                                    : 'Primero selecciona una empresa'
                            "
                            :disabled="!form.company_id"
                            class="flex-1"
                        />
                        <Button
                            type="button"
                            variant="outline"
                            size="icon"
                            :disabled="!form.company_id"
                            :title="
                                form.company_id
                                    ? 'Nuevo responsable'
                                    : 'Primero selecciona una empresa'
                            "
                            @click="responsibleDialogOpen = 'delivered'"
                        >
                            +
                        </Button>
                    </div>
                </div>
            </div>

            <div
                v-if="showResponsibilitySection"
                class="grid gap-3 rounded-lg border border-border p-3"
            >
                <div class="flex items-center justify-between gap-4">
                    <div class="space-y-0.5">
                        <Label for="generate-responsibility"
                            >Generar responsiva de entrega</Label
                        >
                        <p class="text-xs text-muted-foreground">
                            Al guardar, se preparará un borrador de responsiva
                            para el responsable elegido, listo para revisar,
                            imprimir o enviar a firma.
                        </p>
                    </div>
                    <Switch
                        id="generate-responsibility"
                        v-model="form.generate_responsibility"
                    />
                </div>

                <div
                    v-if="form.generate_responsibility && canOverrideGrantor"
                    class="grid gap-3 rounded-lg border border-border bg-muted/40 p-3"
                >
                    <p class="text-xs font-medium text-muted-foreground">
                        Otorgante (por defecto:
                        {{
                            documentSettings?.default_grantor_name ??
                            'sin configurar'
                        }})
                    </p>
                    <div class="grid gap-2 sm:grid-cols-2">
                        <div class="grid gap-2">
                            <Label for="grantor-name"
                                >Nombre del otorgante</Label
                            >
                            <Input
                                id="grantor-name"
                                v-model="form.grantor_name"
                                :placeholder="
                                    documentSettings?.default_grantor_name ?? ''
                                "
                            />
                        </div>
                        <div class="grid gap-2">
                            <Label for="grantor-position"
                                >Puesto del otorgante</Label
                            >
                            <Input
                                id="grantor-position"
                                v-model="form.grantor_position"
                                :placeholder="
                                    documentSettings?.default_grantor_position ??
                                    ''
                                "
                            />
                        </div>
                    </div>
                    <InputError :message="form.errors.grantor_name" />
                </div>
                <p
                    v-else-if="form.generate_responsibility"
                    class="text-xs text-muted-foreground"
                >
                    Otorgante:
                    {{
                        documentSettings?.default_grantor_name ??
                        'sin configurar'
                    }}
                </p>
            </div>
        </section>

        <!-- Estado -->
        <section class="space-y-4">
            <h2 class="text-sm font-semibold text-foreground">Estado</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                <div class="grid gap-2">
                    <Label>Estatus</Label>
                    <Select v-model="form.status">
                        <SelectTrigger class="w-full">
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
                </div>
                <div
                    class="flex items-center justify-between rounded-lg border border-border p-3"
                >
                    <div>
                        <p class="text-sm font-medium">¿Sigue en inventario?</p>
                        <p class="text-xs text-muted-foreground">
                            Desactívalo solo si el equipo ya no está físicamente
                            en la empresa.
                        </p>
                    </div>
                    <Switch v-model="form.in_inventory" />
                </div>
            </div>
        </section>

        <!-- Fechas -->
        <section class="space-y-4">
            <h2 class="text-sm font-semibold text-foreground">Fechas</h2>
            <div class="grid gap-4 sm:grid-cols-3">
                <div class="grid gap-2">
                    <Label>Fecha de alta</Label>
                    <DatePicker v-model="form.acquired_at" from-today />
                    <InputError :message="form.errors.acquired_at" />
                </div>
                <div class="grid gap-2">
                    <Label>Fecha de compra</Label>
                    <DatePicker
                        v-model="form.purchase_date"
                        placeholder="Opcional"
                        from-today
                    />
                </div>
                <div class="grid gap-2">
                    <Label>Última revisión</Label>
                    <DatePicker
                        v-model="form.last_reviewed_at"
                        placeholder="Opcional"
                        from-today
                    />
                </div>
            </div>
        </section>

        <!-- Datos financieros y garantía -->
        <Collapsible
            v-model:open="financialOpen"
            class="rounded-xl border border-border"
        >
            <CollapsibleTrigger
                class="flex w-full items-center justify-between p-4 text-left"
            >
                <div>
                    <p class="text-sm font-semibold text-foreground">
                        Datos financieros y garantía
                    </p>
                    <p class="text-xs text-muted-foreground">
                        Valor de compra, proveedor, factura, garantía y vida
                        útil para calcular la depreciación
                    </p>
                </div>
                <ChevronDown
                    class="size-4 shrink-0 transition-transform motion-reduce:transition-none"
                    :class="financialOpen && 'rotate-180'"
                />
            </CollapsibleTrigger>
            <CollapsibleContent class="space-y-4 border-t border-border p-4">
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <div class="grid gap-2">
                        <Label for="asset-valor">Valor de adquisición</Label>
                        <div class="flex gap-2">
                            <Input
                                id="asset-valor"
                                v-model="form.valor_adquisicion"
                                type="number"
                                inputmode="decimal"
                                min="0"
                                step="0.01"
                                placeholder="0.00"
                                class="flex-1 tabular-nums"
                            />
                            <Select v-model="form.moneda">
                                <SelectTrigger class="w-24" aria-label="Moneda">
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
                        <InputError :message="form.errors.valor_adquisicion" />
                        <InputError :message="form.errors.moneda" />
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
                            placeholder="Opcional"
                            maxlength="100"
                        />
                        <InputError :message="form.errors.numero_factura" />
                    </div>
                    <div class="grid gap-2">
                        <Label>Garantía hasta</Label>
                        <DatePicker
                            v-model="form.garantia_hasta"
                            placeholder="Sin garantía"
                            from-today
                        />
                        <InputError :message="form.errors.garantia_hasta" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="asset-vida-util">
                            Vida útil (meses)
                            <HelpTip
                                text="Meses en los que el equipo se deprecia por completo en línea recta, desde la fecha de compra (o de alta si no hay fecha de compra). Si lo dejas vacío se usa la vida útil del tipo de activo."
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
                                    ? `${vidaUtilTipo} (del tipo de activo)`
                                    : 'Ej. 36'
                            "
                            class="tabular-nums"
                        />
                        <InputError :message="form.errors.vida_util_meses" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="asset-valor-residual">
                            Valor residual
                            <HelpTip
                                text="Lo que se estima que valdrá el equipo al terminar su vida útil. Déjalo vacío para depreciarlo a cero."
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
                            class="tabular-nums"
                        />
                        <InputError :message="form.errors.valor_residual" />
                    </div>
                </div>
                <p class="text-xs text-muted-foreground">
                    Método de depreciación: línea recta mensual.
                    <span v-if="depreciacionMensual !== null">
                        Se depreciará
                        <span class="font-medium text-foreground">{{
                            formatMonto(depreciacionMensual)
                        }}</span>
                        por mes.
                    </span>
                </p>
            </CollapsibleContent>
        </Collapsible>

        <!-- Información adicional -->
        <Collapsible
            v-model:open="additionalOpen"
            class="rounded-xl border border-border"
        >
            <CollapsibleTrigger
                class="flex w-full items-center justify-between p-4 text-left"
            >
                <div>
                    <p class="text-sm font-semibold text-foreground">
                        Información adicional
                    </p>
                    <p class="text-xs text-muted-foreground">
                        Componentes, especificaciones, observaciones, factura y
                        fotografías
                    </p>
                </div>
                <ChevronDown
                    class="size-4 shrink-0 transition-transform"
                    :class="additionalOpen && 'rotate-180'"
                />
            </CollapsibleTrigger>
            <CollapsibleContent class="space-y-4 border-t border-border p-4">
                <div class="grid gap-2">
                    <Label for="asset-components">
                        Componentes / incluye
                        <HelpTip
                            text="Accesorios sueltos que se entregan junto con el equipo (cargador, mochila, mouse). Si quieres darles seguimiento individual con su propio QR, regístralos como piezas en vez de solo anotarlos aquí."
                        />
                    </Label>
                    <Textarea
                        id="asset-components"
                        v-model="form.components"
                        rows="2"
                        placeholder="Ej. Cargador, mochila, mouse"
                    />
                </div>
                <div class="grid gap-2">
                    <Label for="asset-specs">
                        Especificaciones
                        <HelpTip
                            text="Ficha técnica del equipo (procesador, memoria, almacenamiento). Es texto libre, solo para consulta."
                        />
                    </Label>
                    <Textarea
                        id="asset-specs"
                        v-model="form.specifications"
                        rows="2"
                        placeholder="Ej. Core i5, 8GB RAM, 256GB SSD"
                    />
                </div>
                <div class="grid gap-2">
                    <Label for="asset-notes">Observaciones</Label>
                    <Textarea
                        id="asset-notes"
                        v-model="form.notes"
                        rows="3"
                        placeholder="No captures contraseñas ni credenciales aquí"
                    />
                    <InputError :message="form.errors.notes" />
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="grid gap-2">
                        <Label for="asset-invoice-url">Factura (URL)</Label>
                        <Input
                            id="asset-invoice-url"
                            v-model="form.invoice_url"
                            placeholder="https://..."
                        />
                        <InputError :message="form.errors.invoice_url" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="asset-invoice-file"
                            >Factura (archivo PDF o imagen)</Label
                        >
                        <Input
                            id="asset-invoice-file"
                            type="file"
                            accept=".pdf,image/*"
                            @change="onInvoiceFileChange"
                        />
                        <InputError :message="form.errors.invoice_file" />
                    </div>
                </div>
                <div class="grid gap-2">
                    <Label for="asset-photos">Fotografías</Label>
                    <Input
                        id="asset-photos"
                        type="file"
                        accept="image/*"
                        multiple
                        capture="environment"
                        @change="onPhotosChange"
                    />
                    <p
                        v-if="photoPreviewNames"
                        class="text-xs text-muted-foreground"
                    >
                        {{ photoPreviewNames }}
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
