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
const pctOk = computed(() => (props.totales.escaneados / total.value) * 100);
const pctMissing = computed(
    () => (props.totales.no_localizados / total.value) * 100,
);
</script>

<template>
    <div class="flex min-w-0 items-center gap-2">
        <div
            class="relative h-2 flex-1 overflow-hidden rounded-full bg-p-slate"
            role="progressbar"
            :aria-valuenow="totales.escaneados"
            :aria-valuemin="0"
            :aria-valuemax="totales.esperados"
            :aria-label="`${totales.escaneados} de ${totales.esperados} activos localizados`"
        >
            <div
                class="absolute inset-y-0 left-0 rounded-full bg-p-mint-ink transition-[width] duration-300 motion-reduce:transition-none"
                :style="{ width: `${pctOk}%` }"
            />
            <div
                class="absolute inset-y-0 bg-p-rose-ink/70 transition-[width] duration-300 motion-reduce:transition-none"
                :style="{ left: `${pctOk}%`, width: `${pctMissing}%` }"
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
