<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Palette, ShieldCheck, UserRound } from '@lucide/vue';
import IconTile from '@/components/IconTile.vue';
import PageHeader from '@/components/PageHeader.vue';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import type { Tone } from '@/lib/tones';
import { cn, toUrl } from '@/lib/utils';
import { edit as editAppearance } from '@/routes/appearance';
import { edit as editProfile } from '@/routes/profile';
import { edit as editSecurity } from '@/routes/security';
import type { NavItem } from '@/types';

const sidebarNavItems: (NavItem & { tone: Tone })[] = [
    {
        title: 'Mi perfil',
        href: editProfile(),
        icon: UserRound,
        tone: 'sky',
    },
    {
        title: 'Seguridad',
        href: editSecurity(),
        icon: ShieldCheck,
        tone: 'mint',
    },
    {
        title: 'Apariencia',
        href: editAppearance(),
        icon: Palette,
        tone: 'lilac',
    },
];

const { isCurrentOrParentUrl } = useCurrentUrl();
</script>

<template>
    <div class="flex w-full flex-col gap-5 md:gap-6">
        <PageHeader title="Mi cuenta" />

        <div class="flex flex-col gap-5 lg:flex-row lg:items-start lg:gap-8">
            <nav
                class="-mx-1 flex gap-2 overflow-x-auto px-1 pb-1 lg:mx-0 lg:w-60 lg:shrink-0 lg:flex-col lg:overflow-visible lg:p-0"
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
                            'lift flex min-h-12 shrink-0 items-center gap-3 rounded-2xl border bg-card py-2 pr-4 pl-2 text-sm font-medium shadow-[var(--shadow-soft)] outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50',
                            isCurrentOrParentUrl(item.href)
                                ? 'border-primary text-foreground ring-1 ring-primary'
                                : 'border-border text-muted-foreground hover:text-foreground',
                        )
                    "
                >
                    <IconTile
                        v-if="item.icon"
                        :icon="item.icon"
                        :tone="item.tone"
                        size="sm"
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
