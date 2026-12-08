<script setup lang="ts">
import type { LucideIcon } from '@lucide/vue';
import { toneClasses } from '@/lib/tones';
import type { Tone } from '@/lib/tones';
import { cn } from '@/lib/utils';

/** Cuadro pastel con un ícono: la firma visual de cada módulo. */
const props = withDefaults(
    defineProps<{
        icon: LucideIcon;
        tone?: Tone;
        size?: 'sm' | 'md' | 'lg' | 'xl';
        class?: string;
    }>(),
    { tone: 'sky', size: 'md' },
);

const sizes = {
    sm: 'size-8 rounded-[10px] [&_svg]:size-4',
    md: 'size-10 rounded-xl [&_svg]:size-5',
    lg: 'size-12 rounded-2xl [&_svg]:size-6',
    xl: 'size-16 rounded-[22px] [&_svg]:size-8',
};
</script>

<template>
    <span
        aria-hidden="true"
        :class="
            cn(
                'icon-tile grid shrink-0 place-items-center',
                toneClasses[props.tone],
                sizes[props.size],
                props.class,
            )
        "
    >
        <component :is="props.icon" stroke-width="2" />
    </span>
</template>
