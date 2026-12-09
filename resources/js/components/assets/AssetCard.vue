<script setup lang="ts">
import { MapPin, UserRound } from '@lucide/vue';
import AssetContextMenu from '@/components/assets/AssetContextMenu.vue';
import { assetPlace, assetSubtitle } from '@/components/assets/assetList';
import type { AssetAction } from '@/components/assets/assetList';
import AssetThumb from '@/components/assets/AssetThumb.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { Checkbox } from '@/components/ui/checkbox';
import type { AssetListItem } from '@/types/assets';

/**
 * Tarjeta visual del activo: foto grande arriba, y debajo nombre, clave,
 * responsable y ubicación. Un clic abre el panel de detalle; con `selectable` el
 * clic marca en vez de abrir.
 */
const props = withDefaults(
    defineProps<{
        asset: AssetListItem;
        actions?: AssetAction[];
        selectable?: boolean;
        selected?: boolean;
        active?: boolean;
    }>(),
    { actions: () => [], selectable: false, selected: false, active: false },
);

const emit = defineEmits<{
    open: [asset: AssetListItem];
    visit: [asset: AssetListItem];
    'toggle-select': [id: number];
}>();

function onClick(event: MouseEvent) {
    if (props.selectable || event.metaKey || event.ctrlKey) {
        emit('toggle-select', props.asset.id);

        return;
    }

    emit('open', props.asset);
}
</script>

<template>
    <AssetContextMenu :asset="asset" :actions="actions">
        <div
            role="button"
            tabindex="0"
            :data-asset-row="asset.id"
            :aria-pressed="selectable ? selected : active"
            class="lift group relative flex h-full cursor-default scroll-my-20 flex-col overflow-hidden rounded-xl border bg-card text-left shadow-[var(--shadow-soft)] outline-none focus-visible:ring-2 focus-visible:ring-ring"
            :class="
                active || selected
                    ? 'border-primary bg-primary-soft'
                    : 'border-border'
            "
            @click="onClick"
            @dblclick="emit('visit', asset)"
        >
            <AssetThumb
                :photo-url="asset.photo_url"
                :type-name="asset.assetType?.name"
                class="aspect-[4/3] size-auto w-full rounded-none [&_img]:transition-transform [&_img]:duration-300 group-hover:[&_img]:scale-[1.03]"
                icon-class="size-10 opacity-60"
            />
            <StatusBadge
                v-if="asset.status"
                :label="asset.status.label"
                :color="asset.status.color"
                class="absolute top-2 right-2 shadow-[var(--shadow-soft)]"
            />
            <span
                class="absolute top-2 left-2 grid place-items-center"
                @click.stop
            >
                <Checkbox
                    :model-value="selected"
                    :aria-label="`Seleccionar ${asset.name}`"
                    class="shadow-[var(--shadow-soft)] transition-opacity duration-(--dur-micro)"
                    :class="
                        !selected &&
                        !selectable &&
                        'opacity-0 group-focus-within:opacity-100 group-hover:opacity-100'
                    "
                    @update:model-value="emit('toggle-select', asset.id)"
                />
            </span>
            <div class="flex min-w-0 flex-col gap-1 border-t border-border p-3">
                <p
                    class="truncate text-[15px] leading-5 font-semibold text-foreground"
                >
                    {{ asset.name }}
                </p>
                <p class="truncate text-xs text-muted-foreground">
                    <span class="font-medium tabular-nums">{{
                        asset.internal_code
                    }}</span>
                    <template v-if="assetSubtitle(asset)">
                        · {{ assetSubtitle(asset) }}</template
                    >
                </p>
                <p
                    class="mt-1 flex items-center gap-1.5 truncate text-xs text-muted-foreground"
                >
                    <UserRound class="size-3.5 shrink-0 text-ink-3" />
                    <span
                        class="truncate"
                        :class="
                            asset.currentResponsible && 'text-foreground/85'
                        "
                        >{{
                            asset.currentResponsible?.full_name ?? 'Sin asignar'
                        }}</span
                    >
                </p>
                <p
                    v-if="assetPlace(asset)"
                    class="flex items-center gap-1.5 truncate text-xs text-muted-foreground"
                >
                    <MapPin class="size-3.5 shrink-0 text-ink-3" />
                    <span class="truncate">{{ assetPlace(asset) }}</span>
                </p>
            </div>
        </div>
    </AssetContextMenu>
</template>
