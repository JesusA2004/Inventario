<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import {
    Boxes,
    CircleHelp,
    Ellipsis,
    House,
    LogOut,
    Route,
    ScanLine,
    UserRound,
} from '@lucide/vue';
import type { LucideIcon } from '@lucide/vue';
import { computed, ref } from 'vue';
import { tabBarHrefs, useAppNavigation } from '@/components/appNavigation';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetTitle,
} from '@/components/ui/sheet';
import UserInfo from '@/components/UserInfo.vue';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { toneClasses } from '@/lib/tones';
import { toUrl } from '@/lib/utils';
import { dashboard, logout } from '@/routes';
import { edit } from '@/routes/profile';

type Tab = {
    title: string;
    href: string;
    icon: LucideIcon;
    permission?: string;
    primary?: boolean;
};

const page = usePage();
const user = computed(() => page.props.auth.user);
const { navGroups, can } = useAppNavigation();
const { isCurrentUrl, isCurrentOrParentUrl } = useCurrentUrl();
const moreOpen = ref(false);

const tabs = computed(() =>
    (
        [
            { title: 'Inicio', href: toUrl(dashboard()), icon: House },
            {
                title: 'Escanear',
                href: '/escanear',
                icon: ScanLine,
                permission: 'ver-activos',
                primary: true,
            },
            {
                title: 'Activos',
                href: '/activos',
                icon: Boxes,
                permission: 'ver-activos',
            },
            {
                title: 'Rondas',
                href: '/rondas',
                icon: Route,
                permission: 'ver-rondas',
            },
        ] satisfies Tab[]
    ).filter((tab) => can(tab.permission)),
);

/** Lo que no cabe en la barra: el resto del menú, en una sola cuadrícula. */
const moreItems = computed(() =>
    navGroups.value
        .flatMap((group) => group.items)
        .filter((item) => {
            const href = toUrl(item.href);

            return href !== toUrl(dashboard()) && !tabBarHrefs.includes(href);
        }),
);

const isActive = (href: string) =>
    href === toUrl(dashboard())
        ? isCurrentUrl(href)
        : isCurrentOrParentUrl(href);

const moreActive = computed(
    () =>
        moreItems.value.some((item) => isCurrentOrParentUrl(item.href)) ||
        isCurrentOrParentUrl('/ayuda') ||
        isCurrentOrParentUrl('/settings'),
);

function handleLogout() {
    moreOpen.value = false;
    router.flushAll();
}
</script>

<template>
    <nav
        aria-label="Navegación principal"
        class="tabbar fixed inset-x-0 bottom-0 z-40 border-t border-border bg-card/95 backdrop-blur-md md:hidden"
    >
        <ul class="mx-auto flex max-w-lg items-stretch justify-around px-2">
            <li v-for="tab in tabs" :key="tab.href" class="flex-1">
                <Link
                    :href="tab.href"
                    class="tab"
                    :class="{ 'is-active': isActive(tab.href) }"
                    :aria-current="isActive(tab.href) ? 'page' : undefined"
                >
                    <span
                        class="tab-icon"
                        :class="{ 'is-primary': tab.primary }"
                    >
                        <component :is="tab.icon" class="size-[22px]" />
                    </span>
                    <span class="tab-label">{{ tab.title }}</span>
                </Link>
            </li>
            <li class="flex-1">
                <button
                    type="button"
                    class="tab w-full"
                    :class="{ 'is-active': moreActive || moreOpen }"
                    :aria-expanded="moreOpen"
                    @click="moreOpen = true"
                >
                    <span class="tab-icon">
                        <Ellipsis class="size-[22px]" />
                    </span>
                    <span class="tab-label">Más</span>
                </button>
            </li>
        </ul>
    </nav>

    <Sheet v-model:open="moreOpen">
        <SheetContent
            side="bottom"
            class="max-h-[85svh] gap-0 overflow-y-auto rounded-t-[1.75rem] border-border bg-card px-4 pt-3 pb-[calc(1rem+env(safe-area-inset-bottom))]"
        >
            <div
                class="mx-auto mb-3 h-1.5 w-10 rounded-full bg-muted-foreground/25"
                aria-hidden="true"
            />
            <SheetTitle class="sr-only">Más opciones</SheetTitle>
            <SheetDescription class="sr-only">
                El resto del menú y tu cuenta.
            </SheetDescription>

            <div class="flex items-center gap-3 px-1 pb-3">
                <UserInfo :user="user" :show-email="true" />
            </div>

            <ul v-if="moreItems.length" class="grid grid-cols-3 gap-2">
                <li v-for="item in moreItems" :key="toUrl(item.href)">
                    <Link
                        :href="item.href"
                        class="more-tile"
                        :class="{
                            'is-active': isCurrentOrParentUrl(item.href),
                        }"
                        @click="moreOpen = false"
                    >
                        <span
                            class="grid size-11 place-items-center rounded-2xl"
                            :class="toneClasses[item.tone ?? 'sky']"
                        >
                            <component :is="item.icon" class="size-[22px]" />
                        </span>
                        <span>{{ item.title }}</span>
                    </Link>
                </li>
            </ul>

            <div
                class="mt-3 grid grid-cols-3 gap-1 border-t border-border pt-3"
            >
                <Link href="/ayuda" class="more-row" @click="moreOpen = false">
                    <CircleHelp class="size-5" />
                    Ayuda
                </Link>
                <Link :href="edit()" class="more-row" @click="moreOpen = false">
                    <UserRound class="size-5" />
                    Mi cuenta
                </Link>
                <Link
                    :href="logout()"
                    as="button"
                    class="more-row w-full text-destructive"
                    data-test="mobile-logout-button"
                    @click="handleLogout"
                >
                    <LogOut class="size-5" />
                    Cerrar sesión
                </Link>
            </div>
        </SheetContent>
    </Sheet>
</template>

<style scoped>
.tabbar {
    padding-bottom: env(safe-area-inset-bottom);
    box-shadow: 0 -8px 24px -12px rgb(15 27 51 / 0.18);
}

.tab {
    display: flex;
    min-height: 60px;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 2px;
    border-radius: 14px;
    color: var(--muted-foreground);
    -webkit-tap-highlight-color: transparent;
    outline: none;
}
.tab:focus-visible .tab-icon {
    box-shadow: 0 0 0 2px var(--ring);
}
.tab-icon {
    display: grid;
    width: 52px;
    height: 32px;
    place-items: center;
    border-radius: 999px;
    transition:
        background-color 200ms var(--ease-out),
        color 200ms var(--ease-out),
        transform 200ms var(--ease-out);
}
.tab:active .tab-icon {
    transform: scale(0.92);
}
.tab-label {
    font-size: 0.72rem;
    font-weight: 500;
    line-height: 1.1;
}
.tab.is-active {
    color: var(--primary);
}
.dark .tab.is-active {
    color: var(--ring);
}
.tab.is-active .tab-icon {
    background: var(--accent);
}
.tab.is-active .tab-label {
    font-weight: 600;
}

/* Escanear es la acción de campo: siempre en azul sólido. */
.tab-icon.is-primary {
    background: var(--primary);
    color: var(--primary-foreground);
}
.tab.is-active .tab-icon.is-primary {
    background: var(--primary);
    box-shadow: 0 0 0 3px var(--accent);
}

.more-tile {
    display: flex;
    min-height: 92px;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 6px;
    padding: 10px 6px;
    border: 1px solid var(--border);
    border-radius: 18px;
    background: var(--background);
    color: var(--foreground);
    font-size: 0.82rem;
    font-weight: 500;
    text-align: center;
    line-height: 1.2;
}
.more-tile:active {
    transform: scale(0.97);
}
.more-tile.is-active {
    border-color: var(--primary);
    background: var(--accent);
}
.more-tile:focus-visible,
.more-row:focus-visible {
    outline: 2px solid var(--ring);
    outline-offset: 2px;
}

.more-row {
    display: flex;
    min-height: 56px;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 4px;
    padding: 6px;
    border-radius: 14px;
    font-size: 0.8rem;
    font-weight: 500;
}
.more-row:hover,
.more-row:active {
    background: var(--muted);
}
</style>
