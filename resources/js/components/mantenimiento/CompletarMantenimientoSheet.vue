<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { watch } from 'vue';
import DatePicker from '@/components/DatePicker.vue';
import InputError from '@/components/InputError.vue';
import { todayIso } from '@/components/mantenimiento/formato';
import ProveedorSelect from '@/components/mantenimiento/ProveedorSelect.vue';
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
import { Textarea } from '@/components/ui/textarea';
import type { Mantenimiento, ProveedorOption } from '@/types/mantenimiento';

const props = defineProps<{
    mantenimiento: Mantenimiento | null;
    proveedores: ProveedorOption[];
}>();

const open = defineModel<boolean>('open', { default: false });

const form = useForm<{
    realizado_en: string | null;
    diagnostico: string;
    solucion: string;
    costo: string | number;
    tecnico: string;
    proveedor_id: number | string | null;
    siguiente_mantenimiento: string | null;
}>({
    realizado_en: todayIso(),
    diagnostico: '',
    solucion: '',
    costo: '',
    tecnico: '',
    proveedor_id: null,
    siguiente_mantenimiento: null,
});

watch(open, (value) => {
    if (!value || !props.mantenimiento) {
        return;
    }

    const m = props.mantenimiento;
    form.clearErrors();
    form.realizado_en = todayIso();
    form.diagnostico = m.diagnostico ?? '';
    form.solucion = m.solucion ?? '';
    form.costo = m.costo ?? '';
    form.tecnico = m.tecnico ?? '';
    form.proveedor_id = m.proveedor_id;
    form.siguiente_mantenimiento = null;
});

function submit() {
    if (!props.mantenimiento) {
        return;
    }

    form.post(`/mantenimientos/${props.mantenimiento.id}/completar`, {
        preserveScroll: true,
        onSuccess: () => {
            open.value = false;
            form.reset();
        },
    });
}
</script>

<template>
    <Sheet v-model:open="open">
        <SheetContent class="w-full overflow-y-auto sm:max-w-lg">
            <SheetHeader>
                <SheetTitle>Completar mantenimiento</SheetTitle>
                <SheetDescription v-if="mantenimiento?.asset">
                    {{ mantenimiento.asset.internal_code }} ·
                    {{ mantenimiento.asset.name }}
                </SheetDescription>
                <SheetDescription v-else>
                    Registra qué se hizo para cerrar el mantenimiento.
                </SheetDescription>
            </SheetHeader>

            <form
                id="completar-mantenimiento-form"
                class="grid gap-4 px-4"
                @submit.prevent="submit"
            >
                <div class="grid gap-2">
                    <Label>Fecha de realización</Label>
                    <DatePicker v-model="form.realizado_en" />
                    <InputError :message="form.errors.realizado_en" />
                </div>
                <div class="grid gap-2">
                    <Label for="comp-diagnostico">Diagnóstico</Label>
                    <Textarea
                        id="comp-diagnostico"
                        v-model="form.diagnostico"
                        rows="2"
                        placeholder="Opcional"
                    />
                    <InputError :message="form.errors.diagnostico" />
                </div>
                <div class="grid gap-2">
                    <Label for="comp-solucion">Solución aplicada</Label>
                    <Textarea
                        id="comp-solucion"
                        v-model="form.solucion"
                        rows="3"
                        placeholder="Qué se hizo"
                        required
                    />
                    <InputError :message="form.errors.solucion" />
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="grid gap-2">
                        <Label for="comp-costo">Costo final</Label>
                        <Input
                            id="comp-costo"
                            v-model="form.costo"
                            type="number"
                            inputmode="decimal"
                            min="0"
                            step="0.01"
                            placeholder="0.00"
                        />
                        <InputError :message="form.errors.costo" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="comp-tecnico">Técnico</Label>
                        <Input
                            id="comp-tecnico"
                            v-model="form.tecnico"
                            placeholder="Opcional"
                        />
                        <InputError :message="form.errors.tecnico" />
                    </div>
                </div>
                <div class="grid gap-2">
                    <Label>Proveedor</Label>
                    <ProveedorSelect
                        v-model="form.proveedor_id"
                        :proveedores="proveedores"
                    />
                    <InputError :message="form.errors.proveedor_id" />
                </div>
                <div class="grid gap-2">
                    <Label>Siguiente mantenimiento</Label>
                    <DatePicker
                        v-model="form.siguiente_mantenimiento"
                        placeholder="Opcional"
                        from-today
                    />
                    <p class="text-xs text-muted-foreground">
                        Si eliges una fecha, se programará automáticamente un
                        mantenimiento preventivo.
                    </p>
                    <InputError
                        :message="form.errors.siguiente_mantenimiento"
                    />
                </div>
                <InputError
                    :message="
                        (form.errors as Record<string, string | undefined>)
                            .estado
                    "
                />
            </form>

            <SheetFooter>
                <Button
                    type="submit"
                    form="completar-mantenimiento-form"
                    :disabled="form.processing || !form.solucion"
                >
                    <Spinner v-if="form.processing" class="mr-1" />
                    Marcar como completado
                </Button>
            </SheetFooter>
        </SheetContent>
    </Sheet>
</template>
