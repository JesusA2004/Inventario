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
import { toneClasses } from '@/lib/tones';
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
                    class="nav-link group/nav h-10 gap-3 rounded-xl px-1.5 text-[0.9rem] text-sidebar-foreground group-data-[collapsible=icon]:px-0! hover:bg-sidebar-accent data-[active=true]:bg-card data-[active=true]:font-semibold data-[active=true]:text-foreground data-[active=true]:shadow-[var(--shadow-soft)]"
                >
                    <Link :href="item.href">
                        <span
                            class="grid size-7 shrink-0 place-items-center rounded-[9px] transition-transform duration-200 group-hover/nav:scale-110 group-hover/nav:-rotate-3"
                            :class="toneClasses[item.tone ?? 'sky']"
                        >
                            <component :is="item.icon" class="size-4!" />
                        </span>
                        <span>{{ item.title }}</span>
                    </Link>
                </SidebarMenuButton>
            </SidebarMenuItem>
        </SidebarMenu>
    </SidebarGroup>
</template>
