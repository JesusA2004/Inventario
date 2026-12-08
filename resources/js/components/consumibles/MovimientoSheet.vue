<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed, watch } from 'vue';
import Combobox from '@/components/Combobox.vue';
import {
    formatCantidad,
    formatMoney,
    nuevaClaveIdempotencia,
} from '@/components/consumibles/formato';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { RadioGroup, RadioGroupItem } from '@/components/ui/radio-group';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetFooter,
    SheetHeader,
    SheetTitle,
} from '@/components/ui/sheet';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import type {
    ConsumibleDetalle,
    ExistenciaAlmacen,
    TipoOperacion,
} from '@/types/consumibles';

const props = defineProps<{
    tipo: TipoOperacion;
    consumible: ConsumibleDetalle;
    existencias: ExistenciaAlmacen[];
    responsables: { id: number; full_name: string }[];
    departments: { id: number; name: string }[];
    almacenInicial?: number | null;
}>();

const open = defineModel<boolean>('open', { default: false });

const textos: Record<
    TipoOperacion,
    { titulo: string; descripcion: string; boton: string; ruta: string }
> = {
    entrada: {
        titulo: 'Registrar entrada',
        descripcion:
            'Suma existencias al almacén. Si capturas el costo, se recalcula el costo promedio.',
        boton: 'Registrar entrada',
        ruta: 'entradas',
    },
    salida: {
        titulo: 'Registrar salida',
        descripcion:
            'Resta existencias del almacén. No se permite retirar más de lo disponible.',
        boton: 'Registrar salida',
        ruta: 'salidas',
    },
    ajuste: {
        titulo: 'Ajustar existencia',
        descripcion:
            'Corrige la existencia del sistema. El motivo queda en el kárdex y no se puede borrar.',
        boton: 'Registrar ajuste',
        ruta: 'ajustes',
    },
    transferencia: {
        titulo: 'Transferir entre almacenes',
        descripcion:
            'Mueve existencias de un almacén a otro de la misma empresa en una sola operación.',
        boton: 'Registrar transferencia',
        ruta: 'transferencias',
    },
};

const texto = computed(() => textos[props.tipo]);

type Form = {
    almacen_id: string;
    almacen_destino_id: string;
    cantidad: string;
    costo_unitario: string;
    referencia: string;
    motivo: string;
    responsable_id: number | string | null;
    department_id: number | string | null;
    modo: 'conteo' | 'diferencia';
    direccion: 'positivo' | 'negativo';
    conteo: string;
    clave_idempotencia: string;
};

const form = useForm<Form>({
    almacen_id: '',
    almacen_destino_id: '',
    cantidad: '',
    costo_unitario: '',
    referencia: '',
    motivo: '',
    responsable_id: null,
    department_id: null,
    modo: 'conteo',
    direccion: 'negativo',
    conteo: '',
    clave_idempotencia: '',
});

// Cada vez que se abre el panel se prepara un intento nuevo con su propia
// clave de idempotencia: si el usuario hace doble clic o el navegador
// reenvía, el servidor reconoce la clave y no duplica el movimiento.
watch(open, (value) => {
    if (!value) {
        return;
    }

    form.reset();
    form.clearErrors();
    form.clave_idempotencia = nuevaClaveIdempotencia();

    const inicial =
        props.almacenInicial ??
        (props.existencias.length === 1
            ? props.existencias[0].almacen_id
            : null);

    form.almacen_id = inicial ? String(inicial) : '';
});

const almacenesOrigen = computed(() =>
    props.tipo === 'entrada'
        ? props.existencias.filter((e) => e.activo !== false)
        : props.existencias,
);
const almacenesDestino = computed(() =>
    props.existencias.filter(
        (e) => e.activo !== false && String(e.almacen_id) !== form.almacen_id,
    ),
);

const disponible = computed(
    () =>
        props.existencias.find((e) => String(e.almacen_id) === form.almacen_id)
            ?.cantidad ?? null,
);

const cantidadNumero = computed(() => Number(form.cantidad) || 0);

const excede = computed(
    () =>
        (props.tipo === 'salida' ||
            props.tipo === 'transferencia' ||
            (props.tipo === 'ajuste' &&
                form.modo === 'diferencia' &&
                form.direccion === 'negativo')) &&
        disponible.value !== null &&
        cantidadNumero.value > disponible.value,
);

const diferenciaConteo = computed(() => {
    if (form.conteo === '' || disponible.value === null) {
        return null;
    }

    return Number(form.conteo) - disponible.value;
});

const nuevoCostoPromedio = computed(() => {
    if (props.tipo !== 'entrada' || form.costo_unitario === '') {
        return null;
    }

    const stock = props.consumible.stock_total;
    const costo = Number(form.costo_unitario);
    const cantidad = cantidadNumero.value;

    if (!cantidad) {
        return null;
    }

    if (stock <= 0) {
        return costo;
    }

    return (
        (stock * props.consumible.costo_promedio + cantidad * costo) /
        (stock + cantidad)
    );
});

const responsableOptions = computed(() =>
    props.responsables.map((r) => ({ value: r.id, label: r.full_name })),
);
const departmentOptions = computed(() =>
    props.departments.map((d) => ({ value: d.id, label: d.name })),
);

function etiquetaAlmacen(e: ExistenciaAlmacen): string {
    return `${e.clave ? `${e.clave} · ` : ''}${e.almacen ?? ''}`;
}

function submit() {
    form.transform((data) => {
        const base = {
            almacen_id: data.almacen_id,
            clave_idempotencia: data.clave_idempotencia,
        };

        switch (props.tipo) {
            case 'entrada':
                return {
                    ...base,
                    cantidad: data.cantidad,
                    costo_unitario: data.costo_unitario || null,
                    referencia: data.referencia || null,
                    motivo: data.motivo || null,
                };
            case 'salida':
                return {
                    ...base,
                    cantidad: data.cantidad,
                    responsable_id: data.responsable_id || null,
                    department_id: data.department_id || null,
                    referencia: data.referencia || null,
                    motivo: data.motivo || null,
                };
            case 'ajuste':
                return {
                    ...base,
                    modo: data.modo,
                    direccion:
                        data.modo === 'diferencia' ? data.direccion : null,
                    cantidad: data.modo === 'diferencia' ? data.cantidad : null,
                    conteo: data.modo === 'conteo' ? data.conteo : null,
                    motivo: data.motivo,
                };
            case 'transferencia':
                return {
                    ...base,
                    almacen_destino_id: data.almacen_destino_id,
                    cantidad: data.cantidad,
                    referencia: data.referencia || null,
                    motivo: data.motivo || null,
                };
        }
    }).post(`/consumibles/${props.consumible.public_id}/${texto.value.ruta}`, {
        preserveScroll: true,
        onSuccess: () => {
            open.value = false;
        },
    });
}
</script>

<template>
    <Sheet v-model:open="open">
        <SheetContent class="w-full overflow-y-auto sm:max-w-md">
            <SheetHeader>
                <SheetTitle>{{ texto.titulo }}</SheetTitle>
                <SheetDescription>
                    <span class="font-mono">{{ consumible.sku }}</span> ·
                    {{ consumible.nombre }}
                </SheetDescription>
            </SheetHeader>

            <form
                id="movimiento-consumible-form"
                class="grid gap-5 px-4"
                @submit.prevent="submit"
            >
                <p class="text-sm text-muted-foreground">
                    {{ texto.descripcion }}
                </p>

                <div class="grid gap-2">
                    <Label for="mov-almacen">
                        {{
                            tipo === 'transferencia'
                                ? 'Almacén de origen'
                                : 'Almacén'
                        }}
                    </Label>
                    <Select v-model="form.almacen_id">
                        <SelectTrigger id="mov-almacen" class="w-full">
                            <SelectValue placeholder="Selecciona un almacén" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem
                                v-for="e in almacenesOrigen"
                                :key="e.almacen_id"
                                :value="String(e.almacen_id)"
                            >
                                <span>{{ etiquetaAlmacen(e) }}</span>
                                <span
                                    class="ml-auto pl-3 text-xs text-muted-foreground tabular-nums"
                                    >{{ formatCantidad(e.cantidad) }}</span
                                >
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    <p
                        v-if="disponible !== null"
                        class="text-xs text-muted-foreground"
                    >
                        Existencia actual:
                        <span class="font-medium text-foreground tabular-nums">
                            {{ formatCantidad(disponible) }}
                            {{ consumible.unidad_label.toLowerCase() }}
                        </span>
                    </p>
                    <p
                        v-if="almacenesOrigen.length === 0"
                        class="text-xs text-muted-foreground"
                    >
                        Esta empresa no tiene almacenes activos. Créalos en
                        <a
                            href="/consumibles/almacenes"
                            class="text-primary underline-offset-4 hover:underline"
                            >Almacenes</a
                        >.
                    </p>
                    <InputError :message="form.errors.almacen_id" />
                </div>

                <div v-if="tipo === 'transferencia'" class="grid gap-2">
                    <Label for="mov-destino">Almacén de destino</Label>
                    <Select v-model="form.almacen_destino_id">
                        <SelectTrigger id="mov-destino" class="w-full">
                            <SelectValue placeholder="Selecciona el destino" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem
                                v-for="e in almacenesDestino"
                                :key="e.almacen_id"
                                :value="String(e.almacen_id)"
                            >
                                {{ etiquetaAlmacen(e) }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    <InputError :message="form.errors.almacen_destino_id" />
                </div>

                <template v-if="tipo === 'ajuste'">
                    <fieldset class="grid gap-2">
                        <legend class="mb-2 text-sm font-medium">
                            Tipo de ajuste
                        </legend>
                        <RadioGroup
                            v-model="form.modo"
                            class="grid gap-2 sm:grid-cols-2"
                        >
                            <Label
                                for="modo-conteo"
                                class="flex cursor-pointer items-start gap-2 rounded-md border border-border p-3 font-normal has-[[data-state=checked]]:border-primary"
                            >
                                <RadioGroupItem
                                    id="modo-conteo"
                                    value="conteo"
                                    class="mt-0.5"
                                />
                                <span class="grid gap-0.5">
                                    <span class="text-sm font-medium"
                                        >Por conteo físico</span
                                    >
                                    <span class="text-xs text-muted-foreground"
                                        >Capturas lo que contaste y se ajusta la
                                        diferencia.</span
                                    >
                                </span>
                            </Label>
                            <Label
                                for="modo-diferencia"
                                class="flex cursor-pointer items-start gap-2 rounded-md border border-border p-3 font-normal has-[[data-state=checked]]:border-primary"
                            >
                                <RadioGroupItem
                                    id="modo-diferencia"
                                    value="diferencia"
                                    class="mt-0.5"
                                />
                                <span class="grid gap-0.5">
                                    <span class="text-sm font-medium"
                                        >Por cantidad</span
                                    >
                                    <span class="text-xs text-muted-foreground"
                                        >Sumas o restas una cantidad
                                        exacta.</span
                                    >
                                </span>
                            </Label>
                        </RadioGroup>
                    </fieldset>

                    <div v-if="form.modo === 'conteo'" class="grid gap-2">
                        <Label for="mov-conteo">Cantidad contada</Label>
                        <Input
                            id="mov-conteo"
                            v-model="form.conteo"
                            type="number"
                            inputmode="decimal"
                            min="0"
                            step="any"
                            class="tabular-nums"
                        />
                        <p
                            v-if="diferenciaConteo !== null"
                            class="text-xs"
                            :class="
                                diferenciaConteo === 0
                                    ? 'text-muted-foreground'
                                    : 'text-foreground'
                            "
                        >
                            {{
                                diferenciaConteo === 0
                                    ? 'Coincide con el sistema; no hay nada que ajustar.'
                                    : `Se registrará un ajuste ${diferenciaConteo > 0 ? 'positivo' : 'negativo'} de ${formatCantidad(Math.abs(diferenciaConteo))}.`
                            }}
                        </p>
                        <InputError :message="form.errors.conteo" />
                    </div>

                    <div v-else class="grid gap-4 sm:grid-cols-2">
                        <div class="grid gap-2">
                            <Label for="mov-direccion">Sentido</Label>
                            <Select v-model="form.direccion">
                                <SelectTrigger
                                    id="mov-direccion"
                                    class="w-full"
                                >
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="negativo"
                                        >Restar existencia</SelectItem
                                    >
                                    <SelectItem value="positivo"
                                        >Sumar existencia</SelectItem
                                    >
                                </SelectContent>
                            </Select>
                            <InputError :message="form.errors.direccion" />
                        </div>
                        <div class="grid gap-2">
                            <Label for="mov-cantidad-ajuste">Cantidad</Label>
                            <Input
                                id="mov-cantidad-ajuste"
                                v-model="form.cantidad"
                                type="number"
                                inputmode="decimal"
                                min="0"
                                step="any"
                                class="tabular-nums"
                                :aria-invalid="excede || !!form.errors.cantidad"
                            />
                        </div>
                    </div>
                </template>

                <div v-else class="grid gap-4 sm:grid-cols-2">
                    <div class="grid gap-2">
                        <Label for="mov-cantidad">
                            Cantidad ({{
                                consumible.unidad_label.toLowerCase()
                            }})
                        </Label>
                        <Input
                            id="mov-cantidad"
                            v-model="form.cantidad"
                            type="number"
                            inputmode="decimal"
                            min="0"
                            step="any"
                            class="tabular-nums"
                            :aria-invalid="excede || !!form.errors.cantidad"
                            autofocus
                        />
                    </div>
                    <div v-if="tipo === 'entrada'" class="grid gap-2">
                        <Label for="mov-costo">Costo unitario</Label>
                        <Input
                            id="mov-costo"
                            v-model="form.costo_unitario"
                            type="number"
                            inputmode="decimal"
                            min="0"
                            step="0.01"
                            class="tabular-nums"
                            placeholder="Opcional"
                        />
                        <InputError :message="form.errors.costo_unitario" />
                    </div>
                </div>

                <div class="-mt-3 grid gap-1">
                    <p
                        v-if="excede"
                        class="text-sm text-destructive"
                        role="alert"
                    >
                        La cantidad supera la existencia disponible ({{
                            formatCantidad(disponible)
                        }}).
                    </p>
                    <InputError :message="form.errors.cantidad" />
                    <p
                        v-if="nuevoCostoPromedio !== null"
                        class="text-xs text-muted-foreground"
                    >
                        Costo promedio:
                        {{ formatMoney(consumible.costo_promedio) }} →
                        <span class="font-medium text-foreground">{{
                            formatMoney(nuevoCostoPromedio)
                        }}</span>
                    </p>
                </div>

                <template v-if="tipo === 'salida'">
                    <div class="grid gap-2">
                        <Label>Entregado a</Label>
                        <Combobox
                            v-model="form.responsable_id"
                            :options="responsableOptions"
                            placeholder="Opcional"
                            search-placeholder="Buscar responsable..."
                            clearable
                        />
                        <InputError :message="form.errors.responsable_id" />
                    </div>
                    <div class="grid gap-2">
                        <Label>Área que consume</Label>
                        <Combobox
                            v-model="form.department_id"
                            :options="departmentOptions"
                            placeholder="Opcional"
                            search-placeholder="Buscar área..."
                            clearable
                        />
                        <InputError :message="form.errors.department_id" />
                    </div>
                </template>

                <div v-if="tipo !== 'ajuste'" class="grid gap-2">
                    <Label for="mov-referencia">
                        {{
                            tipo === 'entrada'
                                ? 'Factura o remisión'
                                : 'Folio o vale'
                        }}
                    </Label>
                    <Input
                        id="mov-referencia"
                        v-model="form.referencia"
                        placeholder="Opcional"
                        maxlength="100"
                    />
                    <InputError :message="form.errors.referencia" />
                </div>

                <div class="grid gap-2">
                    <Label for="mov-motivo">
                        {{ tipo === 'ajuste' ? 'Motivo del ajuste' : 'Nota' }}
                    </Label>
                    <Textarea
                        id="mov-motivo"
                        v-model="form.motivo"
                        rows="3"
                        :placeholder="
                            tipo === 'ajuste'
                                ? 'Ej. Conteo físico mensual, merma por humedad'
                                : 'Opcional'
                        "
                        :required="tipo === 'ajuste'"
                    />
                    <InputError :message="form.errors.motivo" />
                    <InputError
                        :message="
                            (form.errors as Record<string, string | undefined>)
                                .consumible
                        "
                    />
                </div>
            </form>

            <SheetFooter class="border-t border-border">
                <Button
                    type="submit"
                    form="movimiento-consumible-form"
                    :disabled="form.processing || excede || !form.almacen_id"
                >
                    <Spinner v-if="form.processing" class="mr-1" />
                    {{ texto.boton }}
                </Button>
            </SheetFooter>
        </SheetContent>
    </Sheet>
</template>
