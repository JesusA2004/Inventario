<script setup lang="ts">
import { MoreHorizontal } from '@lucide/vue';
import AssetContextMenu from '@/components/assets/AssetContextMenu.vue';
import {
    assetPlace,
    assetSubtitle,
    personInitials,
} from '@/components/assets/assetList';
import type { AssetAction } from '@/components/assets/assetList';
import AssetThumb from '@/components/assets/AssetThumb.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { Checkbox } from '@/components/ui/checkbox';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import type { AssetListItem } from '@/types/assets';

/**
 * Fila densa del listado de escritorio. Las columnas se alinean con la
 * cabecera mediante la clase global `asset-cols` (definida abajo) y se
 * muestran u ocultan según el ancho del contenedor, no de la ventana, para
 * que el listado se adapte cuando el panel de detalle está abierto.
 */
const props = withDefaults(
    defineProps<{
        asset: AssetListItem;
        actions: AssetAction[];
        active?: boolean;
        selected?: boolean;
        /** Hay selección en curso: las casillas quedan siempre visibles. */
        selecting?: boolean;
    }>(),
    { active: false, selected: false, selecting: false },
);

const emit = defineEmits<{
    open: [asset: AssetListItem];
    visit: [asset: AssetListItem];
    'toggle-select': [id: number];
}>();

function onClick(event: MouseEvent) {
    if (event.metaKey || event.ctrlKey) {
        emit('toggle-select', props.asset.id);

        return;
    }

    emit('open', props.asset);
}
</script>

<template>
    <AssetContextMenu :asset="asset" :actions="actions">
        <div
            role="row"
            tabindex="0"
            :data-asset-row="asset.id"
            :aria-selected="active"
            class="asset-cols group relative h-[52px] cursor-default scroll-my-20 px-3 text-sm transition-colors duration-(--dur-micro) outline-none"
            :class="
                active || selected
                    ? 'bg-primary-soft'
                    : 'hover:bg-accent focus-visible:bg-accent data-[state=open]:bg-accent'
            "
            @click="onClick"
            @dblclick="emit('visit', asset)"
        >
            <span
                v-if="active"
                aria-hidden="true"
                class="absolute inset-y-0 left-0 w-0.5 bg-primary"
            />

            <span role="cell" class="flex items-center" @click.stop>
                <Checkbox
                    :model-value="selected"
                    :aria-label="`Seleccionar ${asset.name}`"
                    class="transition-opacity duration-(--dur-micro)"
                    :class="
                        !selected &&
                        !selecting &&
                        'opacity-0 group-focus-within:opacity-100 group-hover:opacity-100'
                    "
                    @update:model-value="emit('toggle-select', asset.id)"
                />
            </span>

            <span role="cell" class="flex min-w-0 items-center gap-2.5">
                <AssetThumb
                    :photo-url="asset.photo_url"
                    :type-name="asset.assetType?.name"
                    class="size-9"
                    icon-class="size-4"
                />
                <span class="flex min-w-0 flex-col">
                    <span
                        class="truncate leading-5 font-medium text-foreground"
                        >{{ asset.name }}</span
                    >
                    <span
                        class="truncate text-[13px] leading-[18px] text-muted-foreground"
                        >{{ assetSubtitle(asset) }}</span
                    >
                </span>
            </span>

            <span
                role="cell"
                class="c-code truncate text-[13px] text-muted-foreground tabular-nums"
                >{{ asset.internal_code }}</span
            >

            <span role="cell" class="c-status min-w-0">
                <StatusBadge
                    v-if="asset.status"
                    :label="asset.status.label"
                    :color="asset.status.color"
                    class="max-w-full"
                />
            </span>

            <span role="cell" class="c-owner min-w-0 items-center gap-2">
                <template v-if="asset.currentResponsible">
                    <span
                        aria-hidden="true"
                        class="grid size-6 shrink-0 place-items-center rounded-full bg-muted text-[10px] font-semibold text-muted-foreground"
                        >{{
                            personInitials(asset.currentResponsible.full_name)
                        }}</span
                    >
                    <span class="truncate text-[13px]">{{
                        asset.currentResponsible.full_name
                    }}</span>
                </template>
                <span v-else class="text-[13px] text-ink-3">Sin asignar</span>
            </span>

            <span
                role="cell"
                class="c-place truncate text-[13px] text-muted-foreground"
                >{{ assetPlace(asset) || '—' }}</span
            >

            <span
                role="cell"
                class="c-serial truncate text-[13px] text-muted-foreground tabular-nums"
                >{{ asset.serial_number ?? '—' }}</span
            >

            <span
                role="cell"
                class="flex justify-end"
                @click.stop
                @dblclick.stop
            >
                <DropdownMenu>
                    <DropdownMenuTrigger as-child>
                        <button
                            type="button"
                            class="grid size-7 place-items-center rounded-md text-muted-foreground opacity-0 transition-opacity duration-(--dur-micro) group-focus-within:opacity-100 group-hover:opacity-100 hover:bg-muted hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none data-[state=open]:bg-muted data-[state=open]:opacity-100"
                            :aria-label="`Acciones de ${asset.name}`"
                        >
                            <MoreHorizontal
                                class="size-4"
                                stroke-width="1.75"
                            />
                        </button>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent
                        align="end"
                        class="min-w-48 shadow-[var(--shadow-overlay)]"
                    >
                        <template v-for="action in actions" :key="action.key">
                            <DropdownMenuSeparator
                                v-if="action.separatorBefore"
                            />
                            <DropdownMenuItem @select="action.run(asset)">
                                <component
                                    :is="action.icon"
                                    stroke-width="1.75"
                                />
                                {{ action.label }}
                            </DropdownMenuItem>
                        </template>
                    </DropdownMenuContent>
                </DropdownMenu>
            </span>
        </div>
    </AssetContextMenu>
</template>

<!-- Global a propósito: la cabecera del listado (Index.vue) usa la misma
     rejilla. El contenedor debe llevar `asset-list` (container query). -->
<style>
.asset-list {
    container-type: inline-size;
}
.asset-cols {
    display: grid;
    align-items: center;
    column-gap: 0.75rem;
    grid-template-columns: 1.25rem minmax(0, 1fr) 8.25rem 1.75rem;
}
.asset-cols > .c-code,
.asset-cols > .c-owner,
.asset-cols > .c-place,
.asset-cols > .c-serial {
    display: none;
}
@container (min-width: 520px) {
    .asset-cols {
        grid-template-columns: 1.25rem minmax(0, 1fr) 7rem 8.25rem 1.75rem;
    }
    .asset-cols > .c-code {
        display: block;
    }
}
@container (min-width: 680px) {
    .asset-cols {
        grid-template-columns:
            1.25rem minmax(0, 1.5fr) 7rem 8.25rem minmax(0, 1fr)
            1.75rem;
    }
    .asset-cols > .c-owner {
        display: flex;
    }
}
@container (min-width: 900px) {
    .asset-cols {
        grid-template-columns:
            1.25rem minmax(0, 1.6fr) 7rem 8.25rem minmax(0, 1fr)
            minmax(0, 1fr) 1.75rem;
    }
    .asset-cols > .c-place {
        display: block;
    }
}
@container (min-width: 1120px) {
    .asset-cols {
        grid-template-columns:
            1.25rem minmax(0, 1.6fr) 7rem 8.25rem minmax(0, 1fr)
            minmax(0, 1fr) 9rem 1.75rem;
    }
    .asset-cols > .c-serial {
        display: block;
    }
}
</style>
