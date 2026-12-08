<script setup lang="ts">
import type { LucideIcon } from '@lucide/vue';
import { computed } from 'vue';
import { usePageMeta } from '@/composables/usePageMeta';
import { toneBg, toneClasses } from '@/lib/tones';
import type { Tone } from '@/lib/tones';

/**
 * Estado vacío ilustrado: el ícono del módulo flotando sobre dos tarjetas
 * pastel. Sin ícono propio, usa el del módulo de la página.
 */
const props = defineProps<{
    title: string;
    description?: string;
    icon?: LucideIcon;
    tone?: Tone;
}>();

const meta = usePageMeta();
const icon = computed(() => props.icon ?? meta.value.icon);
const tone = computed(() => props.tone ?? meta.value.tone);
</script>

<template>
    <div
        class="flex flex-col items-center justify-center gap-4 rounded-2xl border border-dashed border-border bg-card/60 px-6 py-14 text-center"
    >
        <div class="relative h-24 w-28" aria-hidden="true">
            <span
                class="absolute top-4 left-1 size-16 -rotate-12 rounded-2xl opacity-60"
                :class="toneBg[tone]"
            />
            <span
                class="absolute top-2 right-1 size-16 rotate-12 rounded-2xl bg-p-slate opacity-70"
            />
            <span
                class="float-y absolute inset-x-0 top-1 mx-auto grid size-[72px] place-items-center rounded-[22px] border border-white/60 shadow-[var(--shadow-lift)] dark:border-white/5"
                :class="toneClasses[tone]"
            >
                <component :is="icon" class="size-8" />
            </span>
            <span
                class="absolute -top-1 right-3 size-2 rounded-full bg-p-lemon-ink/60"
            />
            <span
                class="absolute bottom-3 left-0 size-1.5 rounded-full bg-p-lilac-ink/50"
            />
        </div>
        <div class="space-y-1">
            <p class="font-semibold text-foreground">{{ title }}</p>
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
