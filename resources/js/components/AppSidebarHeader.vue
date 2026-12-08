<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import Breadcrumbs from '@/components/Breadcrumbs.vue';
import GlobalSearch from '@/components/GlobalSearch.vue';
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

/** En el celular sólo cabe el nombre de la pantalla actual. */
const currentTitle = computed(
    () => props.breadcrumbs[props.breadcrumbs.length - 1]?.title ?? 'Inicio',
);
</script>

<template>
    <header
        class="sticky top-0 z-30 flex shrink-0 items-center justify-between gap-3 border-b border-border bg-background/90 px-4 pt-[env(safe-area-inset-top)] backdrop-blur-md md:px-6"
    >
        <div class="flex h-14 min-w-0 items-center gap-3 md:h-16">
            <Link
                :href="dashboard()"
                class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-brand-navy text-brand-sky md:hidden"
                aria-label="Ir a inicio"
            >
                <AppLogoIcon class="size-5 fill-current" />
            </Link>
            <p
                class="truncate text-[1.05rem] font-semibold tracking-[-0.02em] md:hidden"
            >
                {{ currentTitle }}
            </p>

            <SidebarTrigger
                class="-ml-1 hidden size-9 rounded-xl text-muted-foreground hover:text-foreground md:inline-flex"
            />
            <Breadcrumbs
                v-if="breadcrumbs.length > 0"
                :breadcrumbs="breadcrumbs"
                class="hidden md:block"
            />
        </div>
        <GlobalSearch />
    </header>
</template>
