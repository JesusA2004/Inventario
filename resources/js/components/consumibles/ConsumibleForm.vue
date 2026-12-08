<script setup lang="ts">
import type { InertiaForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import Combobox from '@/components/Combobox.vue';
import HelpTip from '@/components/HelpTip.vue';
import InputError from '@/components/InputError.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Switch } from '@/components/ui/switch';
import { Textarea } from '@/components/ui/textarea';
import type {
    ConsumibleFormData,
    ConsumibleFormOptions,
} from '@/types/consumibles';

const props = defineProps<{
    form: InertiaForm<ConsumibleFormData>;
    formOptions: ConsumibleFormOptions;
    mode: 'create' | 'edit';
    companyLocked?: boolean;
}>();

const form = props.form;

const companyOptions = computed(() =>
    props.formOptions.companies.map((c) => ({
        value: c.id,
        label: `${c.name} (${c.code})`,
    })),
);

const almacenOptions = computed(() =>
    props.formOptions.almacenes.filter(
        (a) => String(a.company_id) === String(form.company_id),
    ),
);

const unidadLabel = computed(
    () =>
        props.formOptions.unidades
            .find((u) => u.value === form.unidad)
            ?.label.toLowerCase() ?? '',
);
</script>

<template>
    <div class="grid gap-8">
        <section class="grid gap-4" aria-labelledby="sec-identificacion">
            <h2
                id="sec-identificacion"
                class="text-sm font-semibold text-foreground"
            >
                Identificación
            </h2>
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <div class="grid gap-2">
                    <Label>Empresa</Label>
                    <Combobox
                        v-model="form.company_id"
                        :options="companyOptions"
                        placeholder="Selecciona una empresa"
                        :disabled="companyLocked"
                    />
                    <p
                        v-if="companyLocked"
                        class="text-xs text-muted-foreground"
                    >
                        No se puede cambiar porque el consumible ya tiene
                        movimientos.
                    </p>
                    <InputError :message="form.errors.company_id" />
                </div>
                <div class="grid gap-2">
                    <Label for="consumible-sku">
                        SKU
                        <HelpTip
                            text="Clave única del producto dentro de la empresa. Se guarda en mayúsculas."
                        />
                    </Label>
                    <Input
                        id="consumible-sku"
                        v-model="form.sku"
                        class="font-mono uppercase"
                        placeholder="Ej. HOJ-CARTA-500"
                        maxlength="50"
                    />
                    <InputError :message="form.errors.sku" />
                </div>
                <div class="grid gap-2">
                    <Label for="consumible-nombre">Nombre</Label>
                    <Input
                        id="consumible-nombre"
                        v-model="form.nombre"
                        placeholder="Ej. Caja de hojas tamaño carta"
                    />
                    <InputError :message="form.errors.nombre" />
                </div>
                <div class="grid gap-2">
                    <Label for="consumible-categoria">Categoría</Label>
                    <Input
                        id="consumible-categoria"
                        v-model="form.categoria"
                        list="consumible-categorias"
                        placeholder="Ej. Papelería"
                        maxlength="100"
                    />
                    <datalist id="consumible-categorias">
                        <option
                            v-for="categoria in formOptions.categorias"
                            :key="categoria"
                            :value="categoria"
                        />
                    </datalist>
                    <InputError :message="form.errors.categoria" />
                </div>
                <div class="grid gap-2">
                    <Label for="consumible-unidad">Unidad de medida</Label>
                    <Select v-model="form.unidad">
                        <SelectTrigger id="consumible-unidad" class="w-full">
                            <SelectValue placeholder="Selecciona una unidad" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem
                                v-for="unidad in formOptions.unidades"
                                :key="unidad.value"
                                :value="unidad.value"
                            >
                                {{ unidad.label }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    <InputError :message="form.errors.unidad" />
                </div>
                <div class="grid gap-2">
                    <Label for="consumible-marca">Marca</Label>
                    <Input
                        id="consumible-marca"
                        v-model="form.marca"
                        placeholder="Opcional"
                        maxlength="100"
                    />
                </div>
                <div class="grid gap-2 sm:col-span-2 lg:col-span-3">
                    <Label for="consumible-descripcion">Descripción</Label>
                    <Textarea
                        id="consumible-descripcion"
                        v-model="form.descripcion"
                        rows="2"
                        placeholder="Opcional. Presentación, contenido por caja, especificaciones"
                    />
                    <InputError :message="form.errors.descripcion" />
                </div>
            </div>
        </section>

        <section class="grid gap-4" aria-labelledby="sec-control">
            <h2 id="sec-control" class="text-sm font-semibold text-foreground">
                Control de existencias
            </h2>
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <div class="grid gap-2">
                    <Label for="consumible-minimo">
                        Stock mínimo
                        <HelpTip
                            text="Al llegar a esta cantidad (sumando todos los almacenes) el consumible se marca como bajo mínimo. Usa 0 para no avisar."
                        />
                    </Label>
                    <Input
                        id="consumible-minimo"
                        v-model="form.stock_minimo"
                        type="number"
                        inputmode="decimal"
                        min="0"
                        step="any"
                        class="tabular-nums"
                    />
                    <InputError :message="form.errors.stock_minimo" />
                </div>
                <div class="grid gap-2">
                    <Label for="consumible-maximo">Stock máximo</Label>
                    <Input
                        id="consumible-maximo"
                        v-model="form.stock_maximo"
                        type="number"
                        inputmode="decimal"
                        min="0"
                        step="any"
                        class="tabular-nums"
                        placeholder="Opcional"
                    />
                    <InputError :message="form.errors.stock_maximo" />
                </div>
                <div class="grid content-start gap-3">
                    <div
                        class="flex items-center justify-between gap-3 rounded-md border border-border px-3 py-2"
                    >
                        <Label for="consumible-activo" class="font-normal"
                            >Activo</Label
                        >
                        <Switch id="consumible-activo" v-model="form.activo" />
                    </div>
                    <div
                        class="flex items-center justify-between gap-3 rounded-md border border-border px-3 py-2"
                    >
                        <Label for="consumible-etiqueta" class="font-normal">
                            Requiere etiqueta en anaquel
                        </Label>
                        <Switch
                            id="consumible-etiqueta"
                            v-model="form.needs_label"
                        />
                    </div>
                </div>
            </div>
        </section>

        <section
            v-if="mode === 'create'"
            class="grid gap-4"
            aria-labelledby="sec-inicial"
        >
            <div>
                <h2
                    id="sec-inicial"
                    class="text-sm font-semibold text-foreground"
                >
                    Existencia inicial
                </h2>
                <p class="text-xs text-muted-foreground">
                    Opcional. Se registrará como la primera entrada del kárdex.
                </p>
            </div>
            <div class="grid gap-4 sm:grid-cols-3">
                <div class="grid gap-2">
                    <Label for="consumible-almacen-inicial">Almacén</Label>
                    <Select
                        v-model="form.almacen_inicial_id"
                        :disabled="!form.company_id"
                    >
                        <SelectTrigger
                            id="consumible-almacen-inicial"
                            class="w-full"
                        >
                            <SelectValue
                                :placeholder="
                                    form.company_id
                                        ? 'Selecciona un almacén'
                                        : 'Primero elige la empresa'
                                "
                            />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem
                                v-for="almacen in almacenOptions"
                                :key="almacen.id"
                                :value="String(almacen.id)"
                            >
                                {{ almacen.clave }} · {{ almacen.nombre }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    <p
                        v-if="form.company_id && almacenOptions.length === 0"
                        class="text-xs text-muted-foreground"
                    >
                        Esta empresa no tiene almacenes.
                        <a
                            href="/consumibles/almacenes"
                            class="text-primary underline-offset-4 hover:underline"
                            >Crear almacén</a
                        >
                    </p>
                    <InputError :message="form.errors.almacen_inicial_id" />
                </div>
                <div class="grid gap-2">
                    <Label for="consumible-existencia-inicial">
                        Cantidad{{ unidadLabel ? ` (${unidadLabel})` : '' }}
                    </Label>
                    <Input
                        id="consumible-existencia-inicial"
                        v-model="form.existencia_inicial"
                        type="number"
                        inputmode="decimal"
                        min="0"
                        step="any"
                        class="tabular-nums"
                        placeholder="0"
                    />
                    <InputError :message="form.errors.existencia_inicial" />
                </div>
                <div class="grid gap-2">
                    <Label for="consumible-costo-inicial">Costo unitario</Label>
                    <Input
                        id="consumible-costo-inicial"
                        v-model="form.costo_inicial"
                        type="number"
                        inputmode="decimal"
                        min="0"
                        step="0.01"
                        class="tabular-nums"
                        placeholder="Opcional"
                    />
                    <InputError :message="form.errors.costo_inicial" />
                </div>
            </div>
        </section>
    </div>
</template>
