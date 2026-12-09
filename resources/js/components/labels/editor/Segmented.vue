<script setup lang="ts" generic="T extends string | number">
import type { Component } from 'vue';

/**
 * Control segmentado (radio group) compacto con íconos o texto.
 */
defineProps<{
    options: { value: T; label: string; icon?: Component }[];
    ariaLabel: string;
    iconOnly?: boolean;
}>();

const model = defineModel<T>({ required: true });

function onKey(event: KeyboardEvent, options: { value: T }[]) {
    const index = options.findIndex((o) => o.value === model.value);

    if (event.key === 'ArrowRight' || event.key === 'ArrowDown') {
        event.preventDefault();
        model.value = options[(index + 1) % options.length].value;
    } else if (event.key === 'ArrowLeft' || event.key === 'ArrowUp') {
        event.preventDefault();
        model.value =
            options[(index - 1 + options.length) % options.length].value;
    }
}
</script>

<template>
    <div
        role="radiogroup"
        :aria-label="ariaLabel"
        class="flex h-7 items-stretch gap-0.5 rounded-md bg-muted/70 p-0.5"
        @keydown="onKey($event, options)"
    >
        <button
            v-for="option in options"
            :key="String(option.value)"
            type="button"
            role="radio"
            :aria-checked="model === option.value"
            :aria-label="option.label"
            :title="option.label"
            :tabindex="model === option.value ? 0 : -1"
            class="flex min-w-0 flex-1 items-center justify-center gap-1 rounded-[5px] px-1.5 text-[11px] font-medium text-muted-foreground transition-colors hover:text-foreground focus-visible:ring-[3px] focus-visible:ring-ring/25 focus-visible:outline-none"
            :class="
                model === option.value
                    ? 'bg-background text-foreground shadow-[0_0_0_1px_var(--border),0_1px_1px_rgb(0_0_0/0.04)]'
                    : ''
            "
            @click="model = option.value"
        >
            <component :is="option.icon" v-if="option.icon" class="size-3.5" />
            <span v-if="!iconOnly || !option.icon" class="truncate">{{
                option.label
            }}</span>
        </button>
    </div>
</template>
