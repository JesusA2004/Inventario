<script setup lang="ts">
import type { LucideIcon } from '@lucide/vue';
import { computed } from 'vue';
import { usePageMeta } from '@/composables/usePageMeta';

/**
 * Estado vacío: ícono del módulo en un marco discreto, qué pasa y qué hacer.
 */
const props = defineProps<{
    title: string;
    description?: string;
    icon?: LucideIcon;
    /** Se acepta por compatibilidad; el estado vacío siempre es neutro. */
    tone?: string;
}>();

const meta = usePageMeta();
const icon = computed(() => props.icon ?? meta.value.icon);
</script>

<template>
    <div
        class="flex flex-col items-center justify-center gap-3 rounded-xl border border-dashed border-border px-6 py-12 text-center"
    >
        <span
            aria-hidden="true"
            class="grid size-11 place-items-center rounded-lg bg-card text-muted-foreground shadow-[var(--shadow-soft)] ring-1 ring-border"
        >
            <component :is="icon" class="size-5" stroke-width="1.75" />
        </span>
        <div class="space-y-1">
            <p class="text-sm font-medium text-foreground">{{ title }}</p>
            <p
                v-if="description"
                class="max-w-xs text-sm text-muted-foreground"
            >
                {{ description }}
            </p>
        </div>
        <div v-if="$slots.action" class="mt-1">
            <slot name="action" />
        </div>
    </div>
</template>
