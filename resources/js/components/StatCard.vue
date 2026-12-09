<script setup lang="ts">
import type { LucideIcon } from '@lucide/vue';
import { computed } from 'vue';
import IconTile from '@/components/IconTile.vue';
import { legacyTone, toneBg, toneInk } from '@/lib/tones';
import type { Tone } from '@/lib/tones';

const props = withDefaults(
    defineProps<{
        title: string;
        value: string | number;
        icon?: LucideIcon;
        hint?: string;
        /** Un tono pastel o los nombres anteriores (default, positive…). */
        tone?: Tone | 'default' | 'positive' | 'warning' | 'destructive';
        /** Se levanta al pasar el cursor (sólo si lleva a algún lado). */
        interactive?: boolean;
    }>(),
    {
        tone: 'default',
    },
);

const pastel = computed<Tone>(
    () => legacyTone[props.tone] ?? (props.tone as Tone),
);
</script>

<template>
    <div
        :class="{ lift: interactive }"
        class="group relative overflow-hidden rounded-2xl border border-border bg-card p-4 shadow-[var(--shadow-soft)] sm:p-5"
    >
        <!-- Mancha de color en la esquina: el tono del dato, sin texto extra. -->
        <span
            aria-hidden="true"
            class="pointer-events-none absolute -top-10 -right-10 size-28 rounded-full opacity-70 blur-2xl transition-opacity duration-300 group-hover:opacity-100"
            :class="toneBg[pastel]"
        />
        <div class="relative flex items-start justify-between gap-3">
            <div class="min-w-0 space-y-1">
                <p class="truncate text-sm text-muted-foreground">
                    {{ title }}
                </p>
                <p
                    class="text-[1.85rem] leading-none font-semibold tracking-tight tabular-nums"
                    :class="toneInk[pastel]"
                >
                    {{ value }}
                </p>
                <p v-if="hint" class="truncate text-xs text-ink-3">
                    {{ hint }}
                </p>
            </div>
            <IconTile v-if="icon" :icon="icon" :tone="pastel" />
        </div>
    </div>
</template>
