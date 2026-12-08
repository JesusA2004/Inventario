<script setup lang="ts">
import { AlignCenter } from '@lucide/vue';
import { computed, ref } from 'vue';
import { Button } from '@/components/ui/button';
import { Switch } from '@/components/ui/switch';
import { useDesigner } from '@/lib/labels/designer';
import {
    capturePointer,
    clamp,
    formatMm,
    mm,
    sheetLayout,
} from '@/lib/labels/layout';
import type { Hoja, PaperKey } from '@/lib/labels/types';
import MiniSelect from './MiniSelect.vue';
import MmField from './MmField.vue';
import PanelSection from './PanelSection.vue';

/**
 * Configuración de la hoja adhesiva: papel, márgenes (también arrastrables
 * en la miniatura), separación, retícula y calibración de la impresora.
 */
const d = useDesigner();
const hoja = computed(() => d.state.hoja);
const layout = computed(() =>
    sheetLayout(hoja.value, d.state.ancho_mm, d.state.alto_mm),
);

const papers = computed(() =>
    d.config.papers.map((p) => ({ value: p.value, label: p.label })),
);

function setPaper(value: PaperKey) {
    const preset = d.config.papers.find((p) => p.value === value);
    hoja.value.papel = value;

    if (preset && value !== 'custom') {
        hoja.value.ancho_mm = preset.ancho_mm;
        hoja.value.alto_mm = preset.alto_mm;
    }

    d.commit();
}

const paper = computed({
    get: () => hoja.value.papel,
    set: (value: PaperKey) => setPaper(value),
});

/** Para el rollo térmico: hoja del tamaño exacto de la etiqueta. */
function matchLabel() {
    hoja.value.papel = 'custom';
    hoja.value.ancho_mm = d.state.ancho_mm;
    hoja.value.alto_mm = d.state.alto_mm;
    hoja.value.margen_superior = 0;
    hoja.value.margen_inferior = 0;
    hoja.value.margen_izquierdo = 0;
    hoja.value.margen_derecho = 0;
    hoja.value.desfase_x = 0;
    hoja.value.desfase_y = 0;
    d.commit();
}

/** Reparte el sobrante para que la retícula quede centrada en el papel. */
function center() {
    const l = layout.value;

    if (!l.fits) {
        return;
    }

    const mx =
        Math.floor(((hoja.value.ancho_mm - l.usedW) / 2) * 10 + 1e-6) / 10;
    const my =
        Math.floor(((hoja.value.alto_mm - l.usedH) / 2) * 10 + 1e-6) / 10;
    hoja.value.margen_izquierdo = mx;
    hoja.value.margen_derecho = mx;
    hoja.value.margen_superior = my;
    hoja.value.margen_inferior = my;
    d.commit();
}

const spareW = computed(() =>
    Math.max(
        0,
        hoja.value.ancho_mm -
            hoja.value.margen_izquierdo -
            hoja.value.margen_derecho -
            layout.value.usedW,
    ),
);
const spareH = computed(() =>
    Math.max(
        0,
        hoja.value.alto_mm -
            hoja.value.margen_superior -
            hoja.value.margen_inferior -
            layout.value.usedH,
    ),
);

// ------------------------------------------------------ miniatura de hoja
const svg = ref<SVGSVGElement | null>(null);
type MarginKey =
    | 'margen_superior'
    | 'margen_inferior'
    | 'margen_izquierdo'
    | 'margen_derecho';
const draggingMargin = ref<MarginKey | null>(null);
const hoverMargin = ref<MarginKey | null>(null);

function toMm(event: PointerEvent): { x: number; y: number } {
    const el = svg.value!;
    const point = el.createSVGPoint();
    point.x = event.clientX;
    point.y = event.clientY;
    const local = point.matrixTransform(el.getScreenCTM()!.inverse());

    return { x: local.x, y: local.y };
}

function startMargin(event: PointerEvent, key: MarginKey) {
    event.preventDefault();
    draggingMargin.value = key;
    d.interacting.value = true;
    capturePointer(event);
}

function moveMargin(event: PointerEvent) {
    const key = draggingMargin.value;

    if (!key) {
        return;
    }

    const p = toMm(event);
    const h: Hoja = hoja.value;
    const raw =
        key === 'margen_superior'
            ? p.y
            : key === 'margen_inferior'
              ? h.alto_mm - p.y
              : key === 'margen_izquierdo'
                ? p.x
                : h.ancho_mm - p.x;
    const value = event.altKey ? mm(raw) : Math.round(raw * 2) / 2;
    h[key] = clamp(value, 0, 60);
}

function endMargin(event: PointerEvent) {
    if (!draggingMargin.value) {
        return;
    }

    (event.currentTarget as Element).releasePointerCapture?.(event.pointerId);
    draggingMargin.value = null;
    d.interacting.value = false;
    d.commit();
}

const MARGIN_LABEL: Record<MarginKey, string> = {
    margen_superior: 'Margen superior',
    margen_inferior: 'Margen inferior',
    margen_izquierdo: 'Margen izquierdo',
    margen_derecho: 'Margen derecho',
};

function onMarginKey(event: KeyboardEvent, key: MarginKey) {
    const step = event.shiftKey ? 1 : 0.5;
    const grow =
        (key === 'margen_superior' && event.key === 'ArrowDown') ||
        (key === 'margen_inferior' && event.key === 'ArrowUp') ||
        (key === 'margen_izquierdo' && event.key === 'ArrowRight') ||
        (key === 'margen_derecho' && event.key === 'ArrowLeft');
    const shrink =
        (key === 'margen_superior' && event.key === 'ArrowUp') ||
        (key === 'margen_inferior' && event.key === 'ArrowDown') ||
        (key === 'margen_izquierdo' && event.key === 'ArrowLeft') ||
        (key === 'margen_derecho' && event.key === 'ArrowRight');

    if (grow || shrink) {
        event.preventDefault();
        hoja.value[key] = clamp(
            mm(hoja.value[key] + (grow ? step : -step)),
            0,
            60,
        );
    }
}

const activeMargin = computed(() => draggingMargin.value ?? hoverMargin.value);

const columnas = computed({
    get: () => hoja.value.columnas,
    set: (value: number | null) =>
        (hoja.value.columnas = value && value > 0 ? value : null),
});
const filas = computed({
    get: () => hoja.value.filas,
    set: (value: number | null) =>
        (hoja.value.filas = value && value > 0 ? value : null),
});
</script>

<template>
    <div>
        <PanelSection title="Papel">
            <MiniSelect
                v-model="paper"
                :options="papers"
                aria-label="Tamaño de papel"
            />
            <div
                v-if="hoja.papel === 'custom'"
                class="grid grid-cols-2 gap-1.5"
            >
                <MmField
                    v-model="hoja.ancho_mm"
                    label="An"
                    aria-label="Ancho del papel"
                    :min="20"
                    :max="500"
                    @commit="d.commit()"
                />
                <MmField
                    v-model="hoja.alto_mm"
                    label="Al"
                    aria-label="Alto del papel"
                    :min="20"
                    :max="1000"
                    @commit="d.commit()"
                />
            </div>
            <Button
                variant="ghost"
                size="xs"
                class="h-6 px-1.5 text-[11px] text-muted-foreground"
                @click="matchLabel"
            >
                Usar el tamaño de la etiqueta (rollo térmico)
            </Button>
        </PanelSection>

        <PanelSection title="Hoja">
            <div class="flex justify-center rounded-md bg-muted/50 p-3">
                <svg
                    ref="svg"
                    :viewBox="`-4 -4 ${hoja.ancho_mm + 8} ${hoja.alto_mm + 8}`"
                    class="h-auto max-h-80 w-full max-w-60 touch-none overflow-visible"
                    role="group"
                    aria-label="Vista de la hoja: arrastra las líneas punteadas para ajustar los márgenes"
                    @pointermove="moveMargin"
                    @pointerup="endMargin"
                    @pointercancel="endMargin"
                >
                    <rect
                        :width="hoja.ancho_mm"
                        :height="hoja.alto_mm"
                        class="fill-white stroke-border"
                        stroke-width="0.6"
                    />
                    <!-- área útil -->
                    <rect
                        :x="hoja.margen_izquierdo"
                        :y="hoja.margen_superior"
                        :width="
                            Math.max(
                                0,
                                hoja.ancho_mm -
                                    hoja.margen_izquierdo -
                                    hoja.margen_derecho,
                            )
                        "
                        :height="
                            Math.max(
                                0,
                                hoja.alto_mm -
                                    hoja.margen_superior -
                                    hoja.margen_inferior,
                            )
                        "
                        class="fill-primary/5"
                    />
                    <rect
                        v-for="(slot, i) in layout.slots"
                        :key="i"
                        :x="slot.x"
                        :y="slot.y"
                        :width="d.state.ancho_mm"
                        :height="d.state.alto_mm"
                        :rx="d.state.radio_mm"
                        :class="
                            i === 0
                                ? 'fill-primary/35 stroke-primary'
                                : 'fill-slate-200 stroke-slate-400'
                        "
                        stroke-width="0.35"
                    />
                    <!-- líneas de margen -->
                    <g
                        v-for="key in [
                            'margen_superior',
                            'margen_inferior',
                            'margen_izquierdo',
                            'margen_derecho',
                        ] as const"
                        :key="key"
                        tabindex="0"
                        role="slider"
                        :aria-label="MARGIN_LABEL[key]"
                        :aria-valuenow="hoja[key]"
                        aria-valuemin="0"
                        aria-valuemax="60"
                        :aria-valuetext="`${formatMm(hoja[key])} mm`"
                        class="outline-none"
                        :class="
                            key === 'margen_superior' ||
                            key === 'margen_inferior'
                                ? 'cursor-ns-resize'
                                : 'cursor-ew-resize'
                        "
                        @pointerdown="startMargin($event, key)"
                        @pointerenter="hoverMargin = key"
                        @pointerleave="hoverMargin = null"
                        @focus="hoverMargin = key"
                        @blur="hoverMargin = null"
                        @keydown="onMarginKey($event, key)"
                    >
                        <template
                            v-if="
                                key === 'margen_superior' ||
                                key === 'margen_inferior'
                            "
                        >
                            <line
                                x1="-4"
                                :x2="hoja.ancho_mm + 4"
                                :y1="
                                    key === 'margen_superior'
                                        ? hoja.margen_superior
                                        : hoja.alto_mm - hoja.margen_inferior
                                "
                                :y2="
                                    key === 'margen_superior'
                                        ? hoja.margen_superior
                                        : hoja.alto_mm - hoja.margen_inferior
                                "
                                class="stroke-primary"
                                :stroke-width="activeMargin === key ? 0.9 : 0.5"
                                stroke-dasharray="2 1.5"
                            />
                            <rect
                                x="-4"
                                :width="hoja.ancho_mm + 8"
                                :y="
                                    (key === 'margen_superior'
                                        ? hoja.margen_superior
                                        : hoja.alto_mm - hoja.margen_inferior) -
                                    3
                                "
                                height="6"
                                fill="transparent"
                            />
                        </template>
                        <template v-else>
                            <line
                                y1="-4"
                                :y2="hoja.alto_mm + 4"
                                :x1="
                                    key === 'margen_izquierdo'
                                        ? hoja.margen_izquierdo
                                        : hoja.ancho_mm - hoja.margen_derecho
                                "
                                :x2="
                                    key === 'margen_izquierdo'
                                        ? hoja.margen_izquierdo
                                        : hoja.ancho_mm - hoja.margen_derecho
                                "
                                class="stroke-primary"
                                :stroke-width="activeMargin === key ? 0.9 : 0.5"
                                stroke-dasharray="2 1.5"
                            />
                            <rect
                                y="-4"
                                :height="hoja.alto_mm + 8"
                                :x="
                                    (key === 'margen_izquierdo'
                                        ? hoja.margen_izquierdo
                                        : hoja.ancho_mm - hoja.margen_derecho) -
                                    3
                                "
                                width="6"
                                fill="transparent"
                            />
                        </template>
                    </g>
                </svg>
            </div>
            <p
                class="text-center text-[11px] text-muted-foreground"
                aria-live="polite"
            >
                <template v-if="activeMargin"
                    >{{ MARGIN_LABEL[activeMargin] }}:
                    {{ formatMm(hoja[activeMargin]) }} mm</template
                >
                <template v-else
                    >Arrastra las líneas punteadas para ajustar los
                    márgenes</template
                >
            </p>

            <div
                class="rounded-md px-2.5 py-2 text-xs"
                :class="
                    layout.fits
                        ? 'bg-muted/70 text-foreground'
                        : 'bg-destructive/10 text-destructive'
                "
                role="status"
            >
                <template v-if="layout.fits">
                    <p class="font-medium">
                        {{ layout.perPage }}
                        {{ layout.perPage === 1 ? 'etiqueta' : 'etiquetas' }}
                        por hoja
                        <span class="font-normal text-muted-foreground"
                            >({{ layout.columns }} × {{ layout.rows }})</span
                        >
                    </p>
                    <p class="mt-0.5 text-[11px] text-muted-foreground">
                        Sobran {{ formatMm(spareW) }} mm a lo ancho y
                        {{ formatMm(spareH) }} mm a lo alto.
                    </p>
                    <p
                        v-if="layout.clamped"
                        class="mt-1 text-[11px] text-amber-700 dark:text-amber-400"
                    >
                        Las columnas o filas fijas no caben; se usan
                        {{ layout.fitColumns }} × {{ layout.fitRows }}.
                    </p>
                </template>
                <p v-else>
                    La etiqueta no cabe en el área útil. Reduce los márgenes o
                    el tamaño de la etiqueta.
                </p>
            </div>
            <Button
                variant="outline"
                size="sm"
                class="h-7 w-full text-xs"
                :disabled="!layout.fits"
                @click="center"
            >
                <AlignCenter class="size-3.5" />
                Centrar en la hoja
            </Button>
        </PanelSection>

        <PanelSection title="Márgenes">
            <div class="grid grid-cols-2 gap-1.5">
                <MmField
                    v-model="hoja.margen_superior"
                    label="↑"
                    aria-label="Margen superior"
                    :min="0"
                    :max="60"
                    @commit="d.commit()"
                />
                <MmField
                    v-model="hoja.margen_inferior"
                    label="↓"
                    aria-label="Margen inferior"
                    :min="0"
                    :max="60"
                    @commit="d.commit()"
                />
                <MmField
                    v-model="hoja.margen_izquierdo"
                    label="←"
                    aria-label="Margen izquierdo"
                    :min="0"
                    :max="60"
                    @commit="d.commit()"
                />
                <MmField
                    v-model="hoja.margen_derecho"
                    label="→"
                    aria-label="Margen derecho"
                    :min="0"
                    :max="60"
                    @commit="d.commit()"
                />
            </div>
        </PanelSection>

        <PanelSection title="Separación y retícula">
            <div class="grid grid-cols-2 gap-1.5">
                <MmField
                    v-model="hoja.separacion_x"
                    label="↔"
                    aria-label="Separación horizontal entre etiquetas"
                    :min="0"
                    :max="40"
                    @commit="d.commit()"
                />
                <MmField
                    v-model="hoja.separacion_y"
                    label="↕"
                    aria-label="Separación vertical entre etiquetas"
                    :min="0"
                    :max="40"
                    @commit="d.commit()"
                />
                <MmField
                    v-model="columnas"
                    label="Col"
                    aria-label="Columnas fijas (vacío = automático)"
                    unit=""
                    :min="0"
                    :max="30"
                    :step="1"
                    :decimals="0"
                    nullable
                    placeholder="Auto"
                    @commit="d.commit()"
                />
                <MmField
                    v-model="filas"
                    label="Fil"
                    aria-label="Filas fijas (vacío = automático)"
                    unit=""
                    :min="0"
                    :max="30"
                    :step="1"
                    :decimals="0"
                    nullable
                    placeholder="Auto"
                    @commit="d.commit()"
                />
            </div>
            <p class="text-[11px] text-muted-foreground">
                Deja columnas y filas en «Auto» para acomodar todas las que
                quepan.
            </p>
            <label
                class="flex items-center justify-between gap-2 text-xs text-foreground"
            >
                Marcas de corte en los márgenes
                <Switch
                    v-model="hoja.mostrar_guias"
                    aria-label="Marcas de corte"
                />
            </label>
        </PanelSection>

        <PanelSection title="Calibración de impresora">
            <div class="grid grid-cols-2 gap-1.5">
                <MmField
                    v-model="hoja.desfase_x"
                    label="X"
                    aria-label="Desfase horizontal"
                    :min="-10"
                    :max="10"
                    @commit="d.commit()"
                />
                <MmField
                    v-model="hoja.desfase_y"
                    label="Y"
                    aria-label="Desfase vertical"
                    :min="-10"
                    :max="10"
                    @commit="d.commit()"
                />
            </div>
            <p class="text-[11px] leading-relaxed text-muted-foreground">
                Si tu impresora imprime corrido respecto a las etiquetas, mide
                la diferencia en una hoja de prueba y compénsala aquí (valores
                negativos mueven hacia arriba o a la izquierda).
            </p>
        </PanelSection>
    </div>
</template>
