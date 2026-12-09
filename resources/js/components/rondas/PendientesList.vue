<script setup lang="ts">
import { ChevronRight, CircleSlash, TriangleAlert } from '@lucide/vue';
import { computed } from 'vue';
import { Button } from '@/components/ui/button';
import type { RondaActivo } from '@/types/rondas';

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
                class="flex min-h-12 cursor-pointer list-none items-center gap-2 px-3 text-sm font-medium transition-colors select-none hover:bg-p-lemon/40 [&::-webkit-details-marker]:hidden"
            >
                <ChevronRight
                    class="size-4 shrink-0 text-muted-foreground transition-transform group-open:rotate-90 motion-reduce:transition-none"
                    aria-hidden="true"
                />
                <span class="flex-1 truncate">{{ g.area }}</span>
                <span
                    class="rounded-full bg-p-lemon px-2 py-0.5 text-xs font-semibold text-p-lemon-ink tabular-nums"
                    >{{ g.items.length }}</span
                >
            </summary>
            <ul class="divide-y divide-border/60 border-t border-border/60">
                <li
                    v-for="a in g.items"
                    :key="a.id"
                    class="flex items-center gap-2 py-2 pr-2 pl-9"
                >
                    <div class="min-w-0 flex-1">
                        <p class="truncate font-mono text-xs">
                            {{ a.asset?.internal_code }}
                        </p>
                        <p class="truncate text-sm">
                            {{ a.asset?.name }}
                            <span
                                v-if="a.asset?.tipo"
                                class="text-muted-foreground"
                            >
                                · {{ a.asset.tipo }}</span
                            >
                        </p>
                        <p
                            v-if="a.estado.value === 'no_localizado'"
                            class="text-xs text-p-rose-ink"
                        >
                            Marcado como no localizado
                        </p>
                    </div>
                    <Button
                        v-if="a.estado.value !== 'no_localizado'"
                        variant="ghost"
                        size="sm"
                        class="h-11 px-2 text-xs"
                        :disabled="disabled"
                        :aria-label="`Marcar ${a.asset?.internal_code} como no localizado`"
                        @click="$emit('marcar', a, 'no_localizado')"
                    >
                        <CircleSlash />
                        No está
                    </Button>
                    <Button
                        variant="ghost"
                        size="sm"
                        class="h-11 px-2 text-xs"
                        :disabled="disabled"
                        :aria-label="`Reportar incidencia en ${a.asset?.internal_code}`"
                        @click="$emit('marcar', a, 'con_incidencia')"
                    >
                        <TriangleAlert />
                        Incidencia
                    </Button>
                </li>
            </ul>
        </details>
    </div>
</template>
