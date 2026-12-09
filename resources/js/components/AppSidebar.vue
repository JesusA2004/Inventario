<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Search } from '@lucide/vue';
import AppLogo from '@/components/AppLogo.vue';
import {
    paletteShortcut,
    useAppNavigation,
    useCommandPalette,
} from '@/components/appNavigation';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { dashboard } from '@/routes';

const { navGroups } = useAppNavigation();
const { show: openPalette } = useCommandPalette();
</script>

<template>
    <Sidebar collapsible="icon" variant="sidebar">
        <SidebarHeader class="gap-2 px-2 pt-3 pb-1">
            <SidebarMenu class="gap-2">
                <SidebarMenuItem>
                    <SidebarMenuButton
                        as-child
                        class="h-9 gap-2.5 px-2 group-data-[collapsible=icon]:p-1! hover:bg-transparent active:bg-transparent"
                    >
                        <Link :href="dashboard()" aria-label="Ir a inicio">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
                <SidebarMenuItem>
                    <SidebarMenuButton
                        tooltip="Buscar"
                        class="h-8 gap-2.5 rounded-md border border-sidebar-border bg-card px-2 text-[13.5px] text-muted-foreground shadow-[var(--shadow-soft)] group-data-[collapsible=icon]:border-0 group-data-[collapsible=icon]:bg-transparent group-data-[collapsible=icon]:shadow-none hover:bg-card hover:text-foreground"
                        aria-label="Buscar"
                        aria-keyshortcuts="Control+K Meta+K"
                        @click="openPalette"
                    >
                        <Search
                            class="size-4! shrink-0 text-ink-3"
                            stroke-width="1.75"
                        />
                        <span class="flex-1">Buscar</span>
                        <kbd
                            class="rounded border border-sidebar-border bg-sidebar px-1 font-sans text-[11px] leading-4 font-medium text-ink-3 group-data-[collapsible=icon]:hidden"
                            >{{ paletteShortcut }}</kbd
                        >
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent class="gap-1 pb-2">
            <NavMain
                v-for="(group, index) in navGroups"
                :key="group.title ?? `suelto-${index}`"
                :title="group.title"
                :items="group.items"
            />
        </SidebarContent>

        <SidebarFooter class="border-t border-sidebar-border p-2">
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
