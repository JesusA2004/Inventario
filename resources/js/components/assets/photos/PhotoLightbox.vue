<script setup lang="ts">
import { ChevronLeft, ChevronRight, Download, Trash2, X } from '@lucide/vue';
import { computed, nextTick, onBeforeUnmount, ref, watch } from 'vue';

export type LightboxPhoto = {
    id: number;
    url: string;
    original_name: string;
    created_at: string;
    uploader?: string | null;
};

const props = defineProps<{
    photos: LightboxPhoto[];
    canDelete?: boolean;
    deleting?: boolean;
}>();

const emit = defineEmits<{
    delete: [photo: LightboxPhoto];
}>();

const index = defineModel<number | null>('index', { default: null });

const open = computed(() => index.value !== null && props.photos.length > 0);
const current = computed(() =>
    index.value === null ? null : (props.photos[index.value] ?? null),
);

const closeButton = ref<HTMLButtonElement | null>(null);
let returnFocus: HTMLElement | null = null;

// Confirmación dentro del visor (un diálogo aparte quedaría detrás).
const confirming = ref(false);

watch(index, () => (confirming.value = false));

function close() {
    index.value = null;
}

function go(step: number) {
    if (index.value === null || props.photos.length < 2) {
        return;
    }

    const count = props.photos.length;
    index.value = (index.value + step + count) % count;
}

// Si se borra la última foto o la lista cambia, mantener un índice válido.
watch(
    () => props.photos.length,
    (count) => {
        if (index.value === null) {
            return;
        }

        if (count === 0) {
            close();
        } else if (index.value >= count) {
            index.value = count - 1;
        }
    },
);

function onKey(event: KeyboardEvent) {
    if (event.key === 'Escape') {
        if (confirming.value) {
            confirming.value = false;
        } else {
            close();
        }
    } else if (event.key === 'ArrowRight') {
        go(1);
    } else if (event.key === 'ArrowLeft') {
        go(-1);
    }
}

watch(open, async (isOpen) => {
    if (isOpen) {
        returnFocus = document.activeElement as HTMLElement | null;
        document.addEventListener('keydown', onKey);
        document.documentElement.style.overflow = 'hidden';
        await nextTick();
        closeButton.value?.focus();
    } else {
        document.removeEventListener('keydown', onKey);
        document.documentElement.style.overflow = '';
        returnFocus?.focus?.();
    }
});

onBeforeUnmount(() => {
    document.removeEventListener('keydown', onKey);
    document.documentElement.style.overflow = '';
});

// Deslizar con el dedo: la foto sigue al dedo y cambia al pasar el umbral.
const dragX = ref(0);
let startX: number | null = null;
let startY = 0;

function onPointerDown(event: PointerEvent) {
    if (event.pointerType === 'mouse') {
        return;
    }

    startX = event.clientX;
    startY = event.clientY;
}

function onPointerMove(event: PointerEvent) {
    if (startX === null) {
        return;
    }

    const dx = event.clientX - startX;

    if (Math.abs(dx) > Math.abs(event.clientY - startY)) {
        dragX.value = dx;
    }
}

function onPointerUp() {
    if (startX === null) {
        return;
    }

    if (dragX.value < -60) {
        go(1);
    } else if (dragX.value > 60) {
        go(-1);
    }

    startX = null;
    dragX.value = 0;
}

function formatDate(value: string): string {
    return new Intl.DateTimeFormat('es-MX', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
    }).format(new Date(value));
}
</script>

<template>
    <Teleport to="body">
        <Transition name="lightbox">
            <div
                v-if="open && current"
                class="fixed inset-0 z-[60] flex flex-col bg-[#060b16]/95 text-white backdrop-blur-sm"
                role="dialog"
                aria-modal="true"
                :aria-label="`Foto ${(index ?? 0) + 1} de ${photos.length}`"
            >
                <header
                    class="flex items-center justify-between gap-2 px-3 pt-[max(env(safe-area-inset-top),0.75rem)] pb-2 sm:px-5"
                >
                    <p class="text-sm text-white/80 tabular-nums">
                        {{ (index ?? 0) + 1 }} / {{ photos.length }}
                        <span class="ml-2 hidden text-white/55 sm:inline">
                            {{ formatDate(current.created_at) }}
                            <template v-if="current.uploader">
                                · {{ current.uploader }}</template
                            >
                        </span>
                    </p>
                    <div class="flex items-center gap-1">
                        <a
                            :href="current.url"
                            :download="current.original_name"
                            class="lb-btn"
                            aria-label="Descargar foto"
                        >
                            <Download class="size-5" />
                        </a>
                        <button
                            v-if="canDelete"
                            type="button"
                            class="lb-btn hover:!bg-[#DB3F67]/25 hover:!text-[#ff8fab]"
                            aria-label="Eliminar foto"
                            @click="confirming = true"
                        >
                            <Trash2 class="size-5" />
                        </button>
                        <button
                            ref="closeButton"
                            type="button"
                            class="lb-btn"
                            aria-label="Cerrar"
                            @click="close"
                        >
                            <X class="size-5" />
                        </button>
                    </div>
                </header>

                <div
                    class="relative flex min-h-0 flex-1 touch-pan-y items-center justify-center overflow-hidden select-none"
                    @pointerdown="onPointerDown"
                    @pointermove="onPointerMove"
                    @pointerup="onPointerUp"
                    @pointercancel="onPointerUp"
                    @click.self="close"
                >
                    <img
                        :key="current.id"
                        :src="current.url"
                        :alt="current.original_name"
                        class="lb-img max-h-full max-w-full object-contain"
                        :style="
                            dragX
                                ? {
                                      transform: `translateX(${dragX}px)`,
                                      transition: 'none',
                                  }
                                : undefined
                        "
                        draggable="false"
                    />

                    <button
                        v-if="photos.length > 1"
                        type="button"
                        class="lb-nav left-3 hidden sm:flex"
                        aria-label="Foto anterior"
                        @click="go(-1)"
                    >
                        <ChevronLeft class="size-6" />
                    </button>
                    <button
                        v-if="photos.length > 1"
                        type="button"
                        class="lb-nav right-3 hidden sm:flex"
                        aria-label="Foto siguiente"
                        @click="go(1)"
                    >
                        <ChevronRight class="size-6" />
                    </button>
                </div>

                <Transition name="lightbox">
                    <div
                        v-if="confirming"
                        class="absolute inset-x-3 bottom-[max(env(safe-area-inset-bottom),0.75rem)] z-10 mx-auto flex max-w-md flex-col gap-3 rounded-2xl bg-[#13203B] p-4 shadow-2xl ring-1 ring-white/10 sm:flex-row sm:items-center"
                        role="alertdialog"
                        aria-label="Confirmar eliminación"
                    >
                        <p class="flex-1 text-sm font-medium">
                            ¿Eliminar esta foto?
                        </p>
                        <div class="flex gap-2">
                            <button
                                type="button"
                                class="h-11 flex-1 rounded-xl px-4 text-sm text-white/85 ring-1 ring-white/15 hover:bg-white/10 sm:flex-none"
                                @click="confirming = false"
                            >
                                Cancelar
                            </button>
                            <button
                                type="button"
                                class="h-11 flex-1 rounded-xl bg-[#DB3F67] px-4 text-sm font-medium text-white hover:bg-[#c8355b] disabled:opacity-60 sm:flex-none"
                                :disabled="deleting"
                                @click="emit('delete', current)"
                            >
                                {{ deleting ? 'Eliminando…' : 'Eliminar' }}
                            </button>
                        </div>
                    </div>
                </Transition>

                <footer
                    v-if="photos.length > 1"
                    class="flex justify-center gap-1.5 overflow-x-auto px-3 pt-2 pb-[max(env(safe-area-inset-bottom),0.75rem)]"
                >
                    <button
                        v-for="(photo, i) in photos"
                        :key="photo.id"
                        type="button"
                        class="size-12 shrink-0 overflow-hidden rounded-lg ring-2 transition-opacity"
                        :class="
                            i === index
                                ? 'opacity-100 ring-white'
                                : 'opacity-50 ring-transparent hover:opacity-80'
                        "
                        :aria-label="`Ver foto ${i + 1}`"
                        :aria-current="i === index"
                        @click="index = i"
                    >
                        <img
                            :src="photo.url"
                            alt=""
                            class="size-full object-cover"
                            loading="lazy"
                        />
                    </button>
                </footer>
            </div>
        </Transition>
    </Teleport>
</template>

<style scoped>
.lb-btn {
    display: inline-flex;
    width: 44px;
    height: 44px;
    align-items: center;
    justify-content: center;
    border-radius: 999px;
    color: rgb(255 255 255 / 0.85);
    transition: background-color 150ms ease;
}
.lb-btn:hover {
    background: rgb(255 255 255 / 0.12);
    color: #fff;
}
.lb-btn:focus-visible,
.lb-nav:focus-visible {
    outline: 2px solid #7ec3f0;
    outline-offset: 2px;
}
.lb-nav {
    position: absolute;
    top: 50%;
    width: 48px;
    height: 48px;
    translate: 0 -50%;
    align-items: center;
    justify-content: center;
    border-radius: 999px;
    background: rgb(255 255 255 / 0.1);
    color: #fff;
    transition: background-color 150ms ease;
}
.lb-nav:hover {
    background: rgb(255 255 255 / 0.2);
}
.lb-img {
    animation: lb-in 260ms cubic-bezier(0.16, 1, 0.3, 1);
    transition: transform 200ms cubic-bezier(0.16, 1, 0.3, 1);
}
@keyframes lb-in {
    from {
        opacity: 0;
        transform: scale(0.98);
    }
}
.lightbox-enter-active,
.lightbox-leave-active {
    transition: opacity 200ms ease;
}
.lightbox-enter-from,
.lightbox-leave-to {
    opacity: 0;
}
@media (prefers-reduced-motion: reduce) {
    .lb-img {
        animation: none;
        transition: none;
    }
    .lightbox-enter-active,
    .lightbox-leave-active {
        transition: none;
    }
}
</style>
