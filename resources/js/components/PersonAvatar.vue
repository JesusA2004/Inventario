<script setup lang="ts">
import { computed } from 'vue';
import { toneClasses, tones } from '@/lib/tones';
import type { Tone } from '@/lib/tones';
import { cn } from '@/lib/utils';

/**
 * Círculo con las iniciales de una persona sobre un pastel fijo para ese
 * nombre: la misma persona siempre tiene el mismo color.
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

const pastel = computed<Tone>(() => {
    if (props.tone) {
        return props.tone;
    }

    const palette = tones.filter((tone) => tone !== 'slate');
    let hash = 0;

    for (const char of props.name) {
        hash = (hash * 31 + char.charCodeAt(0)) >>> 0;
    }

    return palette[hash % palette.length];
});

const sizes = {
    sm: 'size-8 text-xs',
    md: 'size-11 text-sm',
    lg: 'size-14 text-base',
};
</script>

<template>
    <span
        aria-hidden="true"
        :class="
            cn(
                'icon-tile grid shrink-0 place-items-center rounded-full font-semibold',
                muted ? toneClasses.slate : toneClasses[pastel],
                sizes[props.size],
                props.class,
            )
        "
    >
        {{ initials }}
    </span>
</template>
