<script setup lang="ts">
import { Camera, Images } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import type { LightboxPhoto } from './PhotoLightbox.vue';

defineProps<{
    photos: LightboxPhoto[];
    canUpload?: boolean;
}>();

const emit = defineEmits<{
    camera: [];
    gallery: [];
    open: [index: number];
}>();
</script>

<template>
    <div class="space-y-4">
        <div
            v-if="photos.length"
            class="flex flex-wrap items-center justify-between gap-3"
        >
            <p class="text-sm text-muted-foreground tabular-nums">
                {{ photos.length }}
                {{ photos.length === 1 ? 'foto' : 'fotos' }}
            </p>
            <div v-if="canUpload" class="flex items-center gap-2">
                <Button
                    variant="ghost"
                    class="h-11 rounded-xl"
                    @click="emit('gallery')"
                >
                    <Images class="size-4" />
                    Elegir
                </Button>
                <Button class="h-11 rounded-xl px-5" @click="emit('camera')">
                    <Camera class="size-4" />
                    Tomar fotos
                </Button>
            </div>
        </div>

        <ul
            v-if="photos.length"
            class="grid grid-cols-3 gap-1.5 sm:grid-cols-4 sm:gap-2 lg:grid-cols-6"
        >
            <li v-for="(photo, i) in photos" :key="photo.id">
                <button
                    type="button"
                    class="group block aspect-square w-full overflow-hidden rounded-xl bg-muted focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:ring-offset-background focus-visible:outline-none"
                    :aria-label="`Ver foto ${i + 1} de ${photos.length}`"
                    @click="emit('open', i)"
                >
                    <img
                        :src="photo.url"
                        :alt="`Foto ${i + 1}`"
                        loading="lazy"
                        class="size-full object-cover transition-transform duration-300 ease-out group-hover:scale-[1.04] motion-reduce:transition-none"
                    />
                </button>
            </li>
        </ul>

        <div
            v-else
            class="flex flex-col items-center gap-4 rounded-[20px] border border-dashed border-border px-6 py-12 text-center"
        >
            <span
                class="flex size-14 items-center justify-center rounded-2xl bg-primary/10 text-primary"
            >
                <Camera class="size-6" />
            </span>
            <div class="space-y-1">
                <p class="font-semibold text-foreground">Sin fotos todavía</p>
                <p class="text-sm text-muted-foreground">
                    Toma varias seguidas: frente, serie y detalles.
                </p>
            </div>
            <div v-if="canUpload" class="flex flex-col gap-2 sm:flex-row">
                <Button class="h-11 rounded-xl px-6" @click="emit('camera')">
                    <Camera class="size-4" />
                    Tomar fotos
                </Button>
                <Button
                    variant="ghost"
                    class="h-11 rounded-xl"
                    @click="emit('gallery')"
                >
                    <Images class="size-4" />
                    Elegir de la galería
                </Button>
            </div>
        </div>
    </div>
</template>
