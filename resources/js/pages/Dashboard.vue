<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import {
    ArrowLeftRight,
    Boxes,
    ChevronRight,
    CircleCheck,
    FileSignature,
    History,
    MapPin,
    PackagePlus,
    PackageX,
    Pencil,
    Route,
    RotateCcw,
    ScanLine,
    Search,
    SearchCheck,
    TriangleAlert,
    UserRoundCheck,
    UserRoundX,
    Wrench,
} from '@lucide/vue';
import type { LucideIcon } from '@lucide/vue';
import { computed } from 'vue';
import {
    paletteShortcut,
    useAppNavigation,
    useCommandPalette,
} from '@/components/appNavigation';
import StatCard from '@/components/StatCard.vue';
import type { Tone } from '@/lib/tones';
import { toUrl } from '@/lib/utils';
import { dashboard } from '@/routes';
import { index as assetsIndex, show as showAsset } from '@/routes/assets';
import { index as maintenanceIndex } from '@/routes/mantenimientos';
import { index as movementsIndex } from '@/routes/movements';
import { index as rondasIndex } from '@/routes/rondas';
import { index as scannerIndex } from '@/routes/scanner';

type Overview = {
    assets: number;
    unassigned: number;
    inReview: number;
    /** null = sin permiso para verlo. */
    maintenanceOpen: number | null;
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

const page = usePage();
const { actions, can } = useAppNavigation();
const { show: openPalette } = useCommandPalette();

const canSeeAssets = computed(() => can('ver-activos'));
const scanHref = toUrl(scannerIndex());

/* Escanear ya tiene su propia superficie; aquí va el resto. */
const quickActions = computed(() =>
    actions.value.filter((item) => toUrl(item.href) !== scanHref),
);

const firstName = computed(
    () => page.props.auth.user?.name?.trim().split(/\s+/)[0] ?? '',
);

const hour = new Date().getHours();
const greeting =
    hour < 12 ? 'Buenos días' : hour < 19 ? 'Buenas tardes' : 'Buenas noches';

const today = new Intl.DateTimeFormat('es-MX', {
    weekday: 'long',
    day: 'numeric',
    month: 'long',
}).format(new Date());

const number = new Intl.NumberFormat('es-MX');

/* ── Cifras: sólo lo que llega del servidor ─────────── */
type Figure = {
    key: string;
    label: string;
    value: number;
    icon: LucideIcon;
    /** Sólo lleva color si es algo por atender. */
    tone: Tone;
    href?: string;
};

const figures = computed<Figure[]>(() => {
    const list: Figure[] = [];
    const { assets, unassigned, inReview, maintenanceOpen, pendingRondas } =
        props.overview;

    if (canSeeAssets.value) {
        list.push(
            {
                key: 'assets',
                label: 'En inventario',
                value: assets,
                icon: Boxes,
                tone: 'slate',
                href: toUrl(assetsIndex()),
            },
            {
                key: 'assigned',
                label: 'Asignados',
                value: assets - unassigned,
                icon: UserRoundCheck,
                tone: 'slate',
            },
            {
                key: 'unassigned',
                label: 'Sin asignar',
                value: unassigned,
                icon: UserRoundX,
                tone: 'slate',
            },
            {
                key: 'review',
                label: 'En revisión',
                value: inReview,
                icon: SearchCheck,
                tone: inReview > 0 ? 'lemon' : 'slate',
                href: assetsIndex.url({ query: { status: 'en_revision' } }),
            },
        );
    }

    if (maintenanceOpen !== null) {
        list.push({
            key: 'maintenance',
            label: 'En mantenimiento',
            value: maintenanceOpen,
            icon: Wrench,
            tone: 'slate',
            href: toUrl(maintenanceIndex()),
        });
    }

    if (pendingRondas !== null) {
        list.push({
            key: 'rondas',
            label: 'Rondas pendientes',
            value: pendingRondas,
            icon: Route,
            tone: 'slate',
            href: toUrl(rondasIndex()),
        });
    }

    return list;
});

/* Celular: cuatro cifras como máximo, las de trabajo diario. */
const mobileFigures = computed(() => {
    const wanted = [
        'assigned',
        'unassigned',
        'maintenance',
        'rondas',
        'review',
    ];

    return wanted
        .map((key) => figures.value.find((figure) => figure.key === key))
        .filter((figure): figure is Figure => !!figure)
        .slice(0, 4);
});

/* ── Atención pendiente: sólo aparece lo que tiene algo por hacer ── */
type Pending = {
    key: string;
    label: string;
    count: number;
    icon: LucideIcon;
    href: string;
};

const pending = computed<Pending[]>(() => {
    const list: Pending[] = [];
    const { inReview, maintenanceOpen, myRondasToday, pendingRondas } =
        props.overview;

    if (myRondasToday) {
        list.push({
            key: 'mis-rondas',
            label: 'Tus rondas de hoy',
            count: myRondasToday,
            icon: Route,
            href: toUrl(rondasIndex()),
        });
    } else if (pendingRondas) {
        list.push({
            key: 'rondas',
            label: 'Rondas abiertas',
            count: pendingRondas,
            icon: Route,
            href: toUrl(rondasIndex()),
        });
    }

    if (canSeeAssets.value && inReview > 0) {
        list.push({
            key: 'revision',
            label: 'Equipos en revisión',
            count: inReview,
            icon: SearchCheck,
            href: assetsIndex.url({ query: { status: 'en_revision' } }),
        });
    }

    if (canSeeAssets.value && (props.stats?.damaged ?? 0) > 0) {
        list.push({
            key: 'danados',
            label: 'Equipos dañados',
            count: props.stats?.damaged ?? 0,
            icon: TriangleAlert,
            href: assetsIndex.url({ query: { status: 'danado' } }),
        });
    }

    if (maintenanceOpen) {
        list.push({
            key: 'mantenimiento',
            label: 'Mantenimientos abiertos',
            count: maintenanceOpen,
            icon: Wrench,
            href: toUrl(maintenanceIndex()),
        });
    }

    return list;
});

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

    <div class="flex w-full flex-col gap-5 md:gap-6">
        <!-- Saludo -->
        <header class="flex items-end justify-between gap-4">
            <div class="min-w-0">
                <p
                    class="text-[13px] text-muted-foreground first-letter:uppercase"
                >
                    {{ today }}
                </p>
                <h1
                    class="mt-0.5 truncate text-[1.375rem] leading-tight font-semibold"
                >
                    {{ greeting }}{{ firstName ? `, ${firstName}` : '' }}
                </h1>
            </div>
            <Link
                v-if="canSeeAssets"
                :href="scanHref"
                class="hidden h-9 shrink-0 items-center gap-2 rounded-md bg-primary px-3.5 text-sm font-medium text-primary-foreground hover:bg-primary/90 focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:ring-offset-background focus-visible:outline-none active:scale-[0.98] md:inline-flex"
            >
                <ScanLine class="size-4" stroke-width="1.75" />
                Escanear QR
            </Link>
        </header>

        <!-- Celular: buscar y escanear, lo primero al alcance del pulgar -->
        <section class="flex flex-col gap-3 md:hidden" aria-label="Empezar">
            <button
                type="button"
                class="flex h-12 items-center gap-3 rounded-lg border border-border bg-card px-3.5 text-left text-[15px] text-muted-foreground shadow-[var(--shadow-soft)] active:bg-accent"
                @click="openPalette"
            >
                <Search
                    class="size-[18px] shrink-0 text-ink-3"
                    stroke-width="1.75"
                />
                Buscar equipo, serie o persona
            </button>

            <Link v-if="canSeeAssets" :href="scanHref" class="scan">
                <span class="scan-icon">
                    <ScanLine class="size-6" stroke-width="1.75" />
                </span>
                <span class="min-w-0 flex-1">
                    <span class="block text-base font-semibold">
                        Escanear QR
                    </span>
                    <span class="block text-[13px] opacity-80">
                        Consulta o mueve un equipo
                    </span>
                </span>
                <ChevronRight
                    class="size-5 shrink-0 opacity-70"
                    stroke-width="1.75"
                />
            </Link>
        </section>

        <!-- Celular: resumen 2×2 en una sola tarjeta -->
        <section
            v-if="mobileFigures.length"
            class="summary md:hidden"
            aria-label="Resumen del inventario"
        >
            <component
                :is="figure.href ? Link : 'div'"
                v-for="figure in mobileFigures"
                :key="figure.key"
                :href="figure.href"
                class="summary-cell"
            >
                <span
                    class="flex items-center gap-1.5 text-[13px] text-muted-foreground"
                >
                    <span class="truncate">{{ figure.label }}</span>
                    <span
                        v-if="figure.tone === 'lemon'"
                        class="size-1.5 shrink-0 rounded-full bg-warning"
                        aria-hidden="true"
                    />
                </span>
                <span
                    class="mt-1 block text-xl leading-none font-semibold tabular-nums"
                >
                    {{ number.format(figure.value) }}
                </span>
            </component>
        </section>

        <!-- Escritorio: fila de cifras compactas -->
        <section
            v-if="figures.length"
            class="hidden gap-3 md:grid md:grid-cols-3 xl:auto-cols-fr xl:grid-flow-col xl:grid-cols-none"
            aria-label="Resumen del inventario"
        >
            <component
                :is="figure.href ? Link : 'div'"
                v-for="figure in figures"
                :key="figure.key"
                :href="figure.href"
                class="rounded-xl focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
            >
                <StatCard
                    :title="figure.label"
                    :value="number.format(figure.value)"
                    :icon="figure.icon"
                    :tone="figure.tone"
                    :interactive="!!figure.href"
                />
            </component>
        </section>

        <!-- Celular: acciones rápidas en una fila que se desliza -->
        <nav
            v-if="quickActions.length"
            class="-mx-4 flex gap-2 overflow-x-auto px-4 pb-1 md:hidden"
            aria-label="Acciones rápidas"
        >
            <Link
                v-for="action in quickActions"
                :key="toUrl(action.href)"
                :href="action.href"
                class="flex h-11 shrink-0 items-center gap-2 rounded-lg border border-border bg-card px-3.5 text-sm font-medium shadow-[var(--shadow-soft)] active:bg-accent"
            >
                <component
                    :is="action.icon"
                    class="size-[18px] text-ink-3"
                    stroke-width="1.75"
                />
                {{ action.title }}
            </Link>
        </nav>

        <div
            class="grid items-start gap-5 md:gap-6 lg:grid-cols-[minmax(0,1fr)_20rem] xl:grid-cols-[minmax(0,1fr)_22rem]"
        >
            <!-- Actividad reciente -->
            <section
                v-if="canSeeAssets"
                class="panel"
                aria-labelledby="actividad"
            >
                <div class="panel-head">
                    <h2 id="actividad" class="panel-title">
                        Actividad reciente
                    </h2>
                    <Link :href="movementsIndex()" class="panel-link">
                        Ver todo
                    </Link>
                </div>

                <ol v-if="recent.length" class="timeline">
                    <li v-for="item in recent" :key="item.id">
                        <component
                            :is="item.asset ? Link : 'div'"
                            :href="
                                item.asset
                                    ? showAsset.url(item.asset.public_id)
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
                                    class="size-4"
                                    stroke-width="1.75"
                                />
                            </span>
                            <span class="min-w-0 flex-1">
                                <span
                                    class="block truncate text-sm font-medium"
                                >
                                    {{ item.asset?.name ?? item.type.label }}
                                </span>
                                <span
                                    class="block truncate text-[13px] text-muted-foreground"
                                >
                                    {{ item.type.label
                                    }}<template v-if="item.asset">
                                        ·
                                        <span class="font-mono text-xs">{{
                                            item.asset.internal_code
                                        }}</span></template
                                    ><template v-if="item.user">
                                        · {{ item.user }}</template
                                    >
                                </span>
                            </span>
                            <time
                                class="shrink-0 text-xs text-ink-3 tabular-nums"
                                :datetime="item.created_at ?? undefined"
                                :title="item.created_at ?? undefined"
                            >
                                {{ timeAgo(item.created_at) }}
                            </time>
                        </component>
                    </li>
                </ol>

                <div
                    v-else
                    class="flex flex-col items-center gap-2 px-6 py-10 text-center"
                >
                    <History class="size-5 text-ink-3" stroke-width="1.75" />
                    <p class="text-sm text-muted-foreground">
                        Aquí verás altas, asignaciones y cambios.
                    </p>
                </div>
            </section>

            <div
                class="flex min-w-0 flex-col gap-5 max-lg:order-first md:gap-6"
            >
                <!-- Atención pendiente (en el celular sólo si hay algo) -->
                <section
                    class="panel"
                    :class="{ 'max-md:hidden': !pending.length }"
                    aria-labelledby="pendiente"
                >
                    <div class="panel-head">
                        <h2 id="pendiente" class="panel-title">Por atender</h2>
                    </div>
                    <ul v-if="pending.length">
                        <li v-for="item in pending" :key="item.key">
                            <Link :href="item.href" class="row">
                                <component
                                    :is="item.icon"
                                    class="size-[18px] shrink-0 text-ink-3"
                                    stroke-width="1.75"
                                />
                                <span class="min-w-0 flex-1 truncate">
                                    {{ item.label }}
                                </span>
                                <span
                                    class="text-sm font-semibold tabular-nums"
                                >
                                    {{ number.format(item.count) }}
                                </span>
                                <ChevronRight
                                    class="size-4 shrink-0 text-ink-3"
                                    stroke-width="1.75"
                                />
                            </Link>
                        </li>
                    </ul>
                    <p
                        v-else
                        class="flex items-center gap-2.5 px-4 py-4 text-sm text-muted-foreground"
                    >
                        <CircleCheck
                            class="size-[18px] shrink-0 text-success"
                            stroke-width="1.75"
                        />
                        Nada pendiente por ahora.
                    </p>
                </section>

                <!-- Accesos (escritorio; en el celular ya están arriba) -->
                <section
                    v-if="quickActions.length"
                    class="panel hidden md:block"
                    aria-labelledby="accesos"
                >
                    <div class="panel-head">
                        <h2 id="accesos" class="panel-title">Accesos</h2>
                        <button
                            type="button"
                            class="panel-link"
                            @click="openPalette"
                        >
                            Buscar
                            <kbd class="ml-1 font-sans text-xs text-ink-3">{{
                                paletteShortcut
                            }}</kbd>
                        </button>
                    </div>
                    <ul>
                        <li
                            v-for="action in quickActions"
                            :key="toUrl(action.href)"
                        >
                            <Link :href="action.href" class="row">
                                <component
                                    :is="action.icon"
                                    class="size-[18px] shrink-0 text-ink-3"
                                    stroke-width="1.75"
                                />
                                <span class="min-w-0 flex-1 truncate">
                                    {{ action.title }}
                                </span>
                                <ChevronRight
                                    class="size-4 shrink-0 text-ink-3"
                                    stroke-width="1.75"
                                />
                            </Link>
                        </li>
                    </ul>
                </section>
            </div>
        </div>
    </div>
</template>

<style scoped>
/* ── Escanear: la única superficie azul de la pantalla ── */
.scan {
    display: flex;
    min-height: 72px;
    align-items: center;
    gap: 14px;
    padding: 12px 14px;
    border-radius: calc(var(--radius) + 4px);
    background: var(--primary);
    color: var(--primary-foreground);
    -webkit-tap-highlight-color: transparent;
    transition: transform var(--dur-micro) var(--ease-out);
}
.scan:active {
    transform: scale(0.985);
}
.scan:focus-visible {
    outline: 2px solid var(--ring);
    outline-offset: 2px;
}
.scan-icon {
    display: grid;
    width: 44px;
    height: 44px;
    flex-shrink: 0;
    place-items: center;
    border-radius: var(--radius);
    background: color-mix(in oklab, var(--primary-foreground) 16%, transparent);
}

/* ── Resumen 2×2 (celular): una tarjeta con divisores de 1px ── */
.summary {
    display: none;
    grid-template-columns: 1fr 1fr;
    gap: 1px;
    overflow: hidden;
    border: 1px solid var(--border);
    border-radius: calc(var(--radius) + 2px);
    background: var(--border);
    box-shadow: var(--shadow-soft);
}
@media (width < 48rem) {
    .summary {
        display: grid;
    }
}
.summary-cell {
    display: block;
    min-width: 0;
    padding: 12px 14px;
    background: var(--card);
    -webkit-tap-highlight-color: transparent;
}
/* Con número impar, la última celda ocupa la fila completa. */
.summary-cell:last-child:nth-child(odd) {
    grid-column: 1 / -1;
}
a.summary-cell:active {
    background: var(--accent);
}
a.summary-cell:focus-visible {
    outline: 2px solid var(--ring);
    outline-offset: -2px;
}

/* ── Paneles ── */
.panel {
    min-width: 0;
    overflow: hidden;
    border: 1px solid var(--border);
    border-radius: calc(var(--radius) + 2px);
    background: var(--card);
    box-shadow: var(--shadow-soft);
}
.panel-head {
    display: flex;
    min-height: 44px;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 0 6px 0 16px;
    border-bottom: 1px solid var(--border);
}
.panel-title {
    font-size: 14px;
    font-weight: 600;
    letter-spacing: -0.01em;
}
.panel-link {
    display: inline-flex;
    min-height: 32px;
    align-items: center;
    padding: 0 10px;
    border-radius: calc(var(--radius) - 2px);
    color: var(--primary);
    font-size: 13px;
    font-weight: 500;
}
.panel-link:focus-visible,
.row:focus-visible,
a.activity:focus-visible {
    outline: 2px solid var(--ring);
    outline-offset: -2px;
}

.row {
    display: flex;
    min-height: 48px;
    align-items: center;
    gap: 12px;
    padding: 0 12px 0 16px;
    font-size: 14px;
}
li + li > .row {
    border-top: 1px solid var(--border);
}
.row:active,
a.activity:active {
    background: var(--accent);
}

/* ── Actividad: línea de tiempo compacta ── */
.timeline {
    padding: 4px 0;
}
.activity {
    position: relative;
    display: flex;
    min-height: 52px;
    align-items: center;
    gap: 12px;
    padding: 6px 16px;
}
.activity-icon {
    position: relative;
    z-index: 1;
    display: grid;
    width: 28px;
    height: 28px;
    flex-shrink: 0;
    place-items: center;
    border: 1px solid var(--border);
    border-radius: 999px;
    background: var(--card);
    color: var(--muted-foreground);
}
/* El hilo que une un movimiento con el siguiente. */
li:not(:last-child) > .activity::before {
    position: absolute;
    top: 50%;
    left: 29.5px;
    width: 1px;
    height: 100%;
    background: var(--border);
    content: '';
}

@media (hover: hover) {
    .panel-link:hover,
    .row:hover,
    a.activity:hover {
        background: var(--accent);
    }
}
</style>
