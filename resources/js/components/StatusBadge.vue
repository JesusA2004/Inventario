<script setup lang="ts">
import { cn } from '@/lib/utils';

/**
 * Estado operativo: etiqueta neutra con un punto de color. El color identifica
 * el estado sin teñir toda la fila (docs/DISENO.md, "Estados").
 */
withDefaults(
    defineProps<{
        label: string;
        color?: string | null;
        class?: string;
    }>(),
    { color: 'gray' },
);

const dots: Record<string, string> = {
    green: 'bg-success',
    blue: 'bg-primary',
    red: 'bg-destructive',
    amber: 'bg-warning',
    slate: 'bg-ink-3',
    gray: 'bg-ink-3',
    violet: 'bg-p-lilac-ink',
    teal: 'bg-p-aqua-ink',
    orange: 'bg-p-peach-ink',
};
</script>

<template>
    <span
        data-slot="status-badge"
        :class="
            cn(
                'inline-flex h-6 shrink-0 items-center gap-1.5 rounded-md border border-border bg-card px-2 text-xs font-medium whitespace-nowrap text-foreground/85',
                $props.class,
            )
        "
    >
        <span
            aria-hidden="true"
            class="size-1.5 shrink-0 rounded-full"
            :class="dots[color ?? 'gray'] ?? dots.gray"
        />
        {{ label }}
    </span>
</template>
