<script setup lang="ts">
import { computed } from 'vue';
import LabelRender from '@/components/labels/LabelRender.vue';
import type { Diseno, LabelData } from '@/lib/labels/types';

/**
 * Etiqueta escalada para caber en una caja (galería, selector de plantilla).
 */
const props = withDefaults(
    defineProps<{
        ancho: number;
        alto: number;
        radio: number;
        diseno: Diseno;
        data: LabelData;
        fonts: Record<string, string>;
        maxWidth: number;
        maxHeight: number;
        shadow?: boolean;
    }>(),
    { shadow: true },
);

const scale = computed(() =>
    Math.min(props.maxWidth / props.ancho, props.maxHeight / props.alto),
);
</script>

<template>
    <div
        class="inline-block shrink-0"
        :class="
            shadow
                ? 'shadow-[0_0_0_1px_rgb(15_23_42/0.10),0_1px_3px_rgb(15_23_42/0.10)]'
                : ''
        "
        :style="{ borderRadius: `${radio * scale}px` }"
    >
        <LabelRender
            :ancho="ancho"
            :alto="alto"
            :radio="radio"
            :diseno="diseno"
            :data="data"
            :scale="scale"
            :fonts="fonts"
        />
    </div>
</template>
