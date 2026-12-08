<script setup lang="ts">
import { ref } from 'vue';

/**
 * Entradas de archivo ocultas para fotos. `openCamera()` abre directo la
 * cámara trasera en el teléfono (en escritorio es un selector normal);
 * `openGallery()` deja elegir varias fotos ya tomadas.
 */
const emit = defineEmits<{
    files: [files: File[]];
}>();

const camera = ref<HTMLInputElement | null>(null);
const gallery = ref<HTMLInputElement | null>(null);

function onChange(event: Event) {
    const input = event.target as HTMLInputElement;
    const files = input.files ? Array.from(input.files) : [];

    // Limpiar para poder elegir la misma foto otra vez.
    input.value = '';

    if (files.length) {
        emit('files', files);
    }
}

defineExpose({
    openCamera: () => camera.value?.click(),
    openGallery: () => gallery.value?.click(),
});
</script>

<template>
    <input
        ref="camera"
        type="file"
        accept="image/*"
        capture="environment"
        multiple
        class="sr-only"
        tabindex="-1"
        aria-hidden="true"
        @change="onChange"
    />
    <input
        ref="gallery"
        type="file"
        accept="image/*"
        multiple
        class="sr-only"
        tabindex="-1"
        aria-hidden="true"
        @change="onChange"
    />
</template>
