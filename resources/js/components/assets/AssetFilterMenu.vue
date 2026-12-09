<script setup lang="ts">
import { ChevronDown } from '@lucide/vue';
import type { LucideIcon } from '@lucide/vue';
import { computed } from 'vue';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuRadioGroup,
    DropdownMenuRadioItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';

/**
 * Chip con menú de una sola opción (estado, tipo, orden…). Se pinta en azul
 * suave sólo cuando el valor difiere del neutro (`noneValue`).
 */
const props = withDefaults(
    defineProps<{
        label: string;
        options: { value: string; label: string }[];
        noneValue?: string;
        icon?: LucideIcon;
        align?: 'start' | 'end';
    }>(),
    { noneValue: 'all', align: 'start' },
);

const model = defineModel<string>({ required: true });

const active = computed(() => model.value !== props.noneValue);
const current = computed(
    () => props.options.find((o) => o.value === model.value)?.label,
);
</script>

<template>
    <DropdownMenu>
        <DropdownMenuTrigger as-child>
            <button
                type="button"
                class="filter-chip"
                :class="active && 'is-active'"
                :aria-label="active ? `${label}: ${current}` : label"
            >
                <component
                    :is="icon"
                    v-if="icon"
                    class="size-3.5 shrink-0"
                    stroke-width="1.75"
                />
                <span class="max-w-40 truncate">{{
                    active ? current : label
                }}</span>
                <ChevronDown
                    class="size-3.5 shrink-0 opacity-60"
                    stroke-width="1.75"
                />
            </button>
        </DropdownMenuTrigger>
        <DropdownMenuContent
            :align="align"
            class="max-h-80 min-w-48 shadow-[var(--shadow-overlay)]"
        >
            <DropdownMenuRadioGroup v-model="model">
                <DropdownMenuRadioItem
                    v-for="option in options"
                    :key="option.value"
                    :value="option.value"
                    class="min-h-9"
                >
                    {{ option.label }}
                </DropdownMenuRadioItem>
            </DropdownMenuRadioGroup>
        </DropdownMenuContent>
    </DropdownMenu>
</template>

<!-- Global: Index.vue reutiliza `filter-chip` para los chips quitables. -->
<style>
.filter-chip {
    position: relative;
    display: inline-flex;
    height: 2.25rem;
    flex-shrink: 0;
    align-items: center;
    gap: 0.375rem;
    border-radius: calc(var(--radius) - 2px);
    border: 1px solid var(--border);
    background: var(--card);
    padding-inline: 0.625rem;
    font-size: 0.8125rem;
    font-weight: 500;
    white-space: nowrap;
    color: var(--foreground);
    outline: none;
    transition:
        background-color var(--dur-micro) var(--ease-out),
        border-color var(--dur-micro) var(--ease-out),
        color var(--dur-micro) var(--ease-out);
}
/* Amplía la zona táctil a 44px sin engordar el chip. */
.filter-chip::after {
    content: '';
    position: absolute;
    inset: -0.25rem 0;
}
.filter-chip:focus-visible {
    border-color: var(--ring);
    box-shadow: 0 0 0 3px color-mix(in oklab, var(--ring) 20%, transparent);
}
.filter-chip.is-active {
    border-color: color-mix(in oklab, var(--primary) 30%, transparent);
    background: var(--primary-soft);
    color: var(--primary);
}
@media (hover: hover) {
    .filter-chip:not(.is-active):hover {
        background: var(--accent);
    }
}
@media (min-width: 1024px) {
    .filter-chip {
        height: 2rem;
    }
}
</style>
