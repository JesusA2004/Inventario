<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import {
    ArrowLeftRight,
    Boxes,
    ChevronRight,
    FileSignature,
    History,
    MapPin,
    PackagePlus,
    PackageX,
    Pencil,
    Plus,
    Route,
    RotateCcw,
    ScanLine,
    Search,
    SearchCheck,
    UserRoundCheck,
    UserRoundX,
} from '@lucide/vue';
import type { LucideIcon } from '@lucide/vue';
import { computed } from 'vue';
import { useAppNavigation } from '@/components/appNavigation';
import IconTile from '@/components/IconTile.vue';
import StatCard from '@/components/StatCard.vue';
import { Button } from '@/components/ui/button';
import { useCan } from '@/composables/useCan';
import type { Tone } from '@/lib/tones';
import { toUrl } from '@/lib/utils';
import { dashboard } from '@/routes';

type Overview = {
    assets: number;
    unassigned: number;
    inReview: number;
    pendingRondas: number | null;
    myRondasToday: number | null;
};

type Movement = {
    id: number;
    type: { value: string; label: string };
    created_at: string | null;
    user?: string | null;
    asset?: {
        public_id: string;
        internal_code: string;
        name: string;
    };
};

const props = defineProps<{
    /** Totales heredados; se conservan para Reportes y el endpoint de datos. */
    stats?: Record<string, number>;
    overview: Overview;
    recent: Movement[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Inicio', href: dashboard() }],
    },
});

const { can } = useCan();
const { navGroups } = useAppNavigation();

/* Accesos visuales a cada módulo (escritorio). */
const shortcuts = computed(() =>
    navGroups.value
        .flatMap((group) => group.items)
        .filter((item) => toUrl(item.href) !== toUrl(dashboard()))
        .slice(0, 8),
);
const page = usePage();

const firstName = computed(
    () => page.props.auth.user?.name?.trim().split(/\s+/)[0] ?? '',
);

const today = new Intl.DateTimeFormat('es-MX', {
    weekday: 'long',
    day: 'numeric',
    month: 'long',
}).format(new Date());

const number = new Intl.NumberFormat('es-MX');

/* ── Números grandes (escritorio) ───────────────────── */
type Figure = {
    key: string;
    label: string;
    value: number;
    icon: LucideIcon;
    tone: Tone;
    href?: string;
};

const figures = computed<Figure[]>(() => {
    const list: Figure[] = [];

    if (can('ver-activos')) {
        list.push(
            {
                key: 'assets',
                label: 'Activos',
                value: props.overview.assets,
                icon: Boxes,
                tone: 'sky',
                href: '/activos',
            },
            {
                key: 'unassigned',
                label: 'Sin responsable',
                value: props.overview.unassigned,
                icon: UserRoundX,
                tone: 'peach',
            },
            {
                key: 'review',
                label: 'En revisión',
                value: props.overview.inReview,
                icon: SearchCheck,
                tone: 'lemon',
                href: '/activos?status=en_revision',
            },
        );
    }

    if (props.overview.pendingRondas !== null) {
        list.push({
            key: 'rondas',
            label: 'Rondas pendientes',
            value: props.overview.pendingRondas,
            icon: Route,
            tone: 'mint',
            href: '/rondas',
        });
    }

    return list;
});

/* ── Accesos de campo (celular) ─────────────────────── */
const canScan = computed(() => can('ver-activos'));
const canCreate = computed(() => can('crear-activos'));
const canRondas = computed(() => props.overview.myRondasToday !== null);

function openSearch() {
    // GlobalSearch escucha Ctrl/⌘ + K; así se abre el mismo buscador.
    window.dispatchEvent(
        new KeyboardEvent('keydown', { key: 'k', ctrlKey: true }),
    );
}

/* ── Actividad reciente ─────────────────────────────── */
const movementIcons: Record<string, LucideIcon> = {
    alta: PackagePlus,
    asignacion: UserRoundCheck,
    cambio_responsable: UserRoundCheck,
    cambio_sucursal: MapPin,
    cambio_area: MapPin,
    cambio_estado: SearchCheck,
    revision: SearchCheck,
    prestamo: ArrowLeftRight,
    devolucion: ArrowLeftRight,
    baja: PackageX,
    reactivacion: RotateCcw,
    edicion: Pencil,
    responsiva: FileSignature,
};

const relative = new Intl.RelativeTimeFormat('es-MX', { numeric: 'auto' });

function timeAgo(iso: string | null): string {
    if (!iso) {
        return '';
    }

    const seconds = (new Date(iso).getTime() - Date.now()) / 1000;
    const steps: [Intl.RelativeTimeFormatUnit, number][] = [
        ['year', 31536000],
        ['month', 2592000],
        ['week', 604800],
        ['day', 86400],
        ['hour', 3600],
        ['minute', 60],
    ];

    for (const [unit, size] of steps) {
        if (Math.abs(seconds) >= size) {
            return relative.format(Math.round(seconds / size), unit);
        }
    }

    return 'hace un momento';
}
</script>

<template>
    <Head title="Inicio" />

    <div class="home flex w-full flex-col gap-6 md:gap-8">
        <!-- Saludo + acción principal -->
        <header class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-sm text-muted-foreground first-letter:uppercase">
                    {{ today }}
                </p>
                <h1
                    class="mt-1 text-[1.75rem] leading-tight font-semibold md:text-[2.25rem]"
                >
                    Hola{{ firstName ? `, ${firstName}` : '' }}
                </h1>
            </div>
            <div class="hidden items-center gap-2 md:flex">
                <Button
                    v-if="canScan"
                    as-child
                    variant="ghost"
                    class="h-11 rounded-xl px-4"
                >
                    <Link href="/escanear">
                        <ScanLine class="size-[18px]" />
                        Escanear
                    </Link>
                </Button>
                <Button v-if="canCreate" as-child class="h-11 rounded-xl px-5">
                    <Link href="/activos/crear">
                        <Plus class="size-[18px]" />
                        Nuevo activo
                    </Link>
                </Button>
            </div>
        </header>

        <!-- Celular: accesos grandes para el trabajo de campo -->
        <section class="grid gap-3 md:hidden" aria-label="Accesos rápidos">
            <button
                v-if="canScan"
                type="button"
                class="search-bar"
                @click="openSearch"
            >
                <Search class="size-5 text-ink-3" />
                Buscar activo
            </button>

            <Link v-if="canScan" href="/escanear" class="tile tile-hero">
                <span class="tile-icon">
                    <ScanLine class="size-8" />
                </span>
                <span class="text-xl font-semibold tracking-[-0.02em]">
                    Escanear QR
                </span>
            </Link>

            <div
                v-if="canCreate || canRondas"
                class="grid gap-3"
                :class="canCreate && canRondas ? 'grid-cols-2' : 'grid-cols-1'"
            >
                <Link v-if="canCreate" href="/activos/crear" class="tile">
                    <span class="tile-icon">
                        <PackagePlus class="size-6" />
                    </span>
                    <span class="font-semibold">Nuevo activo</span>
                </Link>
                <Link v-if="canRondas" href="/rondas" class="tile">
                    <span class="tile-icon tile-icon-lemon">
                        <Route class="size-6" />
                    </span>
                    <span class="font-semibold">Mi ronda de hoy</span>
                    <span
                        v-if="overview.myRondasToday"
                        class="tile-badge tabular-nums"
                        :aria-label="`${overview.myRondasToday} pendientes`"
                        >{{ overview.myRondasToday }}</span
                    >
                </Link>
            </div>
        </section>

        <!-- Números grandes -->
        <section
            v-if="figures.length"
            class="grid grid-cols-2 gap-3 md:gap-4 xl:grid-cols-4"
            aria-label="Resumen"
        >
            <component
                :is="figure.href ? Link : 'div'"
                v-for="figure in figures"
                :key="figure.key"
                :href="figure.href"
                class="rounded-2xl focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
            >
                <StatCard
                    :title="figure.label"
                    :value="number.format(figure.value)"
                    :icon="figure.icon"
                    :tone="figure.tone"
                    :interactive="!!figure.href"
                    class="h-full"
                />
            </component>
        </section>

        <div class="grid gap-6 xl:grid-cols-[minmax(0,1.1fr)_minmax(0,1fr)]">
            <!-- Accesos a módulos (escritorio) -->
            <section
                v-if="shortcuts.length"
                class="hidden md:block"
                aria-labelledby="modulos"
            >
                <h2 id="modulos" class="mb-3 text-lg font-semibold">Módulos</h2>
                <ul
                    class="grid grid-cols-[repeat(auto-fill,minmax(9.5rem,1fr))] gap-3"
                >
                    <li v-for="item in shortcuts" :key="toUrl(item.href)">
                        <Link
                            :href="item.href"
                            class="lift flex h-full flex-col items-start gap-4 rounded-2xl border border-border bg-card p-4 shadow-[var(--shadow-soft)] focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                        >
                            <IconTile
                                v-if="item.icon"
                                :icon="item.icon"
                                :tone="item.tone"
                                size="lg"
                            />
                            <span class="w-full truncate font-medium">{{
                                item.title
                            }}</span>
                        </Link>
                    </li>
                </ul>
            </section>

            <!-- Actividad reciente (escritorio) -->
            <section
                v-if="can('ver-activos')"
                class="hidden md:block"
                aria-labelledby="actividad"
            >
                <div class="mb-3 flex items-center justify-between">
                    <h2 id="actividad" class="text-lg font-semibold">
                        Actividad reciente
                    </h2>
                    <Link
                        href="/movimientos"
                        class="rounded-lg px-2 py-1 text-sm font-medium text-primary hover:bg-accent focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none dark:text-ring"
                    >
                        Ver todo
                    </Link>
                </div>

                <ul
                    v-if="recent.length"
                    class="divide-y divide-border overflow-hidden rounded-2xl border border-border bg-card shadow-[var(--shadow-soft)]"
                >
                    <li v-for="item in recent" :key="item.id">
                        <component
                            :is="item.asset ? Link : 'div'"
                            :href="
                                item.asset
                                    ? `/activos/${item.asset.public_id}`
                                    : undefined
                            "
                            class="activity"
                        >
                            <span class="activity-icon">
                                <component
                                    :is="
                                        movementIcons[item.type.value] ??
                                        History
                                    "
                                    class="size-[18px]"
                                />
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="block truncate font-medium">
                                    {{ item.asset?.name ?? item.type.label }}
                                </span>
                                <span
                                    class="block truncate text-sm text-muted-foreground"
                                >
                                    {{ item.type.label
                                    }}<template v-if="item.user">
                                        por {{ item.user }}</template
                                    >
                                </span>
                            </span>
                            <span
                                class="shrink-0 text-sm text-ink-3 tabular-nums"
                                :title="item.created_at ?? undefined"
                            >
                                {{ timeAgo(item.created_at) }}
                            </span>
                            <ChevronRight
                                v-if="item.asset"
                                class="size-4 shrink-0 text-ink-3"
                            />
                        </component>
                    </li>
                </ul>

                <div
                    v-else
                    class="flex flex-col items-center gap-2 rounded-2xl border border-dashed border-border px-6 py-12 text-center"
                >
                    <History class="size-6 text-ink-3" />
                    <p class="text-sm text-muted-foreground">
                        Aquí verás altas, asignaciones y cambios.
                    </p>
                </div>
            </section>
        </div>
    </div>
</template>

<style scoped>
/* ── Celular ─────────────────────────────── */
.search-bar {
    display: flex;
    height: 52px;
    align-items: center;
    gap: 10px;
    padding: 0 16px;
    border: 1px solid var(--border);
    border-radius: 16px;
    background: var(--card);
    color: var(--muted-foreground);
    font-size: 1rem;
    text-align: left;
}

.tile {
    position: relative;
    display: flex;
    min-height: 116px;
    flex-direction: column;
    justify-content: space-between;
    gap: 14px;
    padding: 16px;
    border: 1px solid var(--border);
    border-radius: 20px;
    background: var(--card);
    color: var(--foreground);
    -webkit-tap-highlight-color: transparent;
    transition: transform 200ms var(--ease-out);
}
.tile:active {
    transform: scale(0.98);
}
.tile:focus-visible,
.search-bar:focus-visible,
.activity:focus-visible {
    outline: 2px solid var(--ring);
    outline-offset: 2px;
}
.tile-icon {
    display: grid;
    width: 44px;
    height: 44px;
    place-items: center;
    border-radius: 14px;
    background: var(--p-sky);
    color: var(--p-sky-ink);
}
.tile-icon-lemon {
    background: var(--p-lemon);
    color: var(--p-lemon-ink);
}
.tile-badge {
    position: absolute;
    top: 14px;
    right: 14px;
    min-width: 28px;
    height: 28px;
    padding: 0 8px;
    border-radius: 999px;
    background: var(--primary);
    color: var(--primary-foreground);
    font-size: 0.85rem;
    font-weight: 600;
    line-height: 28px;
    text-align: center;
}

/* La acción de campo principal: un solo bloque azul. */
.tile-hero {
    min-height: 168px;
    border: 0;
    background:
        radial-gradient(
            120% 90% at 100% 0%,
            rgb(126 195 240 / 0.45),
            transparent 60%
        ),
        var(--primary);
    color: #fff;
}
.tile-hero .tile-icon {
    width: 60px;
    height: 60px;
    border-radius: 18px;
    background: rgb(255 255 255 / 0.16);
    color: #fff;
}

/* ── Actividad ───────────────────────────── */
.activity {
    display: flex;
    min-height: 64px;
    align-items: center;
    gap: 14px;
    padding: 10px 18px;
}
a.activity:hover {
    background: color-mix(in oklab, var(--accent) 55%, transparent);
}
.activity-icon {
    display: grid;
    width: 36px;
    height: 36px;
    flex-shrink: 0;
    place-items: center;
    border-radius: 12px;
    background: var(--p-sky);
    color: var(--p-sky-ink);
    transition: transform 220ms var(--ease-out);
}
a.activity:hover .activity-icon {
    transform: scale(1.08) rotate(-4deg);
}
</style>
