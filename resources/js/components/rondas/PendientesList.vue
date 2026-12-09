<script setup lang="ts">
import { ChevronRight, CircleSlash, Package, TriangleAlert } from '@lucide/vue';
import { computed } from 'vue';
import { Button } from '@/components/ui/button';
import type { RondaActivo } from '@/types/rondas';

/** Activos esperados sin leer, agrupados por área para recorrerlos en orden. */
const props = defineProps<{
    activos: RondaActivo[];
    disabled?: boolean;
}>();

defineEmits<{
    marcar: [activo: RondaActivo, estado: 'no_localizado' | 'con_incidencia'];
}>();

const grupos = computed(() => {
    const map = new Map<string, RondaActivo[]>();

    for (const activo of props.activos) {
        const area = activo.asset?.area ?? 'Sin área';
        const list = map.get(area) ?? [];
        list.push(activo);
        map.set(area, list);
    }

    return [...map.entries()]
        .map(([area, items]) => ({ area, items }))
        .sort((a, b) => a.area.localeCompare(b.area, 'es'));
});
</script>

<template>
    <div class="divide-y divide-border">
        <details
            v-for="g in grupos"
            :key="g.area"
            class="group"
            :open="grupos.length <= 3"
        >
            <summary
                class="flex min-h-11 cursor-pointer list-none items-center gap-2 px-3 text-[13px] font-medium text-muted-foreground select-none hover:bg-accent [&::-webkit-details-marker]:hidden"
            >
                <ChevronRight
                    class="size-4 shrink-0 text-ink-3 group-open:rotate-90"
                    stroke-width="1.75"
                    aria-hidden="true"
                />
                <span class="flex-1 truncate">{{ g.area }}</span>
                <span class="text-xs text-ink-3 tabular-nums">{{
                    g.items.length
                }}</span>
            </summary>
            <ul class="divide-y divide-border border-t border-border">
                <li
                    v-for="a in g.items"
                    :key="a.id"
                    class="flex min-h-14 items-center gap-3 py-1.5 pr-1.5 pl-3"
                >
                    <span
                        class="grid size-9 shrink-0 place-items-center rounded-md bg-muted text-ink-3"
                        aria-hidden="true"
                    >
                        <Package class="size-4" stroke-width="1.75" />
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm">{{ a.asset?.name }}</p>
                        <p
                            class="truncate text-xs text-muted-foreground tabular-nums"
                        >
                            {{ a.asset?.internal_code
                            }}<template v-if="a.asset?.tipo">
                                · {{ a.asset.tipo }}</template
                            >
                        </p>
                        <p
                            v-if="a.comentario"
                            class="truncate text-xs text-ink-3"
                        >
                            {{ a.comentario }}
                        </p>
                    </div>
                    <Button
                        v-if="a.estado.value !== 'no_localizado'"
                        variant="ghost"
                        size="sm"
                        class="h-11 px-2 text-xs text-muted-foreground"
                        :disabled="disabled"
                        :aria-label="`Marcar ${a.asset?.internal_code} como no localizado`"
                        @click="$emit('marcar', a, 'no_localizado')"
                    >
                        <CircleSlash stroke-width="1.75" />
                        No está
                    </Button>
                    <Button
                        variant="ghost"
                        size="sm"
                        class="h-11 px-2 text-xs text-muted-foreground"
                        :disabled="disabled"
                        :aria-label="`Reportar incidencia en ${a.asset?.internal_code}`"
                        @click="$emit('marcar', a, 'con_incidencia')"
                    >
                        <TriangleAlert stroke-width="1.75" />
                        Incidencia
                    </Button>
                </li>
            </ul>
        </details>
    </div>
</template>
