<script setup lang="ts">
import { Plus } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import Combobox from '@/components/Combobox.vue';
import QuickCreateProveedorDialog from '@/components/mantenimiento/QuickCreateProveedorDialog.vue';
import { Button } from '@/components/ui/button';
import type { ProveedorOption } from '@/types/mantenimiento';

/**
 * Selector de proveedor con alta rápida. Mantiene su propia copia de la
 * lista para que un proveedor recién creado aparezca de inmediato.
 */
const props = withDefaults(
    defineProps<{
        proveedores: ProveedorOption[];
        placeholder?: string;
        canCreate?: boolean;
    }>(),
    { placeholder: 'Opcional', canCreate: true },
);

const model = defineModel<number | string | null>({ default: null });

const lista = ref<ProveedorOption[]>([...props.proveedores]);

watch(
    () => props.proveedores,
    (value) => {
        const ids = new Set(lista.value.map((p) => p.id));
        lista.value = [...lista.value, ...value.filter((p) => !ids.has(p.id))];
    },
);

const options = computed(() =>
    lista.value.map((p) => ({
        value: p.id,
        label: p.nombre,
        description: p.rfc ?? undefined,
    })),
);

const dialogOpen = ref(false);

function onCreated(proveedor: ProveedorOption) {
    lista.value.push(proveedor);
    model.value = proveedor.id;
}
</script>

<template>
    <div class="flex gap-2">
        <Combobox
            :model-value="model === '' ? null : model"
            :options="options"
            :placeholder="placeholder"
            search-placeholder="Buscar proveedor..."
            empty-text="Sin proveedores con ese nombre."
            clearable
            class="h-11 min-w-0 flex-1"
            @update:model-value="(value) => (model = value)"
        />
        <Button
            v-if="canCreate"
            type="button"
            variant="outline"
            class="size-11 shrink-0"
            title="Nuevo proveedor"
            aria-label="Nuevo proveedor"
            @click="dialogOpen = true"
        >
            <Plus class="size-4" />
        </Button>
        <QuickCreateProveedorDialog
            v-model:open="dialogOpen"
            @created="onCreated"
        />
    </div>
</template>
