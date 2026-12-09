<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import {
    ArrowLeftRight,
    Boxes,
    ChevronRight,
    CircleHelp,
    Ellipsis,
    House,
    LogOut,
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
import { toUrl } from '@/lib/utils';
import { dashboard, logout } from '@/routes';
import { index as help } from '@/routes/help';
import { edit } from '@/routes/profile';

type Tab = {
    title: string;
    href: string;
    icon: LucideIcon;
    permission?: string;
};

const page = usePage();
const user = computed(() => page.props.auth.user);
const { navGroups, can } = useAppNavigation();
const { isCurrentUrl, isCurrentOrParentUrl } = useCurrentUrl();
const moreOpen = ref(false);

const home = toUrl(dashboard());

/* Inicio · Inventario · [Escanear] · Movimientos · Más */
const leftTabs = computed(() =>
    (
        [
            { title: 'Inicio', href: home, icon: House },
            {
                title: 'Inventario',
                href: '/activos',
                icon: Boxes,
                permission: 'ver-activos',
            },
        ] satisfies Tab[]
    ).filter((tab) => can(tab.permission)),
);

const rightTabs = computed(() =>
    (
        [
            {
                title: 'Movimientos',
                href: '/movimientos',
                icon: ArrowLeftRight,
                permission: 'ver-activos',
            },
        ] satisfies Tab[]
    ).filter((tab) => can(tab.permission)),
);

const canScan = computed(() => can('ver-activos'));

/** Lo que no cabe en la barra: el resto del menú, sin repetir destinos. */
const moreItems = computed(() =>
    navGroups.value
        .flatMap((group) => group.items)
        .filter((item) => {
            const href = toUrl(item.href);

            return href !== home && !tabBarHrefs.includes(href);
        }),
);

const isActive = (href: string) =>
    href === home ? isCurrentUrl(href) : isCurrentOrParentUrl(href);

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
        class="tabbar fixed inset-x-0 bottom-0 z-40 border-t border-border bg-card md:hidden"
    >
        <ul class="mx-auto flex max-w-lg items-stretch px-1">
            <li v-for="tab in leftTabs" :key="tab.href" class="flex-1">
                <Link
                    :href="tab.href"
                    class="tab"
                    :class="{ 'is-active': isActive(tab.href) }"
                    :aria-current="isActive(tab.href) ? 'page' : undefined"
                >
                    <component
                        :is="tab.icon"
                        class="tab-icon"
                        stroke-width="1.75"
                    />
                    <span class="tab-label">{{ tab.title }}</span>
                </Link>
            </li>

            <!-- Escanear: la acción de campo, al centro y elevada. -->
            <li v-if="canScan" class="flex-1">
                <Link
                    href="/escanear"
                    class="tab tab-scan"
                    :class="{ 'is-active': isActive('/escanear') }"
                    :aria-current="isActive('/escanear') ? 'page' : undefined"
                >
                    <span class="scan-button halo">
                        <ScanLine class="size-6" stroke-width="1.9" />
                    </span>
                    <span class="tab-label">Escanear</span>
                </Link>
            </li>

            <li v-for="tab in rightTabs" :key="tab.href" class="flex-1">
                <Link
                    :href="tab.href"
                    class="tab"
                    :class="{ 'is-active': isActive(tab.href) }"
                    :aria-current="isActive(tab.href) ? 'page' : undefined"
                >
                    <component
                        :is="tab.icon"
                        class="tab-icon"
                        stroke-width="1.75"
                    />
                    <span class="tab-label">{{ tab.title }}</span>
                </Link>
            </li>

            <li class="flex-1">
                <button
                    type="button"
                    class="tab w-full"
                    :class="{ 'is-active': moreActive || moreOpen }"
                    aria-haspopup="dialog"
                    :aria-expanded="moreOpen"
                    @click="moreOpen = true"
                >
                    <Ellipsis class="tab-icon" stroke-width="1.75" />
                    <span class="tab-label">Más</span>
                </button>
            </li>
        </ul>
    </nav>

    <Sheet v-model:open="moreOpen">
        <SheetContent
            side="bottom"
            class="max-h-[85svh] gap-0 overflow-y-auto overscroll-contain px-3 pt-5 pb-[calc(0.75rem+env(safe-area-inset-bottom))]"
        >
            <SheetTitle class="sr-only">Más opciones</SheetTitle>
            <SheetDescription class="sr-only">
                El resto del menú y tu cuenta.
            </SheetDescription>

            <div class="flex items-center gap-3 px-2 pt-1 pr-10 pb-3">
                <UserInfo :user="user" :show-email="true" />
            </div>

            <ul
                v-if="moreItems.length"
                class="grid grid-cols-2 gap-x-1 border-t border-border pt-2"
            >
                <li v-for="item in moreItems" :key="toUrl(item.href)">
                    <Link
                        :href="item.href"
                        class="more-row"
                        :class="{
                            'is-active': isCurrentOrParentUrl(item.href),
                        }"
                        :aria-current="
                            isCurrentOrParentUrl(item.href) ? 'page' : undefined
                        "
                        @click="moreOpen = false"
                    >
                        <component
                            :is="item.icon"
                            class="more-icon"
                            stroke-width="1.75"
                        />
                        <span class="truncate">{{ item.title }}</span>
                    </Link>
                </li>
            </ul>

            <ul class="mt-2 border-t border-border pt-2">
                <li>
                    <Link
                        :href="edit()"
                        class="more-row"
                        @click="moreOpen = false"
                    >
                        <UserRound class="more-icon" stroke-width="1.75" />
                        <span class="flex-1">Mi cuenta</span>
                        <ChevronRight
                            class="size-4 text-ink-3"
                            stroke-width="1.75"
                        />
                    </Link>
                </li>
                <li>
                    <Link
                        :href="help()"
                        class="more-row"
                        @click="moreOpen = false"
                    >
                        <CircleHelp class="more-icon" stroke-width="1.75" />
                        <span class="flex-1">Ayuda</span>
                        <ChevronRight
                            class="size-4 text-ink-3"
                            stroke-width="1.75"
                        />
                    </Link>
                </li>
                <li>
                    <Link
                        :href="logout()"
                        as="button"
                        class="more-row w-full text-left"
                        data-test="mobile-logout-button"
                        @click="handleLogout"
                    >
                        <LogOut class="more-icon" stroke-width="1.75" />
                        Cerrar sesión
                    </Link>
                </li>
            </ul>
        </SheetContent>
    </Sheet>
</template>

<style scoped>
.tabbar {
    padding-bottom: env(safe-area-inset-bottom);
}

.tab {
    display: flex;
    height: 56px;
    flex-direction: column;
    align-items: center;
    justify-content: flex-end;
    gap: 3px;
    padding-bottom: 7px;
    color: var(--muted-foreground);
    -webkit-tap-highlight-color: transparent;
    outline: none;
}
.tab-icon {
    width: 22px;
    height: 22px;
    transition: transform var(--dur-micro) var(--ease-out);
}
.tab-label {
    font-size: 11px;
    font-weight: 500;
    line-height: 1.2;
    letter-spacing: 0.01em;
}
.tab:active .tab-icon {
    transform: scale(0.9);
}
.tab.is-active {
    color: var(--primary);
}
/* El ícono del destino activo da un pequeño salto al cambiar. */
@keyframes tab-hop {
    40% {
        transform: translateY(-4px) scale(1.08);
    }
}
.tab.is-active .tab-icon {
    animation: tab-hop 380ms var(--ease-spring);
}
.tab:focus-visible .tab-label {
    text-decoration: underline;
    text-underline-offset: 3px;
}

/* Único elemento con relleno azul de la barra. */
.scan-button {
    display: grid;
    width: 52px;
    height: 52px;
    margin-top: -22px;
    place-items: center;
    border-radius: 999px;
    background: var(--primary);
    color: var(--primary-foreground);
    box-shadow:
        0 0 0 4px var(--card),
        var(--shadow-lift);
    transition: transform var(--dur-micro) var(--ease-out);
}
.tab-scan:active .scan-button {
    transform: scale(0.94);
}
.tab-scan:focus-visible .scan-button {
    box-shadow:
        0 0 0 2px var(--card),
        0 0 0 4px var(--ring);
}

.more-row {
    display: flex;
    min-height: 48px;
    align-items: center;
    gap: 12px;
    padding: 0 8px;
    border-radius: calc(var(--radius) - 2px);
    color: var(--foreground);
    font-size: 15px;
    -webkit-tap-highlight-color: transparent;
}
.more-icon {
    width: 20px;
    height: 20px;
    flex-shrink: 0;
    color: var(--ink-3);
}
.more-row:active {
    background: var(--accent);
}
.more-row.is-active {
    font-weight: 500;
}
.more-row.is-active .more-icon {
    color: var(--primary);
}
.more-row:focus-visible {
    outline: 2px solid var(--ring);
    outline-offset: -2px;
}
</style>
