<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { capturePointer } from '@/lib/labels/layout';

/**
 * Campo numérico compacto estilo inspector: prefijo (X, Y, An…) que además
 * sirve para «arrastrar y ajustar» el valor con el mouse, unidad al final y
 * flechas ↑/↓ (Shift = ×10).
 */
const props = withDefaults(
    defineProps<{
        label: string;
        ariaLabel?: string;
        min?: number;
        max?: number;
        step?: number;
        unit?: string;
        decimals?: number;
        disabled?: boolean;
        nullable?: boolean;
        placeholder?: string;
    }>(),
    {
        ariaLabel: undefined,
        min: -Infinity,
        max: Infinity,
        step: 0.1,
        unit: 'mm',
        decimals: 1,
        disabled: false,
        nullable: false,
        placeholder: '',
    },
);

const model = defineModel<number | null>({ required: true });
const emit = defineEmits<{ commit: [] }>();

const draft = ref(format(model.value));
const focused = ref(false);

function format(value: number | null): string {
    if (value === null || value === undefined || Number.isNaN(value)) {
        return '';
    }

    return Number(value.toFixed(props.decimals)).toString();
}

watch(model, (value) => {
    if (!focused.value) {
        draft.value = format(value);
    }
});

function clampValue(value: number): number {
    const factor = 10 ** props.decimals;

    return (
        Math.round(Math.min(props.max, Math.max(props.min, value)) * factor) /
        factor
    );
}

function apply() {
    const raw = draft.value.replace(',', '.').trim();

    if (raw === '' && props.nullable) {
        model.value = null;
        emit('commit');

        return;
    }

    const value = Number(raw);

    if (Number.isFinite(value)) {
        model.value = clampValue(value);
        emit('commit');
    }

    draft.value = format(model.value);
}

function onKey(event: KeyboardEvent) {
    if (event.key === 'ArrowUp' || event.key === 'ArrowDown') {
        event.preventDefault();
        const delta =
            (event.key === 'ArrowUp' ? 1 : -1) *
            props.step *
            (event.shiftKey ? 10 : 1);
        model.value = clampValue((model.value ?? 0) + delta);
        draft.value = format(model.value);
    } else if (event.key === 'Enter') {
        (event.target as HTMLInputElement).blur();
    } else if (event.key === 'Escape') {
        draft.value = format(model.value);
        (event.target as HTMLInputElement).blur();
    }
}

// Arrastrar el prefijo: 1 px = 1 paso (Shift ×10).
let scrubStart = 0;
let scrubValue = 0;
let scrubbing = false;

function onScrubDown(event: PointerEvent) {
    if (props.disabled) {
        return;
    }

    scrubStart = event.clientX;
    scrubValue = model.value ?? 0;
    scrubbing = true;
    capturePointer(event);
}

function onScrubMove(event: PointerEvent) {
    if (!scrubbing) {
        return;
    }

    const delta =
        (event.clientX - scrubStart) * props.step * (event.shiftKey ? 10 : 1);
    model.value = clampValue(scrubValue + delta);
    draft.value = format(model.value);
}

function onScrubUp() {
    if (scrubbing) {
        scrubbing = false;
        emit('commit');
    }
}

const id = `mm-${Math.random().toString(36).slice(2, 9)}`;
const unitLabel = computed(() => props.unit);
</script>

<template>
    <div
        class="group flex h-7 min-w-0 items-center rounded-md border border-transparent bg-muted/70 text-xs transition-colors focus-within:border-ring focus-within:bg-background hover:border-border"
        :class="disabled ? 'opacity-50' : ''"
    >
        <label
            :for="id"
            class="flex h-full w-6 shrink-0 cursor-ew-resize items-center justify-center text-[11px] font-medium text-muted-foreground select-none"
            :title="`Arrastra para ajustar ${ariaLabel ?? label}`"
            @pointerdown="onScrubDown"
            @pointermove="onScrubMove"
            @pointerup="onScrubUp"
            @pointercancel="onScrubUp"
            >{{ label }}</label
        >
        <input
            :id="id"
            v-model="draft"
            type="text"
            inputmode="decimal"
            :aria-label="ariaLabel ?? label"
            :disabled="disabled"
            :placeholder="placeholder"
            class="h-full w-full min-w-0 bg-transparent pr-1 font-mono text-xs text-foreground tabular-nums outline-none placeholder:text-muted-foreground"
            @focus="focused = true"
            @blur="
                focused = false;
                apply();
            "
            @keydown="onKey"
        />
        <span
            v-if="unitLabel"
            class="shrink-0 pr-2 text-[10px] text-muted-foreground select-none"
            >{{ unitLabel }}</span
        >
    </div>
</template>
