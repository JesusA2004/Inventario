<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import FitText from '@/components/labels/FitText.vue';
import { resolvePlaceholders } from '@/lib/labels/placeholders';
import { fetchQrSvg, svgDataUri } from '@/lib/labels/qrPreview';
import type { Diseno, LabelData, LabelElement } from '@/lib/labels/types';

/**
 * Pinta una etiqueta en pantalla a escala (px por mm) con la misma
 * geometría que la vista de impresión. Lo usan la galería, el centro de
 * impresión y el lienzo del diseñador.
 */
const props = withDefaults(
    defineProps<{
        ancho: number;
        alto: number;
        radio: number;
        diseno: Diseno;
        data: LabelData;
        scale: number;
        fonts: Record<string, string>;
        /** Muestra los elementos ocultos atenuados (modo edición). */
        editing?: boolean;
        companyLogo?: string | null;
    }>(),
    { editing: false, companyLogo: null },
);

const qrSrc = ref<string | null>(null);
const qrKey = computed(() => JSON.stringify(props.diseno.qr));

watch(
    qrKey,
    () => {
        fetchQrSvg(props.diseno.qr)
            .then((svg) => (qrSrc.value = svgDataUri(svg)))
            .catch(() => (qrSrc.value = null));
    },
    { immediate: true },
);

const SYSTEM_LOGO = '/favicon.svg';

function logoSrc(el: LabelElement): string | null {
    if (el.tipo !== 'logo') {
        return null;
    }

    if (el.fuente === 'personalizado') {
        return el.src;
    }

    if (el.fuente === 'sistema') {
        return SYSTEM_LOGO;
    }

    return props.companyLogo ?? SYSTEM_LOGO;
}

const s = computed(() => props.scale);

function boxStyle(el: LabelElement) {
    return {
        left: `${el.x * s.value}px`,
        top: `${el.y * s.value}px`,
        width: `${el.w * s.value}px`,
        height: `${el.h * s.value}px`,
    };
}

function innerStyle(el: LabelElement) {
    const swap = el.rotacion === 90 || el.rotacion === 270;

    if (!swap) {
        return {
            left: '0px',
            top: '0px',
            width: '100%',
            height: '100%',
            transform: el.rotacion ? `rotate(${el.rotacion}deg)` : undefined,
        };
    }

    return {
        width: `${el.h * s.value}px`,
        height: `${el.w * s.value}px`,
        left: `${((el.w - el.h) / 2) * s.value}px`,
        top: `${((el.h - el.w) / 2) * s.value}px`,
        transform: `rotate(${el.rotacion}deg)`,
    };
}

function text(el: LabelElement): string {
    if (el.tipo !== 'texto') {
        return '';
    }

    const value = resolvePlaceholders(el.contenido, props.data);

    return el.mayusculas ? value.toLocaleUpperCase('es-MX') : value;
}

const justify = { top: 'flex-start', middle: 'center', bottom: 'flex-end' };

const visibleElements = computed(() =>
    props.diseno.elements.filter((el) => el.visible || props.editing),
);
</script>

<template>
    <div
        class="relative overflow-hidden"
        :style="{
            width: `${ancho * s}px`,
            height: `${alto * s}px`,
            borderRadius: `${radio * s}px`,
            background: diseno.fondo,
        }"
    >
        <div
            v-for="el in visibleElements"
            :key="el.id"
            class="absolute"
            :style="[boxStyle(el), { opacity: el.visible ? 1 : 0.25 }]"
        >
            <div class="absolute origin-center" :style="innerStyle(el)">
                <div
                    v-if="el.tipo === 'texto'"
                    class="absolute inset-0 flex flex-col overflow-hidden"
                    :style="{
                        justifyContent: justify[el.alineacion_v],
                        background: el.fondo ?? undefined,
                    }"
                >
                    <FitText
                        :text="text(el)"
                        :max-pt="el.tamano_pt"
                        :scale="s"
                        :lines="el.max_lineas"
                        :fit="el.ajustar"
                        :family="fonts[el.familia] ?? 'sans-serif'"
                        :weight="el.peso"
                        :color="el.color"
                        :align="el.alineacion"
                        :line-height="el.interlineado"
                        :letter-spacing="el.espaciado"
                    />
                </div>
                <img
                    v-else-if="el.tipo === 'qr' && qrSrc"
                    :src="qrSrc"
                    alt=""
                    class="absolute inset-0 size-full select-none"
                    draggable="false"
                />
                <div
                    v-else-if="el.tipo === 'qr'"
                    class="absolute inset-0 animate-pulse rounded-[2px] bg-slate-200"
                />
                <img
                    v-else-if="el.tipo === 'logo' && logoSrc(el)"
                    :src="logoSrc(el) ?? undefined"
                    alt=""
                    class="absolute inset-0 size-full object-contain select-none"
                    draggable="false"
                />
                <div
                    v-else-if="el.tipo === 'rect'"
                    class="absolute inset-0"
                    :style="{
                        border: `${el.grosor_mm * s}px solid ${el.grosor_mm > 0 ? el.color : 'transparent'}`,
                        borderRadius: `${el.radio_mm * s}px`,
                        background: el.relleno ?? 'transparent',
                    }"
                />
                <template v-else-if="el.tipo === 'linea'">
                    <div
                        v-if="el.w >= el.h"
                        class="absolute right-0 left-0"
                        :style="{
                            top: `calc(50% - ${(el.grosor_mm * s) / 2}px)`,
                            height: `${Math.max(1, el.grosor_mm * s)}px`,
                            background: el.color,
                        }"
                    />
                    <div
                        v-else
                        class="absolute top-0 bottom-0"
                        :style="{
                            left: `calc(50% - ${(el.grosor_mm * s) / 2}px)`,
                            width: `${Math.max(1, el.grosor_mm * s)}px`,
                            background: el.color,
                        }"
                    />
                </template>
            </div>
        </div>
        <div
            v-if="diseno.borde.visible"
            class="pointer-events-none absolute inset-0"
            :style="{
                border: `${diseno.borde.grosor_mm * s}px solid ${diseno.borde.color}`,
                borderRadius: `${radio * s}px`,
            }"
        />
    </div>
</template>
