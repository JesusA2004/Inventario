<script setup lang="ts">
import { Search, SlidersHorizontal, X } from '@lucide/vue';
import { ref } from 'vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    Sheet,
    SheetContent,
    SheetHeader,
    SheetTitle,
    SheetTrigger,
} from '@/components/ui/sheet';

const props = withDefaults(
    defineProps<{
        search?: string;
        searchPlaceholder?: string;
        activeFiltersCount?: number;
    }>(),
    {
        search: '',
        searchPlaceholder: 'Buscar...',
        activeFiltersCount: 0,
    },
);

const emit = defineEmits<{
    'update:search': [value: string];
    clear: [];
}>();

const sheetOpen = ref(false);

function clear() {
    emit('clear');
    sheetOpen.value = false;
}
</script>

<template>
    <div class="flex flex-col gap-3">
        <div class="flex flex-col gap-3 lg:flex-row lg:items-center">
            <div class="relative min-w-0 flex-1 lg:max-w-xl 2xl:max-w-2xl">
                <Search
                    class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-ink-3"
                    stroke-width="1.75"
                    aria-hidden="true"
                />
                <Input
                    :model-value="search"
                    @update:model-value="
                        (value) => emit('update:search', String(value ?? ''))
                    "
                    :placeholder="searchPlaceholder"
                    :aria-label="searchPlaceholder"
                    class="h-11 pl-9 lg:h-9"
                />
            </div>

            <div class="hidden items-center gap-2 lg:flex">
                <slot name="actions" />
                <Button
                    v-if="activeFiltersCount > 0 || search"
                    variant="ghost"
                    size="sm"
                    @click="clear"
                >
                    <X class="size-4" stroke-width="1.75" />
                    Limpiar
                </Button>
            </div>

            <div class="flex items-center gap-2 lg:hidden">
                <Sheet v-model:open="sheetOpen">
                    <SheetTrigger as-child>
                        <Button
                            variant="outline"
                            class="h-11 flex-1 gap-2 sm:flex-none"
                        >
                            <SlidersHorizontal
                                class="size-4"
                                stroke-width="1.75"
                            />
                            Filtros
                            <span
                                v-if="activeFiltersCount"
                                class="ml-1 flex size-5 items-center justify-center rounded-full bg-primary text-xs text-primary-foreground tabular-nums"
                            >
                                {{ activeFiltersCount }}
                            </span>
                        </Button>
                    </SheetTrigger>
                    <SheetContent
                        side="bottom"
                        class="flex max-h-[88svh] flex-col gap-0 overflow-hidden rounded-t-2xl bg-card shadow-[var(--shadow-overlay)]"
                    >
                        <div
                            aria-hidden="true"
                            class="mx-auto mt-2 h-1 w-9 shrink-0 rounded-full bg-border"
                        />
                        <SheetHeader class="border-b border-border px-4 py-3">
                            <SheetTitle class="text-base font-semibold">
                                Filtros
                            </SheetTitle>
                        </SheetHeader>
                        <div
                            class="flex flex-1 flex-col gap-4 overflow-y-auto overscroll-contain p-4"
                        >
                            <slot />
                        </div>
                        <div class="pb-safe shrink-0 border-t border-border">
                            <div class="flex flex-col gap-2 px-4 py-3">
                                <slot name="actions" />
                                <Button
                                    v-if="
                                        props.activeFiltersCount > 0 ||
                                        props.search
                                    "
                                    variant="outline"
                                    class="h-11"
                                    @click="clear"
                                >
                                    <X class="size-4" stroke-width="1.75" />
                                    Limpiar filtros
                                </Button>
                                <Button
                                    v-else
                                    class="h-11"
                                    @click="sheetOpen = false"
                                >
                                    Listo
                                </Button>
                            </div>
                        </div>
                    </SheetContent>
                </Sheet>
            </div>
        </div>

        <div class="hidden flex-wrap items-center gap-2 lg:flex">
            <slot />
        </div>
    </div>
</template>
