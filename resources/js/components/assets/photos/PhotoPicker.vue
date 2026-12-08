<script setup lang="ts">
import { Camera, Images, X } from '@lucide/vue';
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { Spinner } from '@/components/ui/spinner';
import { compressPhoto } from './compressPhoto';
import PhotoCaptureInputs from './PhotoCaptureInputs.vue';

/**
 * Fotos dentro del formulario de alta/edición: se toman con la cámara (o se
 * eligen de la galería), se comprimen en el teléfono y se guardan en el
 * v-model como File[] ya listos para subir.
 */
const props = withDefaults(
    defineProps<{
        max?: number;
        error?: string;
    }>(),
    { max: 20, error: undefined },
);

const photos = defineModel<File[]>({ default: () => [] });

const inputs = ref<InstanceType<typeof PhotoCaptureInputs> | null>(null);
const preparing = ref(0);
const tooMany = ref(false);

// Vista previa por archivo; se libera al quitarlo.
const previews = new Map<File, string>();

function previewOf(file: File): string {
    let url = previews.get(file);

    if (!url) {
        url = URL.createObjectURL(file);
        previews.set(file, url);
    }

    return url;
}

watch(photos, (list) => {
    for (const [file, url] of previews) {
        if (!list.includes(file)) {
            URL.revokeObjectURL(url);
            previews.delete(file);
        }
    }
});

onBeforeUnmount(() => previews.forEach((url) => URL.revokeObjectURL(url)));

const remaining = computed(
    () => props.max - photos.value.length - preparing.value,
);

async function add(files: File[]) {
    const images = files.filter((file) => file.type.startsWith('image/'));
    const allowed = images.slice(0, Math.max(0, remaining.value));
    tooMany.value = allowed.length < images.length;

    for (const file of allowed) {
        preparing.value++;

        try {
            const compressed = await compressPhoto(file);
            photos.value = [...photos.value, compressed];
        } finally {
            preparing.value--;
        }
    }
}

function removeAt(index: number) {
    photos.value = photos.value.filter((_, i) => i !== index);
    tooMany.value = false;
}
</script>

<template>
    <div class="space-y-2">
        <ul class="flex gap-2 overflow-x-auto pb-1">
            <li class="shrink-0">
                <button
                    type="button"
                    class="flex size-20 flex-col items-center justify-center gap-1 rounded-2xl bg-primary text-primary-foreground transition-transform focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:ring-offset-background focus-visible:outline-none active:scale-95 disabled:opacity-50"
                    :disabled="remaining <= 0"
                    @click="inputs?.openCamera()"
                >
                    <Camera class="size-6" />
                    <span class="text-xs font-medium">{{
                        photos.length ? 'Otra' : 'Tomar fotos'
                    }}</span>
                </button>
            </li>
            <li
                v-for="(file, i) in photos"
                :key="previewOf(file)"
                class="relative shrink-0"
            >
                <img
                    :src="previewOf(file)"
                    :alt="`Foto ${i + 1}`"
                    class="size-20 rounded-2xl object-cover"
                />
                <button
                    type="button"
                    class="absolute -top-1.5 -right-1.5 flex size-7 items-center justify-center rounded-full border-2 border-background bg-foreground text-background"
                    :aria-label="`Quitar foto ${i + 1}`"
                    @click="removeAt(i)"
                >
                    <X class="size-3.5" stroke-width="3" />
                </button>
            </li>
            <li
                v-for="n in preparing"
                :key="`prep-${n}`"
                class="flex size-20 shrink-0 items-center justify-center rounded-2xl bg-muted text-muted-foreground"
            >
                <Spinner />
            </li>
        </ul>

        <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-sm">
            <button
                type="button"
                class="inline-flex min-h-11 items-center gap-1.5 font-medium text-primary hover:underline disabled:opacity-50"
                :disabled="remaining <= 0"
                @click="inputs?.openGallery()"
            >
                <Images class="size-4" />
                Elegir de la galería
            </button>
            <span
                v-if="photos.length"
                class="text-muted-foreground tabular-nums"
            >
                {{ photos.length }} de {{ max }}
            </span>
        </div>
        <p v-if="tooMany" class="text-sm text-[#C98306]">
            Máximo {{ max }} fotos aquí; podrás agregar más desde la ficha.
        </p>
        <p v-if="error" class="text-sm text-destructive">{{ error }}</p>

        <PhotoCaptureInputs ref="inputs" @files="add" />
    </div>
</template>
