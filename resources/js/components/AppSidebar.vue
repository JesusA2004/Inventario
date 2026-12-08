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
        <SidebarHeader class="px-3 pt-4 pb-2">
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton
                        size="lg"
                        as-child
                        class="group/logo hover:bg-transparent"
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

        <SidebarFooter class="px-3 pb-3">
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
