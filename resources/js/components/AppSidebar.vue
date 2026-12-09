<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import AppLogo from '@/components/AppLogo.vue';
import { useAppNavigation } from '@/components/appNavigation';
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
