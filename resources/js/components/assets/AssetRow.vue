<script setup lang="ts">
import { Check } from '@lucide/vue';
import { onLongPress } from '@vueuse/core';
import { computed, ref } from 'vue';
import { assetPlace, assetSubtitle } from '@/components/assets/assetList';
import AssetThumb from '@/components/assets/AssetThumb.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import type { AssetListItem } from '@/types/assets';

/**
 * Fila de activo para el celular: miniatura subordinada al texto, nombre y
 * código, marca · modelo · serie, y estado con responsable y ubicación.
 * Un toque abre la ficha; la pulsación larga inicia la selección múltiple.
 */
const props = withDefaults(
    defineProps<{
        asset: AssetListItem;
        selecting?: boolean;
        selected?: boolean;
    }>(),
    { selecting: false, selected: false },
);

const emit = defineEmits<{
    open: [asset: AssetListItem];
    'toggle-select': [id: number];
    'long-press': [id: number];
}>();

const root = ref<HTMLElement | null>(null);
let pressed = false;

onLongPress(
    root,
    () => {
        if (props.selecting) {
            return;
        }

        pressed = true;
        navigator.vibrate?.(10);
        emit('long-press', props.asset.id);
    },
    { delay: 450, distanceThreshold: 10 },
);

// Si tras la pulsación larga no llega el clic (el dedo se fue de la fila),
// la marca se suelta sola para no tragarse el siguiente toque.
function releaseSoon() {
    if (pressed) {
        window.setTimeout(() => (pressed = false), 80);
    }
}

function onClick(event: MouseEvent) {
    // Ctrl/⌘ + clic: deja que el navegador abra la ficha en otra pestaña.
    if (
        !props.selecting &&
        !pressed &&
        (event.metaKey || event.ctrlKey || event.shiftKey)
    ) {
        return;
    }

    event.preventDefault();

    // El clic que sigue a una pulsación larga no debe abrir ni desmarcar.
    if (pressed) {
        pressed = false;

        return;
    }

    if (props.selecting) {
        emit('toggle-select', props.asset.id);
    } else {
        emit('open', props.asset);
    }
}

const subtitle = computed(() =>
    [
        assetSubtitle(props.asset),
        props.asset.serial_number ? `NS ${props.asset.serial_number}` : null,
    ]
        .filter(Boolean)
        .join(' · '),
);

const context = computed(() =>
    [
        props.asset.currentResponsible?.full_name ?? 'Sin asignar',
        assetPlace(props.asset),
    ]
        .filter(Boolean)
        .join(' · '),
);
</script>

<template>
    <a
        ref="root"
        :href="`/activos/${asset.public_id}`"
        :aria-pressed="selecting ? selected : undefined"
        :role="selecting ? 'button' : undefined"
        draggable="false"
        class="asset-row flex min-h-16 items-center gap-3 px-3 py-2.5 transition-colors duration-(--dur-micro) select-none focus-visible:bg-accent focus-visible:outline-none active:bg-accent"
        :class="selected && 'bg-primary-soft active:bg-primary-soft'"
        @click="onClick"
        @pointerup="releaseSoon"
        @pointercancel="releaseSoon"
        @contextmenu.prevent
    >
        <span
            v-if="selecting"
            aria-hidden="true"
            class="grid size-5 shrink-0 place-items-center rounded-full border transition-colors duration-(--dur-micro)"
            :class="
                selected
                    ? 'border-primary bg-primary text-primary-foreground'
                    : 'border-input bg-card'
            "
        >
            <Check v-if="selected" class="size-3" :stroke-width="3" />
        </span>

        <AssetThumb
            :photo-url="asset.photo_url"
            :type-name="asset.assetType?.name"
            class="size-12"
        />

        <span class="flex min-w-0 flex-1 flex-col gap-0.5">
            <span class="flex items-baseline gap-2">
                <span
                    class="min-w-0 flex-1 truncate text-sm leading-5 font-medium text-foreground"
                    >{{ asset.name }}</span
                >
                <span
                    class="shrink-0 text-xs text-muted-foreground tabular-nums"
                    >{{ asset.internal_code }}</span
                >
            </span>
            <span
                v-if="subtitle"
                class="truncate text-[13px] leading-[18px] text-muted-foreground"
                >{{ subtitle }}</span
            >
            <span class="mt-0.5 flex min-w-0 items-center gap-2">
                <StatusBadge
                    v-if="asset.status"
                    :label="asset.status.label"
                    :color="asset.status.color"
                    class="h-5 px-1.5 text-[11px]"
                />
                <span class="min-w-0 truncate text-xs text-muted-foreground">{{
                    context
                }}</span>
            </span>
        </span>
    </a>
</template>

<style scoped>
/* Sin el menú del sistema ni selección de texto al mantener pulsado. */
.asset-row {
    -webkit-touch-callout: none;
    -webkit-tap-highlight-color: transparent;
}
</style>
