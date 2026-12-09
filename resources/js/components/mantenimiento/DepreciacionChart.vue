<script setup lang="ts">
import { computed } from 'vue';
import {
    formatDate,
    formatMoney,
    parseLocalDate,
    todayIso,
} from '@/components/mantenimiento/formato';

/**
 * Línea de valor en libros a lo largo de la vida útil, en SVG plano (sin
 * librería de gráficas). El punto marca el valor de hoy.
 */
const props = defineProps<{
    serie: { fecha: string; valor: number }[];
    valorActual: number | null;
    moneda: string;
}>();

const W = 320;
const H = 96;
const PAD_X = 4;
const PAD_Y = 8;

const rango = computed(() => {
    const fechas = props.serie.map((p) => parseLocalDate(p.fecha).getTime());
    const valores = props.serie.map((p) => p.valor);

    return {
        minX: Math.min(...fechas),
        maxX: Math.max(...fechas),
        maxY: Math.max(...valores, 1),
    };
});

function x(time: number): number {
    const { minX, maxX } = rango.value;

    return PAD_X + ((time - minX) / Math.max(1, maxX - minX)) * (W - PAD_X * 2);
}

function y(valor: number): number {
    return PAD_Y + (1 - valor / rango.value.maxY) * (H - PAD_Y * 2);
}

const puntos = computed(() =>
    props.serie
        .map(
            (p) =>
                `${x(parseLocalDate(p.fecha).getTime()).toFixed(1)},${y(p.valor).toFixed(1)}`,
        )
        .join(' '),
);

const area = computed(() => {
    if (props.serie.length === 0) {
        return '';
    }

    const primero = x(parseLocalDate(props.serie[0].fecha).getTime());
    const ultimo = x(
        parseLocalDate(props.serie[props.serie.length - 1].fecha).getTime(),
    );

    return `${primero},${H - PAD_Y} ${puntos.value} ${ultimo},${H - PAD_Y}`;
});

const hoy = computed(() => {
    if (props.valorActual === null) {
        return null;
    }

    const t = parseLocalDate(todayIso()).getTime();
    const { minX, maxX } = rango.value;

    return {
        cx: x(Math.min(Math.max(t, minX), maxX)),
        cy: y(props.valorActual),
    };
});

const descripcion = computed(() => {
    if (props.serie.length === 0) {
        return '';
    }

    const inicio = props.serie[0];
    const fin = props.serie[props.serie.length - 1];

    return `Valor en libros de ${formatMoney(inicio.valor, props.moneda)} el ${formatDate(inicio.fecha)} a ${formatMoney(fin.valor, props.moneda)} el ${formatDate(fin.fecha)}. Hoy: ${formatMoney(props.valorActual, props.moneda)}.`;
});
</script>

<template>
    <figure v-if="serie.length > 1" class="grid gap-1">
        <svg
            :viewBox="`0 0 ${W} ${H}`"
            class="h-24 w-full overflow-visible text-muted-foreground"
            preserveAspectRatio="none"
            role="img"
            :aria-label="descripcion"
        >
            <line
                :x1="PAD_X"
                :x2="W - PAD_X"
                :y1="H - PAD_Y"
                :y2="H - PAD_Y"
                class="stroke-border"
                stroke-width="1"
                vector-effect="non-scaling-stroke"
            />
            <polygon :points="area" class="fill-foreground/5" />
            <polyline
                :points="puntos"
                fill="none"
                stroke="currentColor"
                stroke-width="1.75"
                stroke-linejoin="round"
                vector-effect="non-scaling-stroke"
            />
            <circle
                v-if="hoy"
                :cx="hoy.cx"
                :cy="hoy.cy"
                r="3.5"
                class="fill-card stroke-foreground"
                stroke-width="2"
                vector-effect="non-scaling-stroke"
            />
        </svg>
        <figcaption
            class="flex justify-between text-[11px] text-muted-foreground tabular-nums"
        >
            <span>{{ formatDate(serie[0].fecha) }}</span>
            <span>{{ formatDate(serie[serie.length - 1].fecha) }}</span>
        </figcaption>
    </figure>
</template>
