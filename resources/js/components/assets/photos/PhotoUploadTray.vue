<script setup lang="ts">
import { Camera, Check, RotateCw, X } from '@lucide/vue';
import { computed } from 'vue';
import type { PhotoUploads } from './usePhotoUploads';

const props = defineProps<{
    uploads: PhotoUploads;
}>();

const emit = defineEmits<{
    'take-more': [];
}>();

const items = computed(() => props.uploads.items);

const summary = computed(() => {
    const { total, doneCount, failedCount, busy } = props.uploads;

    if (busy.value) {
        return `Subiendo ${Math.min(doneCount.value + 1, total.value)} de ${total.value}`;
    }

    if (failedCount.value) {
        return failedCount.value === 1
            ? '1 foto no se subió'
            : `${failedCount.value} fotos no se subieron`;
    }

    return doneCount.value === 1
        ? 'Foto guardada'
        : `${doneCount.value} fotos guardadas`;
});

// Avance global para la barra fina superior.
const overall = computed(() => {
    const list = items.value;

    if (!list.length) {
        return 0;
    }

    const sum = list.reduce(
        (acc, item) =>
            acc +
            (item.status === 'done' || item.status === 'error'
                ? 1
                : item.status === 'uploading'
                  ? item.progress
                  : 0),
        0,
    );

    return sum / list.length;
});

const RING = 2 * Math.PI * 15;
</script>

<template>
    <Transition name="tray">
        <section
            v-if="items.length"
            class="fixed inset-x-3 bottom-[calc(env(safe-area-inset-bottom)+5.25rem)] z-40 mx-auto max-w-lg overflow-hidden rounded-[20px] border border-border bg-card shadow-[0_18px_50px_-12px_rgb(15_27_51/0.35)] md:right-6 md:bottom-6 md:left-auto md:mx-0 md:w-[26rem]"
            aria-label="Fotos por subir"
        >
            <div class="h-1 bg-muted" aria-hidden="true">
                <div
                    class="h-full bg-primary transition-[width] duration-300 ease-out motion-reduce:transition-none"
                    :style="{ width: `${overall * 100}%` }"
                />
            </div>

            <div class="flex items-center justify-between gap-3 px-4 pt-3">
                <p
                    class="text-sm font-semibold text-foreground tabular-nums"
                    aria-live="polite"
                >
                    {{ summary }}
                </p>
                <button
                    v-if="!uploads.busy.value"
                    type="button"
                    class="-mr-2 inline-flex size-9 items-center justify-center rounded-full text-muted-foreground hover:bg-muted hover:text-foreground"
                    aria-label="Cerrar"
                    @click="uploads.clearAll()"
                >
                    <X class="size-4" />
                </button>
            </div>

            <ul class="flex gap-2 overflow-x-auto px-4 pt-3 pb-4">
                <li v-for="item in items" :key="item.key" class="shrink-0">
                    <div
                        class="relative size-16 overflow-hidden rounded-xl bg-muted"
                        :class="
                            item.status === 'error' &&
                            'ring-2 ring-[#DB3F67] ring-offset-2 ring-offset-card'
                        "
                    >
                        <img
                            :src="item.preview"
                            alt=""
                            class="size-full object-cover transition-opacity"
                            :class="item.status === 'done' ? '' : 'opacity-70'"
                        />

                        <!-- Avance circular sobre la miniatura -->
                        <div
                            v-if="
                                item.status === 'uploading' ||
                                item.status === 'queued' ||
                                item.status === 'preparing'
                            "
                            class="absolute inset-0 flex items-center justify-center bg-[#0F1B33]/35"
                        >
                            <svg
                                viewBox="0 0 36 36"
                                class="size-9 -rotate-90"
                                role="progressbar"
                                :aria-valuenow="Math.round(item.progress * 100)"
                                aria-valuemin="0"
                                aria-valuemax="100"
                                :aria-label="
                                    item.status === 'uploading'
                                        ? 'Subiendo'
                                        : 'En espera'
                                "
                            >
                                <circle
                                    cx="18"
                                    cy="18"
                                    r="15"
                                    fill="none"
                                    stroke="rgb(255 255 255 / 0.3)"
                                    stroke-width="3"
                                />
                                <circle
                                    cx="18"
                                    cy="18"
                                    r="15"
                                    fill="none"
                                    stroke="#fff"
                                    stroke-width="3"
                                    stroke-linecap="round"
                                    :stroke-dasharray="RING"
                                    :stroke-dashoffset="
                                        RING * (1 - item.progress)
                                    "
                                    class="transition-[stroke-dashoffset] duration-200 motion-reduce:transition-none"
                                    :class="
                                        item.status !== 'uploading' &&
                                        'opacity-0'
                                    "
                                />
                            </svg>
                        </div>

                        <span
                            v-else-if="item.status === 'done'"
                            class="absolute right-1 bottom-1 flex size-5 items-center justify-center rounded-full bg-primary text-primary-foreground"
                            aria-label="Subida"
                        >
                            <Check class="size-3" stroke-width="3" />
                        </span>

                        <div
                            v-else-if="item.status === 'error'"
                            class="absolute inset-0 flex items-center justify-center gap-1 bg-[#0F1B33]/55"
                        >
                            <button
                                type="button"
                                class="flex size-8 items-center justify-center rounded-full bg-white/90 text-[#0F1B33]"
                                :aria-label="`Reintentar: ${item.error}`"
                                :title="item.error ?? ''"
                                @click="uploads.retry(item.key)"
                            >
                                <RotateCw class="size-4" />
                            </button>
                        </div>
                    </div>
                    <button
                        v-if="item.status === 'error'"
                        type="button"
                        class="mt-1 w-16 truncate text-center text-[11px] text-muted-foreground hover:text-foreground"
                        @click="uploads.remove(item.key)"
                    >
                        Quitar
                    </button>
                </li>

                <li class="shrink-0">
                    <button
                        type="button"
                        class="flex size-16 flex-col items-center justify-center gap-0.5 rounded-xl border border-dashed border-primary/50 text-primary transition-colors hover:bg-primary/5 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                        @click="emit('take-more')"
                    >
                        <Camera class="size-5" />
                        <span class="text-[11px] font-medium">Otra</span>
                    </button>
                </li>
            </ul>

            <p
                v-if="uploads.failedCount.value && !uploads.busy.value"
                class="-mt-2 px-4 pb-3 text-xs text-muted-foreground"
            >
                {{ items.find((i) => i.status === 'error')?.error }}
            </p>
        </section>
    </Transition>
</template>

<style scoped>
.tray-enter-active {
    transition:
        transform 300ms cubic-bezier(0.16, 1, 0.3, 1),
        opacity 200ms ease;
}
.tray-leave-active {
    transition:
        transform 200ms ease-in,
        opacity 150ms ease-in;
}
.tray-enter-from,
.tray-leave-to {
    opacity: 0;
    transform: translateY(16px);
}
@media (prefers-reduced-motion: reduce) {
    .tray-enter-active,
    .tray-leave-active {
        transition: none;
    }
}
</style>
