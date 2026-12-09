<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import type { LucideIcon } from '@lucide/vue';
import { computed } from 'vue';

export type AssetAction = {
    key: string;
    label: string;
    icon: LucideIcon;
    /** Las acciones se separan con una línea al cambiar de grupo. */
    group: number;
    destructive?: boolean;
    disabled?: boolean;
    /** Navegación dentro de la app. */
    href?: string;
    /** Descarga o documento que se abre fuera de la app. */
    external?: string;
    newTab?: boolean;
    run?: () => void;
};

/**
 * Acciones del activo como lista. Se usa en la columna lateral (escritorio)
 * y en la hoja inferior "Más" (celular, filas más altas).
 */
const props = withDefaults(
    defineProps<{
        actions: AssetAction[];
        size?: 'sm' | 'lg';
    }>(),
    { size: 'sm' },
);

const emit = defineEmits<{
    select: [action: AssetAction];
}>();

const groups = computed(() => {
    const map = new Map<number, AssetAction[]>();

    for (const action of props.actions) {
        map.set(action.group, [...(map.get(action.group) ?? []), action]);
    }

    return [...map.entries()].sort((a, b) => a[0] - b[0]).map(([, v]) => v);
});

const rowClass = computed(() => [
    'flex w-full items-center rounded-md text-left text-sm font-medium outline-none transition-colors duration-[var(--dur-micro)] hover:bg-accent focus-visible:ring-2 focus-visible:ring-ring active:bg-accent disabled:pointer-events-none disabled:opacity-50',
    props.size === 'lg' ? 'min-h-12 gap-3.5 px-3' : 'min-h-10 gap-2.5 px-2.5',
]);

function tone(action: AssetAction) {
    return action.destructive ? 'text-destructive' : 'text-foreground';
}
</script>

<template>
    <div class="flex flex-col">
        <ul
            v-for="(group, i) in groups"
            :key="i"
            class="flex flex-col py-1"
            :class="i > 0 && 'border-t border-border'"
        >
            <li v-for="action in group" :key="action.key">
                <Link
                    v-if="action.href"
                    :href="action.href"
                    :class="[rowClass, tone(action)]"
                    @click="emit('select', action)"
                >
                    <component
                        :is="action.icon"
                        class="size-[18px] shrink-0 text-ink-3"
                        stroke-width="1.75"
                    />
                    {{ action.label }}
                </Link>
                <a
                    v-else-if="action.external"
                    :href="action.external"
                    :target="action.newTab ? '_blank' : undefined"
                    :rel="action.newTab ? 'noopener' : undefined"
                    :class="[rowClass, tone(action)]"
                    @click="emit('select', action)"
                >
                    <component
                        :is="action.icon"
                        class="size-[18px] shrink-0 text-ink-3"
                        stroke-width="1.75"
                    />
                    {{ action.label }}
                </a>
                <button
                    v-else
                    type="button"
                    :disabled="action.disabled"
                    :class="[rowClass, tone(action)]"
                    @click="emit('select', action)"
                >
                    <component
                        :is="action.icon"
                        class="size-[18px] shrink-0"
                        :class="
                            action.destructive
                                ? 'text-destructive'
                                : 'text-ink-3'
                        "
                        stroke-width="1.75"
                    />
                    {{ action.label }}
                </button>
            </li>
        </ul>
    </div>
</template>
