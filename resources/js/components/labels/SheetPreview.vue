<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import LabelRender from '@/components/labels/LabelRender.vue';
import { FONT_STACKS } from '@/lib/labels/fonts';
import { sheetLayout } from '@/lib/labels/layout';
import type { LabelData, Plantilla } from '@/lib/labels/types';

/**
 * Vista previa de una hoja (o de una etiqueta por página) con los datos de
 * los activos seleccionados. Es ilustrativa: el documento exacto es la
 * página de impresión / PDF, que genera el servidor.
 */
const props = defineProps<{
    plantilla: Plantilla;
    labels: LabelData[];
    posicion: number;
    modo: 'hoja' | 'etiqueta';
    guias: boolean;
    page: number;
}>();

const container = ref<HTMLElement | null>(null);
const width = ref(600);
let observer: ResizeObserver | null = null;

onMounted(() => {
    if (container.value) {
        observer = new ResizeObserver(
            () => (width.value = container.value?.clientWidth ?? 600),
        );
        observer.observe(container.value);
        width.value = container.value.clientWidth;
    }
});

onBeforeUnmount(() => observer?.disconnect());

const layout = computed(() =>
    sheetLayout(
        props.plantilla.hoja,
        props.plantilla.ancho_mm,
        props.plantilla.alto_mm,
    ),
);

const paper = computed(() =>
    props.modo === 'etiqueta'
        ? { w: props.plantilla.ancho_mm, h: props.plantilla.alto_mm }
        : { w: layout.value.paperW, h: layout.value.paperH },
);

const scale = computed(() => {
    const maxH = props.modo === 'etiqueta' ? 360 : 900;

    return Math.min((width.value - 2) / paper.value.w, maxH / paper.value.h);
});

const slots = computed(() => {
    if (props.modo === 'etiqueta') {
        const label = props.labels[props.page] ?? null;

        return [{ x: 0, y: 0, label, used: false }];
    }

    const perPage = Math.max(1, layout.value.perPage);
    const queue: (LabelData | null)[] = [
        ...Array.from(
            { length: Math.min(props.posicion, perPage) - 1 },
            () => null,
        ),
        ...props.labels,
    ];
    const start = props.page * perPage;

    return layout.value.slots.map((slot, i) => ({
        ...slot,
        label: queue[start + i] ?? null,
        used: props.page === 0 && i < props.posicion - 1,
    }));
});
</script>

<template>
    <div ref="container" class="w-full">
        <div
            class="relative mx-auto bg-white shadow-[0_0_0_1px_rgb(15_23_42/0.08),0_6px_24px_rgb(15_23_42/0.10)]"
            :style="{
                width: `${paper.w * scale}px`,
                height: `${paper.h * scale}px`,
            }"
        >
            <template v-for="(slot, i) in slots" :key="i">
                <div
                    v-if="slot.label"
                    class="absolute"
                    :style="{
                        left: `${slot.x * scale}px`,
                        top: `${slot.y * scale}px`,
                    }"
                >
                    <LabelRender
                        :ancho="plantilla.ancho_mm"
                        :alto="plantilla.alto_mm"
                        :radio="plantilla.radio_mm"
                        :diseno="plantilla.diseno"
                        :data="slot.label"
                        :scale="scale"
                        :fonts="FONT_STACKS"
                    />
                    <div
                        class="pointer-events-none absolute inset-0 outline outline-1 outline-slate-400/60 outline-dashed"
                        :style="{
                            borderRadius: `${plantilla.radio_mm * scale}px`,
                        }"
                    />
                </div>
                <div
                    v-else
                    class="absolute flex items-center justify-center border border-dashed border-slate-300 text-[10px] text-slate-400"
                    :class="
                        slot.used
                            ? 'bg-[repeating-linear-gradient(135deg,rgb(148_163_184/0.18)_0_3px,transparent_3px_6px)]'
                            : ''
                    "
                    :style="{
                        left: `${slot.x * scale}px`,
                        top: `${slot.y * scale}px`,
                        width: `${plantilla.ancho_mm * scale}px`,
                        height: `${plantilla.alto_mm * scale}px`,
                        borderRadius: `${plantilla.radio_mm * scale}px`,
                    }"
                >
                    <span v-if="slot.used && plantilla.ancho_mm * scale > 40"
                        >Usada</span
                    >
                </div>
            </template>
            <template
                v-if="
                    guias &&
                    modo === 'hoja' &&
                    layout.fits &&
                    layout.slots[0].y > 2
                "
            >
                <div
                    v-for="x in [
                        ...new Set(
                            layout.slots
                                .slice(0, layout.columns)
                                .flatMap((s) => [
                                    s.x,
                                    s.x + plantilla.ancho_mm,
                                ]),
                        ),
                    ]"
                    :key="`gx${x}`"
                    class="absolute w-px bg-slate-900"
                    :style="{
                        left: `${x * scale}px`,
                        top: `${Math.max(0, layout.slots[0].y - 4.8) * scale}px`,
                        height: `${Math.min(4, layout.slots[0].y - 0.8) * scale}px`,
                    }"
                />
            </template>
        </div>
    </div>
</template>
