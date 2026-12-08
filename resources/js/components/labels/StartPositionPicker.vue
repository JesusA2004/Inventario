<script setup lang="ts">
import { computed } from 'vue';

/**
 * Elige en qué lugar de la hoja empieza la impresión, para aprovechar hojas
 * adhesivas ya usadas parcialmente. Cada celda es una etiqueta de la hoja.
 */
const props = defineProps<{
    columns: number;
    rows: number;
    ancho: number;
    alto: number;
}>();

const model = defineModel<number>({ required: true });

const total = computed(() => props.columns * props.rows);
const cellW = computed(() => {
    const maxW = 220 / props.columns;
    const maxH = 150 / props.rows;
    const s = Math.min(maxW / props.ancho, maxH / props.alto);

    return { w: Math.max(6, props.ancho * s), h: Math.max(6, props.alto * s) };
});

function onKey(event: KeyboardEvent) {
    const moves: Record<string, number> = {
        ArrowRight: 1,
        ArrowLeft: -1,
        ArrowDown: props.columns,
        ArrowUp: -props.columns,
    };

    if (event.key in moves) {
        event.preventDefault();
        model.value = Math.min(
            total.value,
            Math.max(1, model.value + moves[event.key]),
        );
    } else if (event.key === 'Home') {
        event.preventDefault();
        model.value = 1;
    }
}

const row = computed(
    () => Math.floor((model.value - 1) / Math.max(1, props.columns)) + 1,
);
const col = computed(
    () => ((model.value - 1) % Math.max(1, props.columns)) + 1,
);
</script>

<template>
    <div class="space-y-2">
        <div
            class="inline-grid gap-[3px] rounded-md bg-muted/60 p-2 outline-none focus-visible:ring-2 focus-visible:ring-ring"
            :style="{ gridTemplateColumns: `repeat(${columns}, ${cellW.w}px)` }"
            role="slider"
            tabindex="0"
            aria-label="Posición inicial en la hoja"
            :aria-valuemin="1"
            :aria-valuemax="total"
            :aria-valuenow="model"
            :aria-valuetext="`Etiqueta ${model}: fila ${row}, columna ${col}`"
            @keydown="onKey"
        >
            <button
                v-for="n in total"
                :key="n"
                type="button"
                tabindex="-1"
                class="rounded-[2px] border transition-colors"
                :class="
                    n < model
                        ? 'border-transparent bg-[repeating-linear-gradient(135deg,var(--border)_0_2px,transparent_2px_4px)]'
                        : n === model
                          ? 'border-primary bg-primary'
                          : 'border-border bg-background hover:border-primary/60'
                "
                :style="{ width: `${cellW.w}px`, height: `${cellW.h}px` }"
                :aria-label="`Empezar en la etiqueta ${n}`"
                @click="model = n"
            />
        </div>
        <p class="text-xs text-muted-foreground">
            <template v-if="model === 1"
                >Hoja nueva: empieza en la primera etiqueta.</template
            >
            <template v-else>
                Empieza en la etiqueta {{ model }} (fila {{ row }}, columna
                {{ col }}); las {{ model - 1 }} anteriores se dejan en blanco.
            </template>
        </p>
    </div>
</template>
