<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Palette, ShieldCheck, UserRound } from '@lucide/vue';
import PageHeader from '@/components/PageHeader.vue';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { cn, toUrl } from '@/lib/utils';
import { edit as editAppearance } from '@/routes/appearance';
import { edit as editProfile } from '@/routes/profile';
import { edit as editSecurity } from '@/routes/security';
import type { NavItem } from '@/types';

const sidebarNavItems: NavItem[] = [
    {
        title: 'Mi perfil',
        href: editProfile(),
        icon: UserRound,
    },
    {
        title: 'Seguridad',
        href: editSecurity(),
        icon: ShieldCheck,
    },
    {
        title: 'Apariencia',
        href: editAppearance(),
        icon: Palette,
    },
];

const { isCurrentOrParentUrl } = useCurrentUrl();
</script>

<template>
    <div class="flex w-full flex-col gap-5 md:gap-6">
        <PageHeader title="Mi cuenta" />

        <div class="flex flex-col gap-5 lg:flex-row lg:items-start lg:gap-8">
            <nav
                class="-mx-1 flex gap-1 overflow-x-auto px-1 pb-1 lg:mx-0 lg:w-52 lg:shrink-0 lg:flex-col lg:gap-0.5 lg:overflow-visible lg:p-0"
                aria-label="Mi cuenta"
            >
                <Link
                    v-for="item in sidebarNavItems"
                    :key="toUrl(item.href)"
                    :href="item.href"
                    :aria-current="
                        isCurrentOrParentUrl(item.href) ? 'page' : undefined
                    "
                    :class="
                        cn(
                            'flex min-h-11 shrink-0 items-center gap-2.5 rounded-md px-3 text-sm outline-none focus-visible:ring-2 focus-visible:ring-ring lg:min-h-9',
                            isCurrentOrParentUrl(item.href)
                                ? 'bg-accent font-medium text-foreground [&_svg]:text-primary'
                                : 'text-muted-foreground hover:bg-accent hover:text-foreground',
                        )
                    "
                >
                    <component
                        :is="item.icon"
                        class="size-4 shrink-0 text-ink-3"
                        stroke-width="1.75"
                    />
                    {{ item.title }}
                </Link>
            </nav>

            <section class="flex min-w-0 flex-1 flex-col gap-5">
                <slot />
            </section>
        </div>
    </div>
</template>
