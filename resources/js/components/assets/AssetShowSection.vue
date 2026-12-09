<script setup lang="ts">
import type { LucideIcon } from '@lucide/vue';

/**
 * Sección de la ficha del activo: título corto con ícono neutro, acciones
 * opcionales a la derecha y el contenido. `flush` quita el relleno para
 * listas que llegan al borde.
 */
defineProps<{
    title: string;
    icon?: LucideIcon;
    count?: number | string | null;
    flush?: boolean;
}>();
</script>

<template>
    <section
        class="min-w-0 rounded-xl border border-border bg-card shadow-[var(--shadow-soft)]"
        :aria-label="title"
    >
        <header
            class="flex min-h-11 items-center gap-2 border-b border-border py-1 pr-2 pl-4"
        >
            <component
                :is="icon"
                v-if="icon"
                class="size-4 shrink-0 text-ink-3"
                stroke-width="1.75"
                aria-hidden="true"
            />
            <h2 class="truncate text-sm font-semibold text-foreground">
                {{ title }}
            </h2>
            <span
                v-if="count"
                class="rounded-md bg-muted px-1.5 text-xs leading-5 font-medium text-muted-foreground tabular-nums"
                >{{ count }}</span
            >
            <div
                v-if="$slots.actions"
                class="ml-auto flex shrink-0 items-center gap-1"
            >
                <slot name="actions" />
            </div>
        </header>
        <div :class="flush ? '' : 'px-4 py-1.5'">
            <slot />
        </div>
    </section>
</template>
