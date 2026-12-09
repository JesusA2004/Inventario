<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { Search } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import Combobox from '@/components/Combobox.vue';
import DatePicker from '@/components/DatePicker.vue';
import InputError from '@/components/InputError.vue';
import { todayIso } from '@/components/mantenimiento/formato';
import ProveedorSelect from '@/components/mantenimiento/ProveedorSelect.vue';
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
import { getJson } from '@/lib/http';
import type {
    Mantenimiento,
    MantenimientoOptions,
} from '@/types/mantenimiento';

type AssetPreset = { id: number; internal_code: string; name: string };
type AssetResult = AssetPreset & {
    public_id: string;
    asset_type: string | null;
};

const props = withDefaults(
    defineProps<{
        options: MantenimientoOptions;
        mantenimiento?: Mantenimiento | null;
        asset?: AssetPreset | null;
    }>(),
    { mantenimiento: null, asset: null },
);

const open = defineModel<boolean>('open', { default: false });

const editando = computed(() => props.mantenimiento !== null);

type FormData = {
    asset_id: number | string | null;
    tipo: string;
    programado_para: string | null;
    proveedor_id: number | string | null;
    tecnico: string;
    costo: string | number;
    descripcion: string;
};

const form = useForm<FormData>({
    asset_id: null,
    tipo: 'preventivo',
    programado_para: todayIso(),
    proveedor_id: null,
    tecnico: '',
    costo: '',
    descripcion: '',
});

function llenar() {
    const m = props.mantenimiento;
    form.clearErrors();
    form.asset_id = props.asset?.id ?? m?.asset?.id ?? null;
    form.tipo = m?.tipo.value ?? 'preventivo';
    form.programado_para = m?.programado_para ?? todayIso();
    form.proveedor_id = m?.proveedor_id ?? null;
    form.tecnico = m?.tecnico ?? '';
    form.costo = m?.costo ?? '';
    form.descripcion = m?.descripcion ?? '';
}

// Buscador de activos (solo cuando no viene uno preseleccionado).
const assetSearch = ref('');
const assetResults = ref<AssetResult[]>([]);
const loadingAssets = ref(false);
let searchTimeout: ReturnType<typeof setTimeout> | undefined;

async function buscarActivos() {
    loadingAssets.value = true;

    try {
        assetResults.value = await getJson<AssetResult[]>('/activos/buscar', {
            q: assetSearch.value || undefined,
            in_inventory_only: 1,
        });
    } finally {
        loadingAssets.value = false;
    }
}

watch(assetSearch, () => {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(buscarActivos, 300);
});

const assetOptions = computed(() =>
    assetResults.value.map((a) => ({
        value: a.id,
        label: `${a.internal_code} · ${a.name}`,
        description: a.asset_type ?? undefined,
    })),
);

watch(open, (value) => {
    if (!value) {
        return;
    }

    llenar();

    if (!props.asset && !editando.value) {
        buscarActivos();
    }
});

function submit() {
    const opciones = {
        preserveScroll: true,
        onSuccess: () => {
            open.value = false;
            form.reset();
        },
    };

    if (props.mantenimiento) {
        form.transform((data) => {
            // eslint-disable-next-line @typescript-eslint/no-unused-vars
            const { asset_id, ...rest } = data;

            return rest;
        }).put(`/mantenimientos/${props.mantenimiento.id}`, opciones);

        return;
    }

    form.transform((data) => data).post('/mantenimientos', opciones);
}
</script>

<template>
    <Sheet v-model:open="open">
        <SheetContent class="w-full gap-0 sm:max-w-lg">
            <SheetHeader>
                <SheetTitle>{{
                    editando
                        ? 'Editar mantenimiento'
                        : 'Programar mantenimiento'
                }}</SheetTitle>
                <SheetDescription>
                    <template v-if="asset">
                        {{ asset.internal_code }} · {{ asset.name }}
                    </template>
                    <template v-else-if="mantenimiento?.asset">
                        {{ mantenimiento.asset.internal_code }} ·
                        {{ mantenimiento.asset.name }}
                    </template>
                    <template v-else>
                        Elige el activo y la fecha en que se atenderá.
                    </template>
                </SheetDescription>
            </SheetHeader>

            <form
                id="mantenimiento-form"
                class="grid min-h-0 flex-1 content-start gap-4 overflow-y-auto px-4 pb-5"
                @submit.prevent="submit"
            >
                <div v-if="!asset && !editando" class="grid gap-2">
                    <Label for="mant-asset-search">Activo</Label>
                    <div class="relative">
                        <Search
                            class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-ink-3"
                        />
                        <Input
                            id="mant-asset-search"
                            v-model="assetSearch"
                            type="search"
                            inputmode="search"
                            autocomplete="off"
                            enterkeyhint="search"
                            class="h-11 pl-9"
                            placeholder="Buscar por clave, nombre o serie"
                        />
                    </div>
                    <Combobox
                        v-model="form.asset_id"
                        :options="assetOptions"
                        :loading="loadingAssets"
                        placeholder="Selecciona un activo"
                        class="h-11"
                        search-placeholder="Filtrar resultados..."
                        empty-text="Sin activos con esa búsqueda."
                    />
                    <InputError :message="form.errors.asset_id" />
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="grid gap-2">
                        <Label for="mant-tipo">Tipo</Label>
                        <Select v-model="form.tipo">
                            <SelectTrigger id="mant-tipo" class="h-11! w-full">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="tipo in options.tipos"
                                    :key="tipo.value"
                                    :value="tipo.value"
                                >
                                    {{ tipo.label }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <InputError :message="form.errors.tipo" />
                    </div>
                    <div class="grid gap-2">
                        <Label>Fecha programada</Label>
                        <DatePicker
                            v-model="form.programado_para"
                            from-today
                            class="h-11"
                        />
                        <InputError :message="form.errors.programado_para" />
                    </div>
                </div>

                <div class="grid gap-2">
                    <Label>Proveedor</Label>
                    <ProveedorSelect
                        v-model="form.proveedor_id"
                        :proveedores="options.proveedores"
                    />
                    <InputError :message="form.errors.proveedor_id" />
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="grid gap-2">
                        <Label for="mant-tecnico">Técnico</Label>
                        <Input
                            id="mant-tecnico"
                            class="h-11"
                            v-model="form.tecnico"
                            autocomplete="off"
                            placeholder="Opcional"
                        />
                        <InputError :message="form.errors.tecnico" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="mant-costo">Costo estimado</Label>
                        <Input
                            id="mant-costo"
                            class="h-11"
                            v-model="form.costo"
                            type="number"
                            inputmode="decimal"
                            min="0"
                            step="0.01"
                            placeholder="0.00"
                        />
                        <InputError :message="form.errors.costo" />
                    </div>
                </div>

                <div class="grid gap-2">
                    <Label for="mant-descripcion">Descripción</Label>
                    <Textarea
                        id="mant-descripcion"
                        v-model="form.descripcion"
                        rows="3"
                        placeholder="Qué se va a revisar o reparar"
                    />
                    <InputError :message="form.errors.descripcion" />
                </div>

                <InputError
                    :message="
                        (form.errors as Record<string, string | undefined>)
                            .estado
                    "
                />
            </form>

            <SheetFooter
                class="border-t border-border bg-card pb-[calc(1rem+env(safe-area-inset-bottom))]"
            >
                <Button
                    type="submit"
                    form="mantenimiento-form"
                    class="h-11"
                    :disabled="form.processing"
                >
                    <Spinner v-if="form.processing" class="mr-1" />
                    {{
                        editando ? 'Guardar cambios' : 'Programar mantenimiento'
                    }}
                </Button>
            </SheetFooter>
        </SheetContent>
    </Sheet>
</template>
