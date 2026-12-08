<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    SidebarGroup,
    SidebarGroupLabel,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import type { NavItem } from '@/types';

defineProps<{
    title?: string;
    items: NavItem[];
}>();

const { isCurrentOrParentUrl } = useCurrentUrl();
</script>

<template>
    <SidebarGroup class="px-3 py-1">
        <SidebarGroupLabel
            v-if="title"
            class="h-7 px-2.5 text-xs font-medium text-ink-3"
        >
            {{ title }}
        </SidebarGroupLabel>
        <SidebarMenu class="gap-0.5">
            <SidebarMenuItem v-for="item in items" :key="item.title">
                <SidebarMenuButton
                    as-child
                    :is-active="isCurrentOrParentUrl(item.href)"
                    :tooltip="item.title"
                    class="nav-link h-8.5 gap-3 rounded-xl px-2.5 text-[0.9rem] text-sidebar-foreground data-[active=true]:font-semibold data-[active=true]:text-primary dark:data-[active=true]:text-sidebar-primary"
                >
                    <Link :href="item.href">
                        <component :is="item.icon" class="size-[18px]!" />
                        <span>{{ item.title }}</span>
                    </Link>
                </SidebarMenuButton>
            </SidebarMenuItem>
        </SidebarMenu>
    </SidebarGroup>
</template>
