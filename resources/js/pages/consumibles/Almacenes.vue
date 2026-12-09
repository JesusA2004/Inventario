<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { Pencil, Plus, Warehouse } from '@lucide/vue';
import { computed, ref } from 'vue';
import Combobox from '@/components/Combobox.vue';
import EmptyState from '@/components/EmptyState.vue';
import InputError from '@/components/InputError.vue';
import PageHeader from '@/components/PageHeader.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetFooter,
    SheetHeader,
    SheetTitle,
} from '@/components/ui/sheet';
import { Spinner } from '@/components/ui/spinner';
import { Switch } from '@/components/ui/switch';
import { useCan } from '@/composables/useCan';

type Almacen = {
    id: number;
    company_id: number;
    branch_id: number | null;
    nombre: string;
    clave: string;
    ubicacion: string | null;
    activo: boolean;
    company: { id: number; name: string } | null;
    branch: { id: number; name: string } | null;
    productos_con_existencia: number;
};

const props = defineProps<{
    almacenes: Almacen[];
    filters: { company_id?: string };
    formOptions: {
        companies: { id: number; name: string; code: string }[];
        branches: { id: number; name: string; company_id: number }[];
    };
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Consumibles', href: '/consumibles' },
            { title: 'Almacenes', href: '/consumibles/almacenes' },
        ],
    },
});

const { can } = useCan();
const puedeGestionar = computed(() => can('gestionar-consumibles'));

const sheetOpen = ref(false);
const editando = ref<Almacen | null>(null);

const form = useForm<{
    company_id: number | string | null;
    branch_id: number | string | null;
    nombre: string;
    clave: string;
    ubicacion: string;
    activo: boolean;
}>({
    company_id: null,
    branch_id: null,
    nombre: '',
    clave: '',
    ubicacion: '',
    activo: true,
});

const companyOptions = computed(() =>
    props.formOptions.companies.map((c) => ({
        value: c.id,
        label: `${c.name} (${c.code})`,
    })),
);

const branchOptions = computed(() =>
    props.formOptions.branches
        .filter((b) => String(b.company_id) === String(form.company_id))
        .map((b) => ({ value: b.id, label: b.name })),
);

function nuevo() {
    editando.value = null;
    form.reset();
    form.clearErrors();
    form.company_id =
        props.formOptions.companies.length === 1
            ? props.formOptions.companies[0].id
            : null;
    sheetOpen.value = true;
}

function editar(almacen: Almacen) {
    editando.value = almacen;
    form.clearErrors();
    form.company_id = almacen.company_id;
    form.branch_id = almacen.branch_id;
    form.nombre = almacen.nombre;
    form.clave = almacen.clave;
    form.ubicacion = almacen.ubicacion ?? '';
    form.activo = almacen.activo;
    sheetOpen.value = true;
}

function onBranchChange(value: string | number | null) {
    form.branch_id = value;

    const branch = props.formOptions.branches.find((b) => b.id === value);

    if (branch && !form.nombre) {
        form.nombre = branch.name;
    }
}

function submit() {
    const options = {
        preserveScroll: true,
        onSuccess: () => {
            sheetOpen.value = false;
        },
    };

    if (editando.value) {
        form.put(`/consumibles/almacenes/${editando.value.id}`, options);
    } else {
        form.post('/consumibles/almacenes', options);
    }
}
</script>

<template>
    <Head title="Almacenes" />

    <div class="flex w-full flex-col gap-5 md:gap-6">
        <PageHeader
            title="Almacenes"
            description="Dónde se guardan los consumibles"
            :count="almacenes.length"
            help-text="Un almacén puede ser una sucursal que funciona como bodega, o un espacio dentro de ella (papelería, site, bodega de limpieza)."
        >
            <template v-if="puedeGestionar" #actions>
                <Button @click="nuevo">
                    <Plus class="mr-1 size-4" />
                    Nuevo almacén
                </Button>
            </template>
        </PageHeader>

        <EmptyState
            v-if="almacenes.length === 0"
            :icon="Warehouse"
            title="Todavía no hay almacenes"
            description="Crea al menos un almacén para poder registrar existencias de consumibles."
        >
            <template v-if="puedeGestionar" #action>
                <Button @click="nuevo">
                    <Plus class="mr-1 size-4" />
                    Nuevo almacén
                </Button>
            </template>
        </EmptyState>

        <div
            v-else
            class="overflow-x-auto rounded-2xl border border-border bg-card shadow-[var(--shadow-soft)]"
        >
            <table class="w-full text-sm">
                <thead
                    class="border-b border-border bg-muted/40 text-xs text-muted-foreground"
                >
                    <tr>
                        <th scope="col" class="px-3 py-2 text-left font-medium">
                            Clave
                        </th>
                        <th scope="col" class="px-3 py-2 text-left font-medium">
                            Almacén
                        </th>
                        <th
                            scope="col"
                            class="hidden px-3 py-2 text-left font-medium md:table-cell"
                        >
                            Empresa
                        </th>
                        <th
                            scope="col"
                            class="hidden px-3 py-2 text-left font-medium md:table-cell"
                        >
                            Sucursal
                        </th>
                        <th
                            scope="col"
                            class="px-3 py-2 text-right font-medium"
                        >
                            Productos con existencia
                        </th>
                        <th v-if="puedeGestionar" scope="col" class="px-3 py-2">
                            <span class="sr-only">Acciones</span>
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="almacen in almacenes"
                        :key="almacen.id"
                        class="border-b border-border last:border-0 hover:bg-muted/40"
                    >
                        <td class="px-3 py-2 font-mono text-xs">
                            {{ almacen.clave }}
                        </td>
                        <td class="px-3 py-2">
                            <span class="font-medium">{{
                                almacen.nombre
                            }}</span>
                            <Badge
                                v-if="!almacen.activo"
                                variant="secondary"
                                class="ml-2"
                                >Inactivo</Badge
                            >
                            <p
                                v-if="almacen.ubicacion"
                                class="text-xs text-muted-foreground"
                            >
                                {{ almacen.ubicacion }}
                            </p>
                        </td>
                        <td
                            class="hidden px-3 py-2 text-muted-foreground md:table-cell"
                        >
                            {{ almacen.company?.name }}
                        </td>
                        <td
                            class="hidden px-3 py-2 text-muted-foreground md:table-cell"
                        >
                            {{ almacen.branch?.name ?? '—' }}
                        </td>
                        <td class="px-3 py-2 text-right tabular-nums">
                            {{ almacen.productos_con_existencia }}
                        </td>
                        <td
                            v-if="puedeGestionar"
                            class="px-3 py-1.5 text-right"
                        >
                            <Button
                                variant="ghost"
                                size="sm"
                                :aria-label="`Editar ${almacen.nombre}`"
                                @click="editar(almacen)"
                            >
                                <Pencil class="mr-1 size-3.5" />
                                Editar
                            </Button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <Sheet v-model:open="sheetOpen">
        <SheetContent class="w-full overflow-y-auto sm:max-w-md">
            <SheetHeader>
                <SheetTitle>{{
                    editando ? `Editar ${editando.nombre}` : 'Nuevo almacén'
                }}</SheetTitle>
                <SheetDescription>
                    La clave debe ser única dentro de la empresa.
                </SheetDescription>
            </SheetHeader>

            <form
                id="almacen-form"
                class="grid gap-4 px-4"
                @submit.prevent="submit"
            >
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
                    <Label>Sucursal que funciona como bodega</Label>
                    <Combobox
                        :model-value="form.branch_id"
                        :options="branchOptions"
                        :placeholder="
                            form.company_id
                                ? 'Opcional'
                                : 'Primero elige la empresa'
                        "
                        :disabled="!form.company_id"
                        clearable
                        @update:model-value="onBranchChange"
                    />
                    <InputError :message="form.errors.branch_id" />
                </div>
                <div class="grid gap-4 sm:grid-cols-3">
                    <div class="grid gap-2">
                        <Label for="almacen-clave">Clave</Label>
                        <Input
                            id="almacen-clave"
                            v-model="form.clave"
                            class="font-mono uppercase"
                            maxlength="30"
                            placeholder="BOD-01"
                        />
                    </div>
                    <div class="grid gap-2 sm:col-span-2">
                        <Label for="almacen-nombre">Nombre</Label>
                        <Input
                            id="almacen-nombre"
                            v-model="form.nombre"
                            placeholder="Ej. Bodega central"
                        />
                    </div>
                </div>
                <InputError :message="form.errors.clave" />
                <InputError :message="form.errors.nombre" />
                <div class="grid gap-2">
                    <Label for="almacen-ubicacion">Ubicación</Label>
                    <Input
                        id="almacen-ubicacion"
                        v-model="form.ubicacion"
                        placeholder="Opcional. Ej. Planta baja, cuarto de site"
                    />
                    <InputError :message="form.errors.ubicacion" />
                </div>
                <div
                    class="flex items-center justify-between gap-3 rounded-md border border-border px-3 py-2"
                >
                    <Label for="almacen-activo" class="font-normal">
                        Activo (acepta entradas)
                    </Label>
                    <Switch id="almacen-activo" v-model="form.activo" />
                </div>
            </form>

            <SheetFooter class="border-t border-border">
                <Button
                    type="submit"
                    form="almacen-form"
                    :disabled="form.processing"
                >
                    <Spinner v-if="form.processing" class="mr-1" />
                    {{ editando ? 'Guardar cambios' : 'Crear almacén' }}
                </Button>
            </SheetFooter>
        </SheetContent>
    </Sheet>
</template>
