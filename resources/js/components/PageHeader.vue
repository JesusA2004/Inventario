<script setup lang="ts">
import type { LucideIcon } from '@lucide/vue';
import HelpTip from '@/components/HelpTip.vue';
import type { Tone } from '@/lib/tones';

/**
 * Encabezado de página: ícono neutro del módulo, título y una sola línea de
 * apoyo (sólo en pantallas grandes). El ícono y el color salen del menú, así
 * que cada pantalla se reconoce sin leer.
 */
defineProps<{
    title: string;
    description?: string;
    helpText?: string;
    icon?: LucideIcon;
    tone?: Tone;
    /** Número junto al título (p. ej. total de registros). */
    count?: number | string;
}>();

</script>

<template>
    <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-3">
        <div class="flex min-w-0 items-center gap-3">
            <div class="min-w-0">
                <div class="flex items-center gap-2">
                    <h1
                        class="truncate text-xl leading-tight font-semibold tracking-tight text-foreground sm:text-[1.375rem]"
                    >
                        {{ title }}
                    </h1>
                    <span
                        v-if="count !== undefined && count !== null"
                        class="rounded-md bg-muted px-1.5 py-0.5 text-xs font-medium text-muted-foreground tabular-nums"
                        >{{ count }}</span
                    >
                    <HelpTip v-if="helpText" :text="helpText" />
                </div>
                <p
                    v-if="description"
                    class="mt-0.5 hidden truncate text-sm text-muted-foreground sm:block"
                >
                    {{ description }}
                </p>
            </div>
        </div>
        <div
            v-if="$slots.actions"
            class="ml-auto flex flex-wrap items-center gap-2"
        >
            <slot name="actions" />
        </div>
    </div>
</template>
