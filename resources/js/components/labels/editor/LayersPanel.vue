<script setup lang="ts">
import {
    Eye,
    EyeOff,
    GripVertical,
    Image,
    Lock,
    Minus,
    QrCode,
    Square,
    Type,
    Unlock,
} from '@lucide/vue';
import type { Component } from 'vue';
import { computed, ref } from 'vue';
import { useDesigner } from '@/lib/labels/designer';
import { ELEMENT_LABELS } from '@/lib/labels/factory';
import { resolvePlaceholders } from '@/lib/labels/placeholders';
import type { ElementType, LabelElement } from '@/lib/labels/types';

/**
 * Agregar elementos y lista de capas (arriba = al frente). Las capas se
 * reordenan arrastrando o con Alt+↑/↓; cada una se puede ocultar o bloquear.
 */
const d = useDesigner();

const ICONS: Record<ElementType, Component> = {
    texto: Type,
    qr: QrCode,
    logo: Image,
    linea: Minus,
    rect: Square,
};

const ADD: { tipo: ElementType; label: string }[] = [
    { tipo: 'texto', label: 'Texto' },
    { tipo: 'qr', label: 'QR' },
    { tipo: 'logo', label: 'Logo' },
    { tipo: 'linea', label: 'Línea' },
    { tipo: 'rect', label: 'Rect.' },
];

// La lista se muestra invertida: la última capa (al frente) va arriba.
const layers = computed(() => [...d.state.diseno.elements].reverse());

function title(el: LabelElement): string {
    if (el.nombre) {
        return el.nombre;
    }

    if (el.tipo === 'texto') {
        return (
            resolvePlaceholders(el.contenido, d.previewData.value) ||
            el.contenido ||
            'Texto vacío'
        );
    }

    return ELEMENT_LABELS[el.tipo];
}

function realIndex(id: string): number {
    return d.state.diseno.elements.findIndex((e) => e.id === id);
}

const dragging = ref<string | null>(null);
const dropTarget = ref<string | null>(null);

function onDragStart(event: DragEvent, id: string) {
    dragging.value = id;
    event.dataTransfer?.setData('text/plain', id);

    if (event.dataTransfer) {
        event.dataTransfer.effectAllowed = 'move';
    }
}

function onDrop(id: string) {
    if (dragging.value && dragging.value !== id) {
        d.reorder(dragging.value, realIndex(id));
    }

    dragging.value = null;
    dropTarget.value = null;
}

function onRowKey(event: KeyboardEvent, el: LabelElement) {
    if (
        event.altKey &&
        (event.key === 'ArrowUp' || event.key === 'ArrowDown')
    ) {
        event.preventDefault();
        event.stopPropagation();
        d.reorder(el.id, realIndex(el.id) + (event.key === 'ArrowUp' ? 1 : -1));
    } else if (event.key === 'Enter' || event.key === ' ') {
        event.preventDefault();
        d.select(el.id);
    }
}

function toggle(el: LabelElement, key: 'visible' | 'bloqueado') {
    el[key] = !el[key];
    d.commit();
}

const full = computed(
    () => d.state.diseno.elements.length >= d.config.limits.max_elements,
);
</script>

<template>
    <div class="flex h-full flex-col">
        <div class="border-b border-border p-3">
            <p
                class="mb-2 text-[11px] font-semibold tracking-wide text-muted-foreground uppercase"
            >
                Agregar
            </p>
            <div class="grid grid-cols-5 gap-1">
                <button
                    v-for="item in ADD"
                    :key="item.tipo"
                    type="button"
                    class="flex flex-col items-center gap-1 rounded-md border border-border bg-background py-1.5 text-[10px] text-muted-foreground transition-colors hover:border-primary/40 hover:text-foreground focus-visible:ring-[3px] focus-visible:ring-ring/25 focus-visible:outline-none disabled:opacity-40"
                    :disabled="full"
                    :title="`Agregar ${ELEMENT_LABELS[item.tipo].toLowerCase()}`"
                    @click="d.add(item.tipo)"
                >
                    <component :is="ICONS[item.tipo]" class="size-4" />
                    {{ item.label }}
                </button>
            </div>
        </div>

        <div class="flex items-center justify-between px-3 pt-3 pb-1.5">
            <p
                class="text-[11px] font-semibold tracking-wide text-muted-foreground uppercase"
            >
                Capas
            </p>
            <span class="text-[11px] text-muted-foreground tabular-nums">{{
                d.state.diseno.elements.length
            }}</span>
        </div>

        <ul
            class="min-h-0 flex-1 space-y-px overflow-y-auto px-1.5 pb-3"
            role="listbox"
            aria-label="Capas de la etiqueta"
        >
            <li
                v-for="el in layers"
                :key="el.id"
                role="option"
                :aria-selected="d.selectedId.value === el.id"
                tabindex="0"
                draggable="true"
                class="group flex h-8 cursor-default items-center gap-1.5 rounded-md pr-1 pl-1 text-xs outline-none focus-visible:ring-2 focus-visible:ring-ring"
                :class="[
                    d.selectedId.value === el.id
                        ? 'bg-primary/10 text-foreground'
                        : 'text-foreground/90 hover:bg-muted',
                    dropTarget === el.id && dragging !== el.id
                        ? 'shadow-[inset_0_2px_0_var(--primary)]'
                        : '',
                    !el.visible ? 'opacity-55' : '',
                ]"
                @click="d.select(el.id)"
                @keydown="onRowKey($event, el)"
                @dragstart="onDragStart($event, el.id)"
                @dragover.prevent="dropTarget = el.id"
                @dragleave="dropTarget = null"
                @drop.prevent="onDrop(el.id)"
                @dragend="
                    dragging = null;
                    dropTarget = null;
                "
            >
                <GripVertical
                    class="size-3.5 shrink-0 cursor-grab text-muted-foreground/50 opacity-0 group-hover:opacity-100"
                    aria-hidden="true"
                />
                <component
                    :is="ICONS[el.tipo]"
                    class="size-3.5 shrink-0 text-muted-foreground"
                    aria-hidden="true"
                />
                <span class="min-w-0 flex-1 truncate">{{ title(el) }}</span>
                <button
                    type="button"
                    class="flex size-6 shrink-0 items-center justify-center rounded text-muted-foreground hover:bg-background hover:text-foreground focus-visible:ring-[3px] focus-visible:ring-ring/25 focus-visible:outline-none"
                    :class="
                        el.bloqueado
                            ? ''
                            : 'opacity-0 group-hover:opacity-100 focus-visible:opacity-100'
                    "
                    :aria-label="
                        el.bloqueado ? 'Desbloquear capa' : 'Bloquear capa'
                    "
                    :aria-pressed="el.bloqueado"
                    @click.stop="toggle(el, 'bloqueado')"
                >
                    <Lock v-if="el.bloqueado" class="size-3.5" />
                    <Unlock v-else class="size-3.5" />
                </button>
                <button
                    type="button"
                    class="flex size-6 shrink-0 items-center justify-center rounded text-muted-foreground hover:bg-background hover:text-foreground focus-visible:ring-[3px] focus-visible:ring-ring/25 focus-visible:outline-none"
                    :class="
                        el.visible
                            ? 'opacity-0 group-hover:opacity-100 focus-visible:opacity-100'
                            : ''
                    "
                    :aria-label="el.visible ? 'Ocultar capa' : 'Mostrar capa'"
                    :aria-pressed="!el.visible"
                    @click.stop="toggle(el, 'visible')"
                >
                    <Eye v-if="el.visible" class="size-3.5" />
                    <EyeOff v-else class="size-3.5" />
                </button>
            </li>
        </ul>

        <div
            class="border-t border-border px-3 py-2.5 text-[11px] leading-relaxed text-muted-foreground"
        >
            <p>
                <kbd class="font-mono">Alt</kbd> desactiva el ajuste a 0.5 mm ·
                <kbd class="font-mono">Shift</kbd> mantiene la proporción ·
                <kbd class="font-mono">Espacio</kbd> + arrastrar mueve la vista
            </p>
        </div>
    </div>
</template>
