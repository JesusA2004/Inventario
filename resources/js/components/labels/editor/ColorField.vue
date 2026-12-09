<script setup lang="ts">
import { ref, watch } from 'vue';

/**
 * Selector de color: muestra + código hexadecimal editable. Con `nullable`
 * ofrece «Sin color».
 */
const props = withDefaults(
    defineProps<{
        label: string;
        nullable?: boolean;
    }>(),
    { nullable: false },
);

const model = defineModel<string | null>({ required: true });
const draft = ref(model.value ?? '');

watch(model, (value) => (draft.value = value ?? ''));

function applyDraft() {
    const value = draft.value.trim();

    if (value === '' && props.nullable) {
        model.value = null;

        return;
    }

    const normalized = value.startsWith('#') ? value : `#${value}`;

    if (/^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/.test(normalized)) {
        model.value = normalized.toLowerCase();
    } else {
        draft.value = model.value ?? '';
    }
}

function expand(hex: string | null): string {
    if (!hex) {
        return '#ffffff';
    }

    return hex.length === 4
        ? `#${hex[1]}${hex[1]}${hex[2]}${hex[2]}${hex[3]}${hex[3]}`
        : hex.slice(0, 7);
}
</script>

<template>
    <div
        class="flex h-7 min-w-0 items-center gap-1.5 rounded-md border border-transparent bg-muted/70 pr-1 pl-1 text-xs focus-within:border-ring focus-within:bg-background hover:border-border"
    >
        <label
            class="relative size-5 shrink-0 cursor-pointer overflow-hidden rounded-[4px] shadow-[inset_0_0_0_1px_rgb(0_0_0/0.15)]"
            :style="{
                background: model ?? undefined,
                backgroundImage: model
                    ? undefined
                    : 'linear-gradient(135deg, transparent 45%, rgb(220 38 38) 45%, rgb(220 38 38) 55%, transparent 55%)',
            }"
        >
            <span class="sr-only">{{ label }}</span>
            <input
                type="color"
                class="absolute inset-0 cursor-pointer opacity-0"
                :value="expand(model)"
                :aria-label="label"
                @input="model = ($event.target as HTMLInputElement).value"
            />
        </label>
        <input
            v-model="draft"
            type="text"
            class="h-full w-full min-w-0 bg-transparent font-mono text-xs text-foreground uppercase outline-none placeholder:text-muted-foreground placeholder:normal-case"
            :aria-label="`${label} (hexadecimal)`"
            :placeholder="nullable ? 'Sin color' : ''"
            maxlength="7"
            @blur="applyDraft"
            @keydown.enter="($event.target as HTMLInputElement).blur()"
        />
        <button
            v-if="nullable && model"
            type="button"
            class="shrink-0 rounded px-1 text-[10px] text-muted-foreground hover:text-foreground focus-visible:ring-[3px] focus-visible:ring-ring/25 focus-visible:outline-none"
            @click="model = null"
        >
            Quitar
        </button>
    </div>
</template>
