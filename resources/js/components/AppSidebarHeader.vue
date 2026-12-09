<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Search } from '@lucide/vue';
import { computed } from 'vue';
import AppLogoMark from '@/components/AppLogoMark.vue';
import { paletteShortcut, useCommandPalette } from '@/components/appNavigation';
import Breadcrumbs from '@/components/Breadcrumbs.vue';
import { SidebarTrigger } from '@/components/ui/sidebar';
import { dashboard } from '@/routes';
import type { BreadcrumbItem } from '@/types';

const props = withDefaults(
    defineProps<{
        breadcrumbs?: BreadcrumbItem[];
    }>(),
    {
        breadcrumbs: () => [],
    },
);

const { show: openPalette } = useCommandPalette();

/** En el celular sólo cabe el nombre de la pantalla actual. */
const currentTitle = computed(
    () => props.breadcrumbs[props.breadcrumbs.length - 1]?.title ?? 'Inicio',
);
</script>

<template>
    <header
        class="sticky top-0 z-30 shrink-0 border-b border-border bg-background pt-[env(safe-area-inset-top)]"
    >
        <div
            class="flex h-12 items-center justify-between gap-3 pr-1.5 pl-4 md:px-4 lg:px-6"
        >
            <div class="flex min-w-0 items-center gap-2.5">
                <Link
                    :href="dashboard()"
                    class="shrink-0 rounded-md md:hidden"
                    aria-label="Ir a inicio"
                >
                    <AppLogoMark class="size-6" />
                </Link>
                <p class="truncate text-[15px] font-semibold md:hidden">
                    {{ currentTitle }}
                </p>

                <SidebarTrigger
                    class="-ml-1.5 hidden size-8 rounded-md text-ink-3 hover:text-foreground md:inline-flex"
                />
                <span
                    v-if="breadcrumbs.length > 0"
                    class="hidden h-4 w-px bg-border md:block"
                    aria-hidden="true"
                />
                <Breadcrumbs
                    v-if="breadcrumbs.length > 0"
                    :breadcrumbs="breadcrumbs"
                    class="hidden min-w-0 md:block"
                />
            </div>

            <!-- Celular: sólo la lupa, con objetivo de 44px. -->
            <button
                type="button"
                class="grid size-11 shrink-0 place-items-center rounded-md text-muted-foreground active:bg-accent md:hidden"
                aria-label="Buscar"
                @click="openPalette"
            >
                <Search class="size-5" stroke-width="1.75" />
            </button>

            <button
                type="button"
                class="hidden h-8 w-56 shrink-0 items-center gap-2 rounded-md border border-border bg-card px-2.5 text-[13px] text-muted-foreground shadow-[var(--shadow-soft)] hover:border-input hover:text-foreground md:flex lg:w-64"
                aria-label="Buscar"
                aria-keyshortcuts="Control+K Meta+K"
                @click="openPalette"
            >
                <Search
                    class="size-4 shrink-0 text-ink-3"
                    stroke-width="1.75"
                />
                <span class="flex-1 text-left">Buscar o ir a…</span>
                <kbd
                    class="rounded border border-border bg-muted px-1 font-sans text-[11px] leading-4 font-medium text-ink-3"
                    >{{ paletteShortcut }}</kbd
                >
            </button>
        </div>
    </header>
</template>
