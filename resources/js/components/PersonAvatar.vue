<script setup lang="ts">
import { computed } from 'vue';
import type { Tone } from '@/lib/tones';
import { cn } from '@/lib/utils';

/**
 * Círculo neutro con las iniciales de una persona. No lleva color por
 * persona: el color se reserva para acciones y estados. `tone` y `muted` se
 * conservan sólo por compatibilidad con quien ya los pasa.
 */
const props = withDefaults(
    defineProps<{
        name: string;
        size?: 'sm' | 'md' | 'lg';
        muted?: boolean;
        tone?: Tone;
        class?: string;
    }>(),
    { size: 'md', muted: false },
);

const initials = computed(() =>
    props.name
        .split(/\s+/)
        .filter(Boolean)
        .slice(0, 2)
        .map((part) => part[0])
        .join('')
        .toUpperCase(),
);

const sizes = {
    sm: 'size-8 text-xs',
    md: 'size-10 text-[13px]',
    lg: 'size-12 text-sm',
};
</script>

<template>
    <span
        aria-hidden="true"
        :class="
            cn(
                'grid shrink-0 place-items-center rounded-full bg-muted font-medium tracking-tight text-muted-foreground select-none',
                muted && 'text-ink-3',
                sizes[props.size],
                props.class,
            )
        "
    >
        {{ initials }}
    </span>
</template>
