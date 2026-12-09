<script setup lang="ts">
import type { LucideIcon } from '@lucide/vue';
import { computed } from 'vue';
import { legacyTone, toneInk } from '@/lib/tones';
import type { Tone } from '@/lib/tones';

/**
 * Cifra compacta: etiqueta, número y una pista. El color sólo aparece cuando
 * el dato es un estado (atención, problema), nunca como decoración.
 */
const props = withDefaults(
    defineProps<{
        title: string;
        value: string | number;
        icon?: LucideIcon;
        hint?: string;
        tone?: Tone | 'default' | 'positive' | 'warning' | 'destructive';
        /** Responde al cursor (sólo si lleva a algún lado). */
        interactive?: boolean;
    }>(),
    { tone: 'default' },
);

const resolved = computed<Tone>(
    () => legacyTone[props.tone] ?? (props.tone as Tone),
);
const dot: Partial<Record<Tone, string>> = {
    sky: 'bg-primary',
    mint: 'bg-success',
    lemon: 'bg-warning',
    rose: 'bg-destructive',
};
</script>

<template>
    <div
        :class="{ lift: interactive }"
        class="relative h-full rounded-xl border border-border bg-card px-4 py-3.5"
    >
        <div class="flex items-center gap-2 text-[13px] text-muted-foreground">
            <component
                :is="icon"
                v-if="icon"
                class="size-4 shrink-0 text-ink-3"
                stroke-width="1.75"
            />
            <span class="truncate">{{ title }}</span>
            <span
                v-if="dot[resolved]"
                class="ml-auto size-1.5 shrink-0 rounded-full"
                :class="dot[resolved]"
            />
        </div>
        <p
            class="mt-2 text-2xl leading-none font-semibold tracking-tight tabular-nums"
            :class="
                resolved === 'slate' || resolved === 'sky'
                    ? 'text-foreground'
                    : toneInk[resolved]
            "
        >
            {{ value }}
        </p>
        <p v-if="hint" class="mt-1.5 truncate text-xs text-ink-3">
            {{ hint }}
        </p>
    </div>
</template>
