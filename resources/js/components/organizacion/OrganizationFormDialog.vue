<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { ChevronDown } from '@lucide/vue';
import { computed, watch } from 'vue';
import { toast } from 'vue-sonner';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { Switch } from '@/components/ui/switch';
import type {
    BranchRow,
    CompanyRow,
    DepartmentRow,
    OrgOptions,
    OrgRow,
    OrgTab,
    PersonRow,
} from '@/types/organization';

/**
 * Alta y edición de los registros propios de Organización. Un solo diálogo:
 * los campos cambian según la pestaña. Las rutas viven bajo /organizacion y
 * el servidor rechaza cualquier registro que venga de People.
 */
const props = defineProps<{
    entity: OrgTab;
    /** Registro a editar; null para crear. */
    record: OrgRow | null;
    options: OrgOptions;
}>();

const open = defineModel<boolean>('open', { default: false });

const copy: Record<
    OrgTab,
    { create: string; edit: string; url: string; activeLabel: string }
> = {
    empresas: {
        create: 'Nueva empresa',
        edit: 'Editar empresa',
        url: '/organizacion/empresas',
        activeLabel: 'Activa',
    },
    sucursales: {
        create: 'Nueva sucursal',
        edit: 'Editar sucursal',
        url: '/organizacion/sucursales',
        activeLabel: 'Activa',
    },
    areas: {
        create: 'Nueva área',
        edit: 'Editar área',
        url: '/organizacion/areas',
        activeLabel: 'Activa',
    },
    personas: {
        create: 'Nueva persona',
        edit: 'Editar persona',
        url: '/organizacion/personas',
        activeLabel: 'Activa',
    },
};

const blank = {
    name: '',
    full_name: '',
    legal_name: '',
    code: '',
    color: '',
    company_id: null as number | null,
    branch_id: null as number | null,
    department_id: null as number | null,
    address: '',
    city: '',
    state: '',
    phone: '',
    position: '',
    email: '',
    active: true,
};

const form = useForm({ ...blank });

/** Sólo viajan los campos de la entidad; los demás no existen en su tabla. */
const fieldsByEntity: Record<OrgTab, (keyof typeof blank)[]> = {
    empresas: ['name', 'legal_name', 'code', 'color', 'active'],
    sucursales: [
        'company_id',
        'name',
        'code',
        'city',
        'state',
        'address',
        'phone',
        'active',
    ],
    areas: ['company_id', 'name', 'code', 'active'],
    personas: [
        'company_id',
        'branch_id',
        'department_id',
        'full_name',
        'position',
        'email',
        'phone',
        'active',
    ],
};

function fill() {
    form.defaults({ ...blank });
    form.reset();
    form.clearErrors();

    const record = props.record;

    if (!record) {
        // Con una sola empresa no hay nada que elegir.
        if (
            props.entity !== 'empresas' &&
            props.options.companies.length === 1
        ) {
            form.company_id = props.options.companies[0].id;
        }

        return;
    }

    form.active = record.active;

    if (props.entity === 'empresas') {
        const row = record as CompanyRow;
        form.name = row.name;
        form.legal_name = row.legal_name ?? '';
        form.code = row.code ?? '';
        form.color = row.color ?? '';
    } else if (props.entity === 'sucursales') {
        const row = record as BranchRow;
        form.company_id = row.company_id;
        form.name = row.name;
        form.code = row.code ?? '';
        form.city = row.city ?? '';
        form.state = row.state ?? '';
        form.address = row.address ?? '';
        form.phone = row.phone ?? '';
    } else if (props.entity === 'areas') {
        const row = record as DepartmentRow;
        form.company_id = row.company_id;
        form.name = row.name;
        form.code = row.code ?? '';
    } else {
        const row = record as PersonRow;
        form.company_id = row.company_id;
        form.branch_id = row.branch_id;
        form.department_id = row.department_id;
        form.full_name = row.name;
        form.position = row.position ?? '';
        form.email = row.email ?? '';
        form.phone = row.phone ?? '';
    }
}

watch(open, (value) => {
    if (value) {
        fill();
    }
});

const branchOptions = computed(() =>
    props.options.branches.filter(
        (branch) => branch.company_id === form.company_id,
    ),
);

const departmentOptions = computed(() =>
    props.options.departments.filter(
        (department) =>
            department.company_id === null ||
            department.company_id === form.company_id,
    ),
);

// Al cambiar de empresa, la sucursal y el área de otra empresa ya no aplican.
function onCompanyChange() {
    if (!branchOptions.value.some((b) => b.id === form.branch_id)) {
        form.branch_id = null;
    }

    if (!departmentOptions.value.some((d) => d.id === form.department_id)) {
        form.department_id = null;
    }
}

const returnsAssets = computed(
    () =>
        props.entity === 'personas' &&
        props.record !== null &&
        props.record.active &&
        !form.active &&
        (props.record as PersonRow).assets_count > 0,
);

function submit() {
    const fields = fieldsByEntity[props.entity];

    form.transform((data) =>
        Object.fromEntries(
            fields.map((field) => {
                const value = data[field];

                return [field, value === '' ? null : value];
            }),
        ),
    );

    const options = {
        preserveScroll: true,
        onSuccess: () => {
            open.value = false;
        },
        onError: (errors: Record<string, string>) => {
            // Errores que no pertenecen a un campo visible.
            const loose = Object.entries(errors).find(
                ([key]) => !fields.includes(key as keyof typeof blank),
            );

            if (loose) {
                toast.error(loose[1]);
            }
        },
    };

    if (props.record) {
        form.put(`${copy[props.entity].url}/${props.record.id}`, options);
    } else {
        form.post(copy[props.entity].url, options);
    }
}

const selectClass =
    'h-9 w-full min-w-0 appearance-none rounded-md border border-input bg-card px-3 pr-9 text-sm text-foreground transition-[border-color,box-shadow] duration-(--dur-control) outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/20 disabled:opacity-50 aria-invalid:border-destructive pointer-coarse:min-h-11 pointer-coarse:text-base';
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>{{
                    record ? copy[entity].edit : copy[entity].create
                }}</DialogTitle>
                <DialogDescription>
                    Registro propio de Inventario; no se envía a People.
                </DialogDescription>
            </DialogHeader>

            <form class="grid gap-4" novalidate @submit.prevent="submit">
                <!-- Empresa a la que pertenece -->
                <div v-if="entity !== 'empresas'" class="grid gap-2">
                    <Label for="org-company"
                        >Empresa<span
                            v-if="entity === 'areas'"
                            class="font-normal text-ink-3"
                        >
                            (opcional)</span
                        ></Label
                    >
                    <div class="relative">
                        <select
                            id="org-company"
                            v-model="form.company_id"
                            :class="selectClass"
                            :aria-invalid="!!form.errors.company_id"
                            @change="onCompanyChange"
                        >
                            <option :value="null">
                                {{
                                    entity === 'areas'
                                        ? 'Todas las empresas'
                                        : 'Selecciona una empresa'
                                }}
                            </option>
                            <option
                                v-for="company in options.companies"
                                :key="company.id"
                                :value="company.id"
                            >
                                {{ company.name }}
                            </option>
                        </select>
                        <ChevronDown
                            class="pointer-events-none absolute top-1/2 right-3 size-4 -translate-y-1/2 text-ink-3"
                            aria-hidden="true"
                        />
                    </div>
                    <InputError :message="form.errors.company_id" />
                </div>

                <!-- Nombre -->
                <div v-if="entity === 'personas'" class="grid gap-2">
                    <Label for="org-full-name">Nombre completo</Label>
                    <Input
                        id="org-full-name"
                        v-model="form.full_name"
                        autocomplete="off"
                        :aria-invalid="!!form.errors.full_name"
                    />
                    <InputError :message="form.errors.full_name" />
                </div>
                <div
                    v-else
                    class="grid gap-4 sm:grid-cols-[minmax(0,1fr)_8rem]"
                >
                    <div class="grid gap-2">
                        <Label for="org-name">Nombre</Label>
                        <Input
                            id="org-name"
                            v-model="form.name"
                            autocomplete="off"
                            :aria-invalid="!!form.errors.name"
                        />
                        <InputError :message="form.errors.name" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="org-code"
                            >Código<span
                                v-if="entity === 'areas'"
                                class="font-normal text-ink-3"
                            >
                                (opc.)</span
                            ></Label
                        >
                        <Input
                            id="org-code"
                            v-model="form.code"
                            autocomplete="off"
                            class="uppercase"
                            :maxlength="entity === 'empresas' ? 10 : 20"
                            :aria-invalid="!!form.errors.code"
                        />
                        <InputError :message="form.errors.code" />
                    </div>
                </div>

                <!-- Empresa -->
                <template v-if="entity === 'empresas'">
                    <div class="grid gap-2">
                        <Label for="org-legal-name"
                            >Razón social
                            <span class="font-normal text-ink-3"
                                >(opcional)</span
                            ></Label
                        >
                        <Input
                            id="org-legal-name"
                            v-model="form.legal_name"
                            autocomplete="off"
                        />
                        <InputError :message="form.errors.legal_name" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="org-color"
                            >Color
                            <span class="font-normal text-ink-3"
                                >(opcional)</span
                            ></Label
                        >
                        <div class="flex items-center gap-2">
                            <input
                                id="org-color"
                                type="color"
                                :value="form.color || '#64748b'"
                                class="h-9 w-14 shrink-0 cursor-pointer rounded-md border border-input bg-card p-1 pointer-coarse:h-11"
                                @input="
                                    form.color = (
                                        $event.target as HTMLInputElement
                                    ).value
                                "
                            />
                            <span
                                class="flex-1 text-sm text-muted-foreground tabular-nums"
                                >{{ form.color || 'Sin color' }}</span
                            >
                            <Button
                                v-if="form.color"
                                type="button"
                                variant="ghost"
                                size="sm"
                                @click="form.color = ''"
                            >
                                Quitar
                            </Button>
                        </div>
                        <InputError :message="form.errors.color" />
                    </div>
                </template>

                <!-- Sucursal -->
                <template v-else-if="entity === 'sucursales'">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="grid gap-2">
                            <Label for="org-city">Ciudad</Label>
                            <Input
                                id="org-city"
                                v-model="form.city"
                                autocomplete="off"
                            />
                            <InputError :message="form.errors.city" />
                        </div>
                        <div class="grid gap-2">
                            <Label for="org-state">Estado</Label>
                            <Input
                                id="org-state"
                                v-model="form.state"
                                autocomplete="off"
                            />
                            <InputError :message="form.errors.state" />
                        </div>
                    </div>
                    <div class="grid gap-2">
                        <Label for="org-address">Dirección</Label>
                        <Input
                            id="org-address"
                            v-model="form.address"
                            autocomplete="off"
                        />
                        <InputError :message="form.errors.address" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="org-phone">Teléfono</Label>
                        <Input
                            id="org-phone"
                            v-model="form.phone"
                            type="tel"
                            inputmode="tel"
                            autocomplete="off"
                        />
                        <InputError :message="form.errors.phone" />
                    </div>
                </template>

                <!-- Persona -->
                <template v-else-if="entity === 'personas'">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="grid gap-2">
                            <Label for="org-branch">Sucursal</Label>
                            <div class="relative">
                                <select
                                    id="org-branch"
                                    v-model="form.branch_id"
                                    :class="selectClass"
                                    :disabled="!form.company_id"
                                >
                                    <option :value="null">Sin sucursal</option>
                                    <option
                                        v-for="branch in branchOptions"
                                        :key="branch.id"
                                        :value="branch.id"
                                    >
                                        {{ branch.name }}
                                    </option>
                                </select>
                                <ChevronDown
                                    class="pointer-events-none absolute top-1/2 right-3 size-4 -translate-y-1/2 text-ink-3"
                                    aria-hidden="true"
                                />
                            </div>
                            <InputError :message="form.errors.branch_id" />
                        </div>
                        <div class="grid gap-2">
                            <Label for="org-department">Área</Label>
                            <div class="relative">
                                <select
                                    id="org-department"
                                    v-model="form.department_id"
                                    :class="selectClass"
                                    :disabled="!form.company_id"
                                >
                                    <option :value="null">Sin área</option>
                                    <option
                                        v-for="department in departmentOptions"
                                        :key="department.id"
                                        :value="department.id"
                                    >
                                        {{ department.name }}
                                    </option>
                                </select>
                                <ChevronDown
                                    class="pointer-events-none absolute top-1/2 right-3 size-4 -translate-y-1/2 text-ink-3"
                                    aria-hidden="true"
                                />
                            </div>
                            <InputError :message="form.errors.department_id" />
                        </div>
                    </div>
                    <div class="grid gap-2">
                        <Label for="org-position">Puesto</Label>
                        <Input
                            id="org-position"
                            v-model="form.position"
                            autocomplete="off"
                        />
                        <InputError :message="form.errors.position" />
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="grid gap-2">
                            <Label for="org-email">Correo</Label>
                            <Input
                                id="org-email"
                                v-model="form.email"
                                type="email"
                                inputmode="email"
                                autocomplete="off"
                                :aria-invalid="!!form.errors.email"
                            />
                            <InputError :message="form.errors.email" />
                        </div>
                        <div class="grid gap-2">
                            <Label for="org-person-phone">Teléfono</Label>
                            <Input
                                id="org-person-phone"
                                v-model="form.phone"
                                type="tel"
                                inputmode="tel"
                                autocomplete="off"
                            />
                            <InputError :message="form.errors.phone" />
                        </div>
                    </div>
                </template>

                <label
                    class="flex min-h-11 cursor-pointer items-center justify-between gap-3 rounded-md border border-border px-3"
                >
                    <span class="text-sm font-medium text-foreground">{{
                        copy[entity].activeLabel
                    }}</span>
                    <Switch v-model="form.active" />
                </label>
                <p v-if="returnsAssets" class="-mt-2 text-sm text-warning">
                    Al darla de baja, sus
                    {{ (record as PersonRow).assets_count }} activos regresan a
                    la empresa, sin responsable.
                </p>

                <DialogFooter>
                    <Button
                        type="button"
                        variant="outline"
                        :disabled="form.processing"
                        @click="open = false"
                    >
                        Cancelar
                    </Button>
                    <Button type="submit" :disabled="form.processing">
                        <Spinner v-if="form.processing" />
                        {{ record ? 'Guardar cambios' : 'Crear' }}
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
