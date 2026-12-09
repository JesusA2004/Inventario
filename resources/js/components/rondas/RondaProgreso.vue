<script setup lang="ts">
import { computed } from 'vue';
import type { RondaTotales } from '@/types/rondas';

const props = withDefaults(
    defineProps<{
        totales: RondaTotales;
        compact?: boolean;
    }>(),
    { compact: false },
);

const total = computed(() => Math.max(1, props.totales.esperados));
const ok = computed(() => Math.min(1, props.totales.escaneados / total.value));
const missing = computed(() =>
    Math.min(1 - ok.value, props.totales.no_localizados / total.value),
);
</script>

<template>
    <div class="flex min-w-0 items-center gap-2">
        <!-- Las barras se mueven con transform (scaleX), no con el ancho. -->
        <div
            class="relative h-1.5 flex-1 overflow-hidden rounded-full bg-muted"
            role="progressbar"
            :aria-valuenow="totales.escaneados"
            :aria-valuemin="0"
            :aria-valuemax="totales.esperados"
            :aria-label="`${totales.escaneados} de ${totales.esperados} activos localizados`"
        >
            <div
                class="absolute inset-0 origin-left bg-primary transition-transform duration-(--dur-panel) ease-(--ease-out)"
                :style="{ transform: `scaleX(${ok})` }"
            />
            <div
                class="absolute inset-0 origin-left bg-destructive/70 transition-transform duration-(--dur-panel) ease-(--ease-out)"
                :style="{
                    transform: `translateX(${ok * 100}%) scaleX(${missing})`,
                }"
            />
        </div>
        <span
            class="shrink-0 text-xs font-medium text-muted-foreground tabular-nums"
            :class="compact ? 'w-14 text-right' : ''"
        >
            {{ totales.escaneados }}/{{ totales.esperados }}
        </span>
    </div>
</template>
