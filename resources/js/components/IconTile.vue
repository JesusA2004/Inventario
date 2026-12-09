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
    { tone: 'slate', size: 'md' },
);

const sizes = {
    sm: 'size-8 rounded-md [&_svg]:size-4',
    md: 'size-9 rounded-lg [&_svg]:size-[18px]',
    lg: 'size-10 rounded-lg [&_svg]:size-5',
    xl: 'size-14 rounded-xl [&_svg]:size-7',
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
        <component :is="props.icon" stroke-width="1.75" />
    </span>
</template>
