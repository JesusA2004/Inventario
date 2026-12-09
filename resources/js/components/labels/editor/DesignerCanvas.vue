<script setup lang="ts">
import { Maximize, Minus, Plus } from '@lucide/vue';
import {
    computed,
    nextTick,
    onBeforeUnmount,
    onMounted,
    reactive,
    ref,
    watch,
} from 'vue';
import LabelRender from '@/components/labels/LabelRender.vue';
import { useDesigner } from '@/lib/labels/designer';
import { FONT_STACKS } from '@/lib/labels/fonts';
import { capturePointer, clamp, formatMm, mm } from '@/lib/labels/layout';
import type { LabelElement } from '@/lib/labels/types';

/**
 * Lienzo del diseñador: etiqueta a escala real con zoom, reglas en mm,
 * cuadrícula tipo tapete de corte, selección, arrastre y redimensionado con
 * el mouse (elementos y la propia etiqueta), guías inteligentes y atajos.
 */
const d = useDesigner();
const emit = defineEmits<{ editText: [] }>();

const RULER = 20;
const PX_PER_MM = 96 / 25.4;
const ZOOMS = [1, 2, 4];

const viewport = ref<HTMLElement | null>(null);
const view = reactive({ zoom: 2, ox: 80, oy: 80, w: 800, h: 600 });
const scale = computed(() => view.zoom * PX_PER_MM);

const W = computed(() => d.state.ancho_mm);
const H = computed(() => d.state.alto_mm);

// ---------------------------------------------------------------- zoom/pan
function fit() {
    const el = viewport.value;

    if (!el) {
        return;
    }

    const aw = el.clientWidth - RULER;
    const ah = el.clientHeight - RULER;
    const pad = 72;
    const zoom = clamp(
        Math.min(
            (aw - pad * 2) / (W.value * PX_PER_MM),
            (ah - pad * 2) / (H.value * PX_PER_MM),
        ),
        0.25,
        8,
    );
    view.zoom = Math.round(zoom * 100) / 100;
    view.ox = RULER + (aw - W.value * scale.value) / 2;
    view.oy = RULER + (ah - H.value * scale.value) / 2;
}

function setZoom(zoom: number, anchor?: { x: number; y: number }) {
    const el = viewport.value;
    const ax = anchor?.x ?? (el ? RULER + (el.clientWidth - RULER) / 2 : 0);
    const ay = anchor?.y ?? (el ? RULER + (el.clientHeight - RULER) / 2 : 0);
    const mx = (ax - view.ox) / scale.value;
    const my = (ay - view.oy) / scale.value;
    view.zoom = clamp(zoom, 0.25, 8);
    view.ox = ax - mx * scale.value;
    view.oy = ay - my * scale.value;
}

function onWheel(event: WheelEvent) {
    if (event.ctrlKey || event.metaKey) {
        const rect = viewport.value!.getBoundingClientRect();
        setZoom(view.zoom * Math.exp(-event.deltaY * 0.0025), {
            x: event.clientX - rect.left,
            y: event.clientY - rect.top,
        });

        return;
    }

    view.ox -= event.shiftKey ? event.deltaY : event.deltaX;
    view.oy -= event.shiftKey ? 0 : event.deltaY;
}

const spaceHeld = ref(false);
let pan: { x: number; y: number; ox: number; oy: number } | null = null;

function onBackgroundDown(event: PointerEvent) {
    if (event.button === 1 || spaceHeld.value) {
        event.preventDefault();
        pan = { x: event.clientX, y: event.clientY, ox: view.ox, oy: view.oy };
        capturePointer(event);

        return;
    }

    if (event.button === 0) {
        d.select(null);
    }
}

function onBackgroundMove(event: PointerEvent) {
    if (pan) {
        view.ox = pan.ox + event.clientX - pan.x;
        view.oy = pan.oy + event.clientY - pan.y;
    }
}

function onBackgroundUp() {
    pan = null;
}

// ------------------------------------------------------------ interacción
type Guide = { axis: 'x' | 'y'; at: number };
const guides = ref<Guide[]>([]);
const hoveredId = ref<string | null>(null);
const badge = ref<string | null>(null);
const badgeOnLabel = ref(false);

type Drag =
    | {
          kind: 'move';
          id: string;
          sx: number;
          sy: number;
          x: number;
          y: number;
      }
    | {
          kind: 'resize';
          id: string;
          dir: string;
          sx: number;
          sy: number;
          rect: { x: number; y: number; w: number; h: number };
      }
    | {
          kind: 'label';
          dir: string;
          sx: number;
          sy: number;
          w: number;
          h: number;
      };

let drag: Drag | null = null;

const snap = (value: number, alt: boolean) =>
    alt ? mm(value) : Math.round(value * 2) / 2;

function snapTargets(excludeId: string) {
    const xs = [0, W.value / 2, W.value];
    const ys = [0, H.value / 2, H.value];

    for (const el of d.state.diseno.elements) {
        if (el.id === excludeId || !el.visible) {
            continue;
        }

        xs.push(el.x, el.x + el.w / 2, el.x + el.w);
        ys.push(el.y, el.y + el.h / 2, el.y + el.h);
    }

    return { xs, ys };
}

/** Ajusta una posición a la guía más cercana (bordes y centros). */
function smartSnap(
    start: number,
    size: number,
    targets: number[],
    threshold: number,
): { value: number; guide: number | null } {
    let best: { value: number; guide: number; dist: number } | null = null;

    for (const target of targets) {
        for (const offset of [0, size / 2, size]) {
            const dist = Math.abs(start + offset - target);

            if (dist <= threshold && (!best || dist < best.dist)) {
                best = { value: target - offset, guide: target, dist };
            }
        }
    }

    return best
        ? { value: mm(best.value), guide: best.guide }
        : { value: start, guide: null };
}

function startMove(event: PointerEvent, el: LabelElement) {
    if (event.button !== 0 || spaceHeld.value) {
        return;
    }

    event.stopPropagation();
    d.select(el.id);

    if (el.bloqueado) {
        return;
    }

    capturePointer(event);
    d.interacting.value = true;
    drag = {
        kind: 'move',
        id: el.id,
        sx: event.clientX,
        sy: event.clientY,
        x: el.x,
        y: el.y,
    };
}

function startResize(event: PointerEvent, el: LabelElement, dir: string) {
    if (event.button !== 0) {
        return;
    }

    event.stopPropagation();
    capturePointer(event);
    d.interacting.value = true;
    drag = {
        kind: 'resize',
        id: el.id,
        dir,
        sx: event.clientX,
        sy: event.clientY,
        rect: { x: el.x, y: el.y, w: el.w, h: el.h },
    };
}

function startLabelResize(event: PointerEvent, dir: string) {
    if (event.button !== 0) {
        return;
    }

    event.stopPropagation();
    capturePointer(event);
    d.interacting.value = true;
    drag = {
        kind: 'label',
        dir,
        sx: event.clientX,
        sy: event.clientY,
        w: W.value,
        h: H.value,
    };
}

function onPointerMove(event: PointerEvent) {
    if (!drag) {
        return;
    }

    const dx = (event.clientX - drag.sx) / scale.value;
    const dy = (event.clientY - drag.sy) / scale.value;
    const alt = event.altKey;

    badgeOnLabel.value = drag.kind === 'label';

    if (drag.kind === 'label') {
        const w = drag.dir.includes('e') ? snap(drag.w + dx, alt) : drag.w;
        const h = drag.dir.includes('s') ? snap(drag.h + dy, alt) : drag.h;
        d.resizeLabel(w, h);
        badge.value = `${formatMm(d.state.ancho_mm)} × ${formatMm(d.state.alto_mm)} mm`;

        return;
    }

    const dragId = drag.id;
    const el = d.state.diseno.elements.find((e) => e.id === dragId);

    if (!el) {
        return;
    }

    if (drag.kind === 'move') {
        let x = snap(drag.x + dx, alt);
        let y = snap(drag.y + dy, alt);
        const next: Guide[] = [];

        if (!alt) {
            const { xs, ys } = snapTargets(el.id);
            const threshold = 5 / scale.value;
            const sx = smartSnap(drag.x + dx, el.w, xs, threshold);
            const sy = smartSnap(drag.y + dy, el.h, ys, threshold);

            if (sx.guide !== null) {
                x = sx.value;
                next.push({ axis: 'x', at: sx.guide });
            }

            if (sy.guide !== null) {
                y = sy.value;
                next.push({ axis: 'y', at: sy.guide });
            }
        }

        el.x = mm(clamp(x, -el.w + 1, W.value - 0.5));
        el.y = mm(clamp(y, -el.h + 0.1, H.value - 0.1));
        guides.value = next;
        badge.value = `X ${formatMm(el.x)}  Y ${formatMm(el.y)}`;

        return;
    }

    // Redimensionar
    const r = drag.rect;
    const dir = drag.dir;
    const minW = el.tipo === 'linea' ? 0.2 : 1;
    const minH = el.tipo === 'linea' ? 0.2 : 1;
    let left = r.x;
    let top = r.y;
    let right = r.x + r.w;
    let bottom = r.y + r.h;

    if (dir.includes('e')) {
        right = snap(right + dx, alt);
    }

    if (dir.includes('w')) {
        left = snap(left + dx, alt);
    }

    if (dir.includes('s')) {
        bottom = snap(bottom + dy, alt);
    }

    if (dir.includes('n')) {
        top = snap(top + dy, alt);
    }

    if (right - left < minW) {
        if (dir.includes('w')) {
            left = right - minW;
        } else {
            right = left + minW;
        }
    }

    if (bottom - top < minH) {
        if (dir.includes('n')) {
            top = bottom - minH;
        } else {
            bottom = top + minH;
        }
    }

    let w = right - left;
    let h = bottom - top;
    const keepRatio = el.tipo === 'qr' || event.shiftKey;

    if (keepRatio) {
        const ratio = el.tipo === 'qr' ? 1 : r.w / r.h;
        const horizontal = dir.includes('e') || dir.includes('w');
        const vertical = dir.includes('n') || dir.includes('s');

        if (horizontal && (!vertical || w / ratio >= h)) {
            h = w / ratio;
        } else {
            w = h * ratio;
        }

        if (dir.includes('w')) {
            left = r.x + r.w - w;
        }

        if (dir.includes('n')) {
            top = r.y + r.h - h;
        }

        // Asas laterales: el otro eje crece desde el centro.
        if (!vertical) {
            top = r.y + (r.h - h) / 2;
        }

        if (!horizontal) {
            left = r.x + (r.w - w) / 2;
        }
    }

    el.x = mm(left);
    el.y = mm(top);
    el.w = mm(Math.max(minW, w));
    el.h = mm(Math.max(minH, h));

    if (el.tipo === 'qr') {
        el.h = el.w;
    }

    badge.value = `${formatMm(el.w)} × ${formatMm(el.h)} mm`;
}

function onPointerUp(event: PointerEvent) {
    const target = event.currentTarget as HTMLElement;

    if (target.hasPointerCapture?.(event.pointerId)) {
        target.releasePointerCapture(event.pointerId);
    }

    if (drag) {
        drag = null;
        guides.value = [];
        badge.value = null;
        d.interacting.value = false;
        d.commit();
    }
}

// ---------------------------------------------------------------- teclado
function isEditable(target: EventTarget | null): boolean {
    const el = target as HTMLElement | null;

    return (
        !!el &&
        (el.isContentEditable ||
            ['INPUT', 'TEXTAREA', 'SELECT'].includes(el.tagName) ||
            el.getAttribute('role') === 'combobox')
    );
}

function onKeyDown(event: KeyboardEvent) {
    if (event.key === ' ' && !isEditable(event.target)) {
        spaceHeld.value = true;
    }

    if (isEditable(event.target)) {
        return;
    }

    const mod = event.ctrlKey || event.metaKey;
    const key = event.key.toLowerCase();

    if (mod && key === 'z' && !event.shiftKey) {
        event.preventDefault();
        d.undo();
    } else if (mod && (key === 'y' || (key === 'z' && event.shiftKey))) {
        event.preventDefault();
        d.redo();
    } else if (mod && key === 'd') {
        event.preventDefault();
        d.duplicate();
    } else if (mod && (key === '0' || key === '1')) {
        event.preventDefault();

        if (key === '0') {
            fit();
        } else {
            setZoom(1);
        }
    } else if (
        (event.key === 'Delete' || event.key === 'Backspace') &&
        d.selected.value
    ) {
        event.preventDefault();
        d.remove();
    } else if (event.key === 'Escape') {
        d.select(null);
    } else if (event.key.startsWith('Arrow') && d.selected.value) {
        event.preventDefault();
        const step = event.shiftKey ? 1 : 0.1;
        const dx =
            event.key === 'ArrowLeft'
                ? -step
                : event.key === 'ArrowRight'
                  ? step
                  : 0;
        const dy =
            event.key === 'ArrowUp'
                ? -step
                : event.key === 'ArrowDown'
                  ? step
                  : 0;
        d.nudge(dx, dy);
    } else if ((key === '+' || key === '=') && !mod) {
        setZoom(view.zoom * 1.25);
    } else if (key === '-' && !mod) {
        setZoom(view.zoom / 1.25);
    }
}

function onKeyUp(event: KeyboardEvent) {
    if (event.key === ' ') {
        spaceHeld.value = false;
    }
}

// --------------------------------------------------------------- reglas
type Tick = { pos: number; major: boolean; label: string | null };

function ticks(length: number, origin: number): Tick[] {
    const s = scale.value;
    const majors = [5, 10, 20, 50, 100];
    const major = majors.find((m) => m * s >= 44) ?? 100;
    const minor =
        [major / 10, major / 5, major / 2, major].find((m) => m * s >= 5) ??
        major;
    const start = Math.floor((RULER - origin) / s / minor) * minor;
    const end = (length - origin) / s;
    const out: Tick[] = [];

    for (let v = start; v <= end; v += minor) {
        const value = Math.round(v * 1000) / 1000;
        const isMajor =
            Math.abs(value / major - Math.round(value / major)) < 1e-6;
        out.push({
            pos: origin + value * s,
            major: isMajor,
            label: isMajor ? String(Math.round(value)) : null,
        });

        if (out.length > 600) {
            break;
        }
    }

    return out;
}

const topTicks = computed(() => ticks(view.w, view.ox));
const leftTicks = computed(() => ticks(view.h, view.oy));

const selectionBox = computed(() => {
    const el = d.selected.value;

    if (!el) {
        return null;
    }

    return {
        left: view.ox + el.x * scale.value,
        top: view.oy + el.y * scale.value,
        width: el.w * scale.value,
        height: el.h * scale.value,
    };
});

const HANDLES = [
    { dir: 'nw', x: 0, y: 0, cursor: 'nwse-resize' },
    { dir: 'n', x: 0.5, y: 0, cursor: 'ns-resize' },
    { dir: 'ne', x: 1, y: 0, cursor: 'nesw-resize' },
    { dir: 'e', x: 1, y: 0.5, cursor: 'ew-resize' },
    { dir: 'se', x: 1, y: 1, cursor: 'nwse-resize' },
    { dir: 's', x: 0.5, y: 1, cursor: 'ns-resize' },
    { dir: 'sw', x: 0, y: 1, cursor: 'nesw-resize' },
    { dir: 'w', x: 0, y: 0.5, cursor: 'ew-resize' },
];

const gridStyle = computed(() => {
    const s = scale.value;
    const minor = s >= 5 ? s : s * 5;
    const line = 'color-mix(in srgb, var(--muted-foreground) 9%, transparent)';
    const strong =
        'color-mix(in srgb, var(--muted-foreground) 18%, transparent)';
    const pos = `${view.ox}px ${view.oy}px`;

    return {
        backgroundImage: [
            `linear-gradient(to right, ${strong} 1px, transparent 1px)`,
            `linear-gradient(to bottom, ${strong} 1px, transparent 1px)`,
            `linear-gradient(to right, ${line} 1px, transparent 1px)`,
            `linear-gradient(to bottom, ${line} 1px, transparent 1px)`,
        ].join(','),
        backgroundSize: [
            `${s * 10}px ${s * 10}px`,
            `${s * 10}px ${s * 10}px`,
            `${minor}px ${minor}px`,
            `${minor}px ${minor}px`,
        ].join(','),
        backgroundPosition: [pos, pos, pos, pos].join(','),
    };
});

const zoomLabel = computed(() => `${Math.round(view.zoom * 100)} %`);

let resizeObserver: ResizeObserver | null = null;

onMounted(() => {
    window.addEventListener('keydown', onKeyDown);
    window.addEventListener('keyup', onKeyUp);

    if (viewport.value) {
        resizeObserver = new ResizeObserver(() => {
            view.w = viewport.value?.clientWidth ?? view.w;
            view.h = viewport.value?.clientHeight ?? view.h;
        });
        resizeObserver.observe(viewport.value);
        view.w = viewport.value.clientWidth;
        view.h = viewport.value.clientHeight;
    }

    nextTick(fit);
});

onBeforeUnmount(() => {
    window.removeEventListener('keydown', onKeyDown);
    window.removeEventListener('keyup', onKeyUp);
    resizeObserver?.disconnect();
});

// Reencuadrar si la etiqueta cambia mucho de tamaño desde el inspector.
watch(
    () => [d.state.ancho_mm, d.state.alto_mm],
    () => {
        const el = viewport.value;

        if (!el || drag) {
            return;
        }

        const right = view.ox + W.value * scale.value;
        const bottom = view.oy + H.value * scale.value;

        if (right > el.clientWidth - 16 || bottom > el.clientHeight - 16) {
            fit();
        }
    },
);

const fontStacks = FONT_STACKS;

defineExpose({ fit, setZoom });
</script>

<template>
    <div
        ref="viewport"
        class="relative h-full w-full overflow-hidden bg-muted/40 select-none"
        :class="spaceHeld ? 'cursor-grab' : ''"
        style="touch-action: none"
        @wheel.prevent="onWheel"
    >
        <!-- Tapete con cuadrícula en mm -->
        <div
            class="absolute inset-0"
            :style="gridStyle"
            @pointerdown="onBackgroundDown"
            @pointermove="onBackgroundMove"
            @pointerup="onBackgroundUp"
            @pointercancel="onBackgroundUp"
        />

        <!-- Etiqueta -->
        <div
            class="absolute"
            :style="{
                left: `${view.ox}px`,
                top: `${view.oy}px`,
                width: `${W * scale}px`,
                height: `${H * scale}px`,
            }"
        >
            <div
                class="absolute inset-0 shadow-[0_1px_2px_rgb(15_23_42/0.10),0_8px_28px_rgb(15_23_42/0.12)]"
                :style="{ borderRadius: `${d.state.radio_mm * scale}px` }"
            >
                <LabelRender
                    :ancho="W"
                    :alto="H"
                    :radio="d.state.radio_mm"
                    :diseno="d.state.diseno"
                    :data="d.previewData.value"
                    :scale="scale"
                    :fonts="fontStacks"
                    :company-logo="d.companyLogo.value"
                    editing
                />
            </div>
            <!-- Línea de troquel -->
            <div
                class="pointer-events-none absolute inset-0 ring-1 ring-foreground/25"
                :style="{ borderRadius: `${d.state.radio_mm * scale}px` }"
            />

            <!-- Zonas de selección de cada elemento -->
            <div class="absolute inset-0">
                <div
                    v-for="el in d.state.diseno.elements"
                    v-show="el.visible"
                    :key="el.id"
                    class="absolute"
                    :class="[
                        el.bloqueado ? 'cursor-default' : 'cursor-move',
                        hoveredId === el.id && d.selectedId.value !== el.id
                            ? 'outline outline-1 outline-primary/60'
                            : '',
                    ]"
                    :style="{
                        left: `${el.x * scale}px`,
                        top: `${el.y * scale}px`,
                        width: `${Math.max(el.w * scale, 4)}px`,
                        height: `${Math.max(el.h * scale, 4)}px`,
                    }"
                    :aria-label="el.nombre ?? el.tipo"
                    @pointerenter="hoveredId = el.id"
                    @pointerleave="hoveredId = null"
                    @pointerdown="startMove($event, el)"
                    @pointermove="onPointerMove"
                    @pointerup="onPointerUp"
                    @pointercancel="onPointerUp"
                    @dblclick="el.tipo === 'texto' && emit('editText')"
                />
            </div>

            <!-- Guías inteligentes -->
            <template v-for="(g, i) in guides" :key="i">
                <div
                    v-if="g.axis === 'x'"
                    class="pointer-events-none absolute w-px bg-destructive"
                    :style="{
                        left: `${g.at * scale}px`,
                        top: '-12px',
                        height: `calc(100% + 24px)`,
                    }"
                />
                <div
                    v-else
                    class="pointer-events-none absolute h-px bg-destructive"
                    :style="{
                        top: `${g.at * scale}px`,
                        left: '-12px',
                        width: `calc(100% + 24px)`,
                    }"
                />
            </template>

            <!-- Asas para cambiar el tamaño de la etiqueta -->
            <button
                type="button"
                class="absolute top-0 -right-[5px] h-full w-[10px] cursor-ew-resize focus-visible:outline-none"
                aria-label="Arrastra para cambiar el ancho de la etiqueta"
                tabindex="-1"
                @pointerdown="startLabelResize($event, 'e')"
                @pointermove="onPointerMove"
                @pointerup="onPointerUp"
                @pointercancel="onPointerUp"
            >
                <span
                    class="absolute top-1/2 left-1/2 h-6 w-[5px] -translate-x-1/2 -translate-y-1/2 rounded-full border border-primary bg-background"
                />
            </button>
            <button
                type="button"
                class="absolute -bottom-[5px] left-0 h-[10px] w-full cursor-ns-resize focus-visible:outline-none"
                aria-label="Arrastra para cambiar el alto de la etiqueta"
                tabindex="-1"
                @pointerdown="startLabelResize($event, 's')"
                @pointermove="onPointerMove"
                @pointerup="onPointerUp"
                @pointercancel="onPointerUp"
            >
                <span
                    class="absolute top-1/2 left-1/2 h-[5px] w-6 -translate-x-1/2 -translate-y-1/2 rounded-full border border-primary bg-background"
                />
            </button>
            <button
                type="button"
                class="absolute -right-[7px] -bottom-[7px] size-[14px] cursor-nwse-resize rounded-[3px] border border-primary bg-background focus-visible:outline-none"
                aria-label="Arrastra para cambiar el tamaño de la etiqueta"
                tabindex="-1"
                @pointerdown="startLabelResize($event, 'se')"
                @pointermove="onPointerMove"
                @pointerup="onPointerUp"
                @pointercancel="onPointerUp"
            />
        </div>

        <!-- Selección -->
        <div
            v-if="selectionBox && d.selected.value"
            class="pointer-events-none absolute outline outline-1 outline-primary"
            :style="{
                left: `${selectionBox.left}px`,
                top: `${selectionBox.top}px`,
                width: `${selectionBox.width}px`,
                height: `${selectionBox.height}px`,
            }"
        >
            <template v-if="!d.selected.value.bloqueado">
                <span
                    v-for="h in HANDLES"
                    :key="h.dir"
                    class="pointer-events-auto absolute size-[9px] -translate-x-1/2 -translate-y-1/2 rounded-[2px] border border-primary bg-background"
                    :style="{
                        left: `${h.x * 100}%`,
                        top: `${h.y * 100}%`,
                        cursor: h.cursor,
                    }"
                    @pointerdown="startResize($event, d.selected.value!, h.dir)"
                    @pointermove="onPointerMove"
                    @pointerup="onPointerUp"
                    @pointercancel="onPointerUp"
                />
            </template>
        </div>

        <!-- Medidas mientras se arrastra -->
        <div
            v-if="badge"
            class="pointer-events-none absolute rounded bg-foreground px-1.5 py-0.5 font-mono text-[11px] text-background tabular-nums"
            :style="
                badgeOnLabel || !selectionBox
                    ? {
                          left: `${view.ox + W * scale + 12}px`,
                          top: `${view.oy + H * scale + 12}px`,
                      }
                    : {
                          left: `${selectionBox.left}px`,
                          top: `${selectionBox.top + selectionBox.height + 8}px`,
                      }
            "
        >
            {{ badge }}
        </div>

        <!-- Reglas -->
        <svg
            class="pointer-events-none absolute top-0 left-0 border-b border-border bg-background"
            :width="view.w"
            :height="RULER"
            aria-hidden="true"
        >
            <rect
                :x="view.ox"
                y="0"
                :width="W * scale"
                :height="RULER"
                class="fill-muted"
            />
            <rect
                v-if="selectionBox"
                :x="selectionBox.left"
                y="0"
                :width="selectionBox.width"
                :height="RULER"
                class="fill-primary/15"
            />
            <g class="stroke-muted-foreground/60">
                <line
                    v-for="t in topTicks"
                    :key="`t${t.pos}`"
                    :x1="t.pos"
                    :x2="t.pos"
                    :y1="t.major ? 6 : 14"
                    :y2="RULER"
                    stroke-width="1"
                    shape-rendering="crispEdges"
                />
            </g>
            <text
                v-for="t in topTicks.filter((t) => t.label !== null)"
                :key="`tl${t.pos}`"
                :x="t.pos + 3"
                y="10"
                class="fill-muted-foreground text-[9px]"
                style="font-variant-numeric: tabular-nums"
            >
                {{ t.label }}
            </text>
        </svg>
        <svg
            class="pointer-events-none absolute top-0 left-0 border-r border-border bg-background"
            :width="RULER"
            :height="view.h"
            aria-hidden="true"
        >
            <rect
                x="0"
                :y="view.oy"
                :width="RULER"
                :height="H * scale"
                class="fill-muted"
            />
            <rect
                v-if="selectionBox"
                x="0"
                :y="selectionBox.top"
                :width="RULER"
                :height="selectionBox.height"
                class="fill-primary/15"
            />
            <g class="stroke-muted-foreground/60">
                <line
                    v-for="t in leftTicks"
                    :key="`l${t.pos}`"
                    :y1="t.pos"
                    :y2="t.pos"
                    :x1="t.major ? 6 : 14"
                    :x2="RULER"
                    stroke-width="1"
                    shape-rendering="crispEdges"
                />
            </g>
            <text
                v-for="t in leftTicks.filter((t) => t.label !== null)"
                :key="`ll${t.pos}`"
                x="10"
                :y="t.pos + 3"
                class="fill-muted-foreground text-[9px]"
                :transform="`rotate(-90 10 ${t.pos + 3})`"
                text-anchor="end"
            >
                {{ t.label }}
            </text>
        </svg>
        <div
            class="absolute top-0 left-0 flex items-center justify-center border-r border-b border-border bg-background text-[9px] text-muted-foreground"
            :style="{ width: `${RULER}px`, height: `${RULER}px` }"
        >
            mm
        </div>

        <!-- Zoom -->
        <div
            class="absolute right-3 bottom-3 flex items-center gap-0.5 rounded-lg border border-border bg-background/95 p-0.5 shadow-sm backdrop-blur"
            role="toolbar"
            aria-label="Zoom"
        >
            <button
                type="button"
                class="flex size-7 items-center justify-center rounded-md text-muted-foreground hover:bg-muted hover:text-foreground focus-visible:ring-[3px] focus-visible:ring-ring/25 focus-visible:outline-none"
                aria-label="Alejar"
                @click="setZoom(view.zoom / 1.25)"
            >
                <Minus class="size-3.5" />
            </button>
            <span
                class="w-12 text-center font-mono text-[11px] text-foreground tabular-nums"
                aria-live="polite"
                >{{ zoomLabel }}</span
            >
            <button
                type="button"
                class="flex size-7 items-center justify-center rounded-md text-muted-foreground hover:bg-muted hover:text-foreground focus-visible:ring-[3px] focus-visible:ring-ring/25 focus-visible:outline-none"
                aria-label="Acercar"
                @click="setZoom(view.zoom * 1.25)"
            >
                <Plus class="size-3.5" />
            </button>
            <span class="mx-0.5 h-4 w-px bg-border" />
            <button
                type="button"
                class="flex h-7 items-center gap-1 rounded-md px-2 text-[11px] font-medium text-muted-foreground hover:bg-muted hover:text-foreground focus-visible:ring-[3px] focus-visible:ring-ring/25 focus-visible:outline-none"
                title="Ajustar a la ventana (Ctrl+0)"
                @click="fit"
            >
                <Maximize class="size-3.5" />
                Ajustar
            </button>
            <button
                v-for="z in ZOOMS"
                :key="z"
                type="button"
                class="h-7 rounded-md px-2 font-mono text-[11px] hover:bg-muted focus-visible:ring-[3px] focus-visible:ring-ring/25 focus-visible:outline-none"
                :class="
                    Math.abs(view.zoom - z) < 0.001
                        ? 'bg-muted text-foreground'
                        : 'text-muted-foreground'
                "
                :title="z === 1 ? 'Tamaño real (Ctrl+1)' : undefined"
                @click="setZoom(z)"
            >
                {{ z * 100 }} %
            </button>
        </div>
    </div>
</template>
