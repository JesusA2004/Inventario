<script setup lang="ts">
import { ChartNoAxesColumn } from '@lucide/vue';
import { computed } from 'vue';

type Datum = { label: string; value: number };

const props = withDefaults(
    defineProps<{
        data: Datum[];
        colorVar?: string;
    }>(),
    {
        colorVar: '--chart-1',
    },
);

const max = computed(() => Math.max(1, ...props.data.map((d) => d.value)));
</script>

<template>
    <div class="space-y-3">
        <div
            v-if="data.length === 0"
            class="flex flex-col items-center gap-2 py-8 text-sm text-muted-foreground"
        >
            <ChartNoAxesColumn
                class="size-5 text-ink-3"
                stroke-width="1.75"
                aria-hidden="true"
            />
            Sin datos
        </div>
        <div v-for="item in data" :key="item.label" class="group">
            <div class="mb-1 flex items-center justify-between text-xs">
                <span
                    class="truncate text-muted-foreground transition-colors group-hover:text-foreground"
                    >{{ item.label }}</span
                >
                <span
                    class="ml-2 shrink-0 font-medium text-foreground tabular-nums"
                    >{{ item.value }}</span
                >
            </div>
            <div class="h-1.5 w-full overflow-hidden rounded-full bg-muted">
                <div
                    class="bar-grow h-full rounded-full transition-[width] duration-500"
                    :style="{
                        width: `${(item.value / max) * 100}%`,
                        backgroundColor: `var(${colorVar})`,
                    }"
                />
            </div>
        </div>
    </div>
</template>
