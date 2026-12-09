<script setup lang="ts">
import { computed } from 'vue';

const props = withDefaults(
    defineProps<{
        value: number;
        max: number;
        size?: number;
        stroke?: number;
    }>(),
    { size: 132, stroke: 10 },
);

const radius = computed(() => (props.size - props.stroke) / 2);
const circumference = computed(() => 2 * Math.PI * radius.value);
const ratio = computed(() =>
    props.max > 0 ? Math.min(1, props.value / props.max) : 0,
);
const offset = computed(() => circumference.value * (1 - ratio.value));
const percent = computed(() => Math.floor(ratio.value * 100));
</script>

<template>
    <div
        class="relative inline-flex shrink-0 items-center justify-center"
        :style="{ width: `${size}px`, height: `${size}px` }"
        role="progressbar"
        :aria-valuenow="value"
        :aria-valuemin="0"
        :aria-valuemax="max"
        :aria-label="`${value} de ${max} activos localizados`"
    >
        <svg
            :width="size"
            :height="size"
            :viewBox="`0 0 ${size} ${size}`"
            class="-rotate-90"
        >
            <circle
                :cx="size / 2"
                :cy="size / 2"
                :r="radius"
                fill="none"
                class="stroke-muted"
                :stroke-width="stroke"
            />
            <circle
                :cx="size / 2"
                :cy="size / 2"
                :r="radius"
                fill="none"
                class="stroke-primary transition-[stroke-dashoffset] duration-500 ease-(--ease-out) motion-reduce:transition-none"
                :stroke-width="stroke"
                stroke-linecap="round"
                :stroke-dasharray="circumference"
                :stroke-dashoffset="offset"
            />
        </svg>
        <div class="absolute inset-0 flex flex-col items-center justify-center">
            <span
                class="text-2xl leading-none font-semibold tracking-tight tabular-nums"
                >{{ value
                }}<span class="text-base font-normal text-muted-foreground"
                    >/{{ max }}</span
                ></span
            >
            <span class="mt-1 text-xs text-muted-foreground tabular-nums"
                >{{ percent }}%</span
            >
        </div>
    </div>
</template>
