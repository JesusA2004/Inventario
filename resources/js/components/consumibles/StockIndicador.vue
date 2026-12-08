<script setup lang="ts">
import { computed } from 'vue';
import { formatCantidad } from '@/components/consumibles/formato';
import { cn } from '@/lib/utils';

/**
 * Existencia con un medidor discreto contra el mínimo/máximo. El color solo
 * refuerza el texto: "Bajo mínimo" siempre se dice en palabras.
 */
const props = defineProps<{
    stock: number;
    minimo: number;
    maximo: number | null;
    unidad?: string;
    class?: string;
}>();

const bajo = computed(() => props.minimo > 0 && props.stock <= props.minimo);
const tope = computed(() =>
    Math.max(props.maximo ?? 0, props.minimo * 2, props.stock, 1),
);
const porcentaje = computed(() =>
    Math.min(100, Math.round((props.stock / tope.value) * 100)),
);
const marcaMinimo = computed(() =>
    Math.min(100, Math.round((props.minimo / tope.value) * 100)),
);
</script>

<template>
    <div :class="cn('flex min-w-28 flex-col gap-1', props.class)">
        <div class="flex items-baseline justify-end gap-1 tabular-nums">
            <span
                class="font-medium"
                :class="bajo ? 'text-destructive' : 'text-foreground'"
                >{{ formatCantidad(stock) }}</span
            >
            <span v-if="unidad" class="text-xs text-muted-foreground">{{
                unidad
            }}</span>
        </div>
        <div
            class="relative h-1 w-full overflow-hidden rounded-full bg-muted"
            role="meter"
            :aria-valuenow="stock"
            :aria-valuemin="0"
            :aria-valuemax="tope"
            :aria-label="`Existencia ${formatCantidad(stock)}, mínimo ${formatCantidad(minimo)}`"
        >
            <div
                class="h-full rounded-full"
                :class="bajo ? 'bg-destructive' : 'bg-primary/70'"
                :style="{ width: `${porcentaje}%` }"
            />
            <div
                v-if="minimo > 0"
                class="absolute inset-y-0 w-px bg-foreground/40"
                :style="{ left: `${marcaMinimo}%` }"
            />
        </div>
        <span
            v-if="bajo"
            class="text-right text-[11px] font-medium text-destructive"
            >Bajo mínimo ({{ formatCantidad(minimo) }})</span
        >
    </div>
</template>
