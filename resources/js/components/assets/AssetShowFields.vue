<script setup lang="ts">
import { computed } from 'vue';

export type AssetField = {
    label: string;
    value: string | number | null | undefined;
    /** Claves, series y folios: tipografía monoespaciada. */
    mono?: boolean;
    /** Texto largo: ocupa todo el ancho, con la etiqueta arriba. */
    block?: boolean;
    /** Enlace externo (se abre en otra pestaña). */
    href?: string | null;
};

/**
 * Lista de definición etiqueta / valor. Una columna en el celular y dos en
 * escritorio; las filas se separan con una línea, sin cuadros de color.
 */
const props = withDefaults(
    defineProps<{
        items: AssetField[];
        columns?: 1 | 2;
        /** Oculta las filas sin dato en lugar de mostrar una raya. */
        hideEmpty?: boolean;
    }>(),
    { columns: 2, hideEmpty: false },
);

function isEmpty(value: AssetField['value']): boolean {
    return value === null || value === undefined || value === '';
}

const rows = computed(() =>
    props.hideEmpty
        ? props.items.filter((item) => !isEmpty(item.value))
        : props.items,
);
</script>

<template>
    <div class="overflow-hidden">
        <dl class="grid gap-x-8" :class="columns === 2 ? 'sm:grid-cols-2' : ''">
            <div
                v-for="item in rows"
                :key="item.label"
                class="-mt-px min-w-0 border-t border-border py-2.5"
                :class="
                    item.block
                        ? 'sm:col-span-full'
                        : 'flex min-h-11 items-baseline justify-between gap-4'
                "
            >
                <dt class="shrink-0 text-[13px] text-muted-foreground">
                    {{ item.label }}
                </dt>
                <dd
                    class="min-w-0 text-sm text-foreground"
                    :class="[
                        item.block
                            ? 'mt-1 whitespace-pre-line'
                            : 'text-right font-medium [overflow-wrap:anywhere]',
                        item.mono && 'font-mono text-[13px] tracking-tight',
                        isEmpty(item.value) && 'font-normal text-ink-3',
                    ]"
                >
                    <a
                        v-if="item.href && !isEmpty(item.value)"
                        :href="item.href"
                        target="_blank"
                        rel="noopener"
                        class="text-primary underline-offset-4 hover:underline"
                        >{{ item.value }}</a
                    >
                    <template v-else>{{
                        isEmpty(item.value) ? '—' : item.value
                    }}</template>
                </dd>
            </div>
        </dl>
    </div>
</template>
