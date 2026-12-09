<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Camera } from '@lucide/vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { Checkbox } from '@/components/ui/checkbox';
import type { AssetListItem } from '@/types/assets';

/**
 * Tarjeta de activo para el celular: foto a la izquierda, nombre, clave y
 * estado. En modo selección (etiquetas QR) el toque marca en vez de abrir.
 */
withDefaults(
    defineProps<{
        asset: AssetListItem;
        selectable?: boolean;
        selected?: boolean;
    }>(),
    {
        selectable: false,
        selected: false,
    },
);

defineEmits<{
    'toggle-select': [id: number];
}>();
</script>

<template>
    <component
        :is="selectable ? 'button' : Link"
        v-bind="
            selectable
                ? { type: 'button', 'aria-pressed': selected }
                : { href: `/activos/${asset.public_id}` }
        "
        class="lift group flex h-full w-full items-center gap-3 rounded-2xl border bg-card p-2.5 pr-3 text-left shadow-[var(--shadow-soft)] focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none active:bg-muted/60"
        :class="
            selectable && selected
                ? 'border-primary bg-primary/[0.04]'
                : 'border-border'
        "
        @click="selectable && $emit('toggle-select', asset.id)"
    >
        <div
            class="relative size-16 shrink-0 overflow-hidden rounded-xl bg-p-sky"
        >
            <img
                v-if="asset.photo_url"
                :src="asset.photo_url"
                :alt="asset.name"
                loading="lazy"
                class="size-full object-cover transition-transform duration-300 group-hover:scale-105"
            />
            <div
                v-else
                class="flex size-full items-center justify-center bg-p-sky text-p-sky-ink"
            >
                <Camera class="size-5" />
            </div>
        </div>

        <div class="min-w-0 flex-1 space-y-1">
            <p class="truncate font-medium text-foreground">
                {{ asset.name }}
            </p>
            <p class="truncate font-mono text-[13px] text-muted-foreground">
                {{ asset.internal_code }}
            </p>
            <StatusBadge
                v-if="asset.status"
                :label="asset.status.label"
                :color="asset.status.color"
                class="rounded-full"
            />
        </div>

        <Checkbox
            v-if="selectable"
            :model-value="selected"
            tabindex="-1"
            aria-hidden="true"
            class="pointer-events-none size-5 shrink-0"
        />
    </component>
</template>
