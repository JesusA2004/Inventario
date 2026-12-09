<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { assetTypeIcon } from '@/components/assets/assetList';
import { cn } from '@/lib/utils';

/**
 * Miniatura del activo: la foto si existe; si no, el ícono de su categoría
 * en un cuadro neutro. El tamaño lo da la clase (por omisión 44px).
 */
const props = defineProps<{
    photoUrl?: string | null;
    typeName?: string | null;
    class?: string;
    iconClass?: string;
}>();

const failed = ref(false);

watch(
    () => props.photoUrl,
    () => (failed.value = false),
);

const icon = computed(() => assetTypeIcon(props.typeName));
</script>

<template>
    <span
        aria-hidden="true"
        :class="
            cn(
                'grid size-11 shrink-0 place-items-center overflow-hidden rounded-md bg-muted text-ink-3',
                props.class,
            )
        "
    >
        <img
            v-if="photoUrl && !failed"
            :src="photoUrl"
            alt=""
            loading="lazy"
            decoding="async"
            class="size-full object-cover"
            @error="failed = true"
        />
        <component
            :is="icon"
            v-else
            :class="cn('size-[18px]', iconClass)"
            stroke-width="1.75"
        />
    </span>
</template>
