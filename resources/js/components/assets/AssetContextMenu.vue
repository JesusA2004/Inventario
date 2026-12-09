<script setup lang="ts">
import {
    ContextMenuContent,
    ContextMenuItem,
    ContextMenuPortal,
    ContextMenuRoot,
    ContextMenuSeparator,
    ContextMenuTrigger,
} from 'reka-ui';
import { menuItemClass } from '@/components/assets/assetList';
import type { AssetAction } from '@/components/assets/assetList';
import type { AssetListItem } from '@/types/assets';

/**
 * Menú contextual (clic derecho) de un activo. Envuelve a la fila o tarjeta
 * y ofrece las mismas acciones que el menú "⋯".
 */
defineProps<{
    asset: AssetListItem;
    actions: AssetAction[];
}>();
</script>

<template>
    <ContextMenuRoot>
        <ContextMenuTrigger as-child>
            <slot />
        </ContextMenuTrigger>
        <ContextMenuPortal>
            <ContextMenuContent
                class="z-50 min-w-48 overflow-hidden rounded-md border border-border bg-popover p-1 text-popover-foreground shadow-[var(--shadow-overlay)]"
            >
                <template v-for="action in actions" :key="action.key">
                    <ContextMenuSeparator
                        v-if="action.separatorBefore"
                        class="-mx-1 my-1 h-px bg-border"
                    />
                    <ContextMenuItem
                        :class="menuItemClass"
                        @select="action.run(asset)"
                    >
                        <component :is="action.icon" stroke-width="1.75" />
                        {{ action.label }}
                    </ContextMenuItem>
                </template>
            </ContextMenuContent>
        </ContextMenuPortal>
    </ContextMenuRoot>
</template>
