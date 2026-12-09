<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import AppContent from '@/components/AppContent.vue';
import AppShell from '@/components/AppShell.vue';
import AppSidebar from '@/components/AppSidebar.vue';
import AppSidebarHeader from '@/components/AppSidebarHeader.vue';
import GlobalSearch from '@/components/GlobalSearch.vue';
import MobileTabBar from '@/components/MobileTabBar.vue';
import { Toaster } from '@/components/ui/sonner';
import type { BreadcrumbItem } from '@/types';

type Props = {
    breadcrumbs?: BreadcrumbItem[];
};

withDefaults(defineProps<Props>(), {
    breadcrumbs: () => [],
});

// La animación de entrada se repite al cambiar de pantalla, no al filtrar.
const page = usePage();
</script>

<template>
    <AppShell variant="sidebar">
        <AppSidebar />
        <AppContent variant="sidebar" class="min-w-0 overflow-x-clip">
            <AppSidebarHeader :breadcrumbs="breadcrumbs" />
            <!-- En el celular deja libre el alto de la barra inferior. -->
            <div
                :key="page.component"
                class="page-enter flex-1 p-4 pb-[calc(5.5rem+env(safe-area-inset-bottom))] sm:p-6 sm:pb-[calc(5.5rem+env(safe-area-inset-bottom))] md:pb-8 lg:px-8"
            >
                <slot />
            </div>
        </AppContent>
        <MobileTabBar />
        <!-- Paleta de comandos: una sola instancia para toda la app. -->
        <GlobalSearch />
        <Toaster
            :mobile-offset="{
                bottom: 'calc(76px + env(safe-area-inset-bottom))',
            }"
        />
    </AppShell>
</template>
