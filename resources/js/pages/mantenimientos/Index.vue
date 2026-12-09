<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    AlarmClock,
    CalendarClock,
    CalendarDays,
    ChevronLeft,
    ChevronRight,
    CircleCheck,
    List,
    Plus,
    SearchX,
    ShieldAlert,
    ShieldCheck,
    Wrench,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import Combobox from '@/components/Combobox.vue';
import EmptyState from '@/components/EmptyState.vue';
import FilterBar from '@/components/FilterBar.vue';
import HelpTip from '@/components/HelpTip.vue';
import { formatDate, todayIso } from '@/components/mantenimiento/formato';
import MantenimientoList from '@/components/mantenimiento/MantenimientoList.vue';
import MantenimientoSheet from '@/components/mantenimiento/MantenimientoSheet.vue';
import PageHeader from '@/components/PageHeader.vue';
import Pager from '@/components/Pager.vue';
import StatCard from '@/components/StatCard.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { useCan } from '@/composables/useCan';
import { cn } from '@/lib/utils';
import type { Paginated } from '@/types/assets';
import type {
    CalendarioEvento,
    GarantiaResumen,
    Mantenimiento,
    MantenimientoOptions,
} from '@/types/mantenimiento';

const props = defineProps<{
    mantenimientos: Paginated<Mantenimiento>;
    filters: {
        q?: string;
        estado?: string;
        tipo?: string;
        company_id?: string;
        mes: string;
    };
    calendario: { mes: string; eventos: CalendarioEvento[] };
    garantiasPorVencer: {
        public_id: string;
        internal_code: string;
        name: string;
        garantia: GarantiaResumen;
    }[];
    resumen: {
        programados: number;
        vencidos: number;
        en_proceso: number;
        completados_mes: number;
    };
    options: MantenimientoOptions;
    filterOptions: { companies: { id: number; name: string; code: string }[] };
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Mantenimiento', href: '/mantenimientos' }],
    },
});

const { can } = useCan();
const puedeGestionar = computed(() => can('gestionar-mantenimientos'));

const tab = ref<'lista' | 'calendario'>('lista');
const sheetOpen = ref(false);

// Filtros de la lista
const search = ref(props.filters.q ?? '');
const estadoFilter = ref(props.filters.estado ?? 'all');
const tipoFilter = ref(props.filters.tipo ?? 'all');
const companyFilter = ref<string | number | null>(
    props.filters.company_id ?? 'all',
);

const companyOptions = computed(() => [
    { value: 'all', label: 'Todas las empresas' },
    ...props.filterOptions.companies.map((c) => ({
        value: String(c.id),
        label: c.name,
    })),
]);

function filtrosActuales(mes = props.calendario.mes) {
    return {
        q: search.value || undefined,
        estado: estadoFilter.value !== 'all' ? estadoFilter.value : undefined,
        tipo: tipoFilter.value !== 'all' ? tipoFilter.value : undefined,
        company_id:
            companyFilter.value && companyFilter.value !== 'all'
                ? companyFilter.value
                : undefined,
        mes,
    };
}

function applyFilters() {
    router.get('/mantenimientos', filtrosActuales(), {
        preserveState: true,
        replace: true,
    });
}

let searchTimeout: ReturnType<typeof setTimeout> | undefined;

function applySearch(value: string) {
    search.value = value;
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(applyFilters, 300);
}

function clearFilters() {
    search.value = '';
    estadoFilter.value = 'all';
    tipoFilter.value = 'all';
    companyFilter.value = 'all';
    applyFilters();
}

const activeFiltersCount = computed(
    () =>
        [
            estadoFilter.value,
            tipoFilter.value,
            companyFilter.value ?? 'all',
        ].filter((v) => v !== 'all').length,
);

// Calendario
const DIAS = ['Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom'];
const MAX_CHIPS = 3;

function pad(n: number) {
    return String(n).padStart(2, '0');
}

function iso(date: Date) {
    return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`;
}

const mesFecha = computed(() => {
    const [y, m] = props.calendario.mes.split('-').map(Number);

    return new Date(y, m - 1, 1);
});

const tituloMes = computed(() => {
    const texto = new Intl.DateTimeFormat('es-MX', {
        month: 'long',
        year: 'numeric',
    }).format(mesFecha.value);

    return texto.charAt(0).toUpperCase() + texto.slice(1);
});

const eventosPorDia = computed(() => {
    const mapa = new Map<string, CalendarioEvento[]>();

    for (const evento of props.calendario.eventos) {
        const lista = mapa.get(evento.fecha) ?? [];
        lista.push(evento);
        mapa.set(evento.fecha, lista);
    }

    return mapa;
});

const hoy = todayIso();

/** Punto de color del evento: el estado se lee sin teñir toda la fila. */
const puntos: Record<string, string> = {
    green: 'bg-success',
    blue: 'bg-primary',
    red: 'bg-destructive',
    amber: 'bg-warning',
};

function punto(color: string) {
    return puntos[color] ?? 'bg-ink-3';
}

const semanas = computed(() => {
    const primero = mesFecha.value;
    // Lunes = 0
    const offset = (primero.getDay() + 6) % 7;
    const inicio = new Date(
        primero.getFullYear(),
        primero.getMonth(),
        1 - offset,
    );
    const ultimo = new Date(primero.getFullYear(), primero.getMonth() + 1, 0);
    const totalDias = offset + ultimo.getDate();
    const numSemanas = Math.ceil(totalDias / 7);
    const filas: {
        fecha: string;
        dia: number;
        enMes: boolean;
        eventos: CalendarioEvento[];
    }[][] = [];

    for (let s = 0; s < numSemanas; s++) {
        const fila = [];

        for (let d = 0; d < 7; d++) {
            const fecha = new Date(
                inicio.getFullYear(),
                inicio.getMonth(),
                inicio.getDate() + s * 7 + d,
            );
            const clave = iso(fecha);
            fila.push({
                fecha: clave,
                dia: fecha.getDate(),
                enMes: fecha.getMonth() === primero.getMonth(),
                eventos: eventosPorDia.value.get(clave) ?? [],
            });
        }

        filas.push(fila);
    }

    return filas;
});

function irAMes(delta: number | 'hoy') {
    let destino: string;

    if (delta === 'hoy') {
        destino = hoy.slice(0, 7);
    } else {
        const f = new Date(
            mesFecha.value.getFullYear(),
            mesFecha.value.getMonth() + delta,
            1,
        );
        destino = `${f.getFullYear()}-${pad(f.getMonth() + 1)}`;
    }

    router.get('/mantenimientos', filtrosActuales(destino), {
        preserveState: true,
        preserveScroll: true,
        replace: true,
        only: ['calendario', 'filters'],
    });
}

/** Días del mes con eventos, para la agenda del celular. */
const diasConEventos = computed(() =>
    semanas.value
        .flat()
        .filter((celda) => celda.enMes && celda.eventos.length > 0),
);

const diaSemana = new Intl.DateTimeFormat('es-MX', { weekday: 'short' });

function nombreDia(fecha: string) {
    const [y, m, d] = fecha.split('-').map(Number);

    return diaSemana.format(new Date(y, m - 1, d)).replace('.', '');
}

function etiquetaDia(fecha: string, cantidad: number) {
    const base = formatDate(fecha);

    return cantidad
        ? `${base}: ${cantidad} ${cantidad === 1 ? 'evento' : 'eventos'}`
        : base;
}

function diasRestantesTexto(dias: number | null) {
    if (dias === null) {
        return '';
    }

    if (dias === 0) {
        return 'Vence hoy';
    }

    return dias === 1 ? 'Vence mañana' : `Vence en ${dias} días`;
}
</script>

<template>
    <Head title="Mantenimiento" />

    <div class="flex flex-col gap-4 md:gap-5">
        <PageHeader
            title="Mantenimiento"
            :count="mantenimientos.total"
            description="Preventivo, correctivo y garantía"
        >
            <template v-if="puedeGestionar" #actions>
                <Button class="h-11 px-4 md:h-9" @click="sheetOpen = true">
                    <Plus stroke-width="1.75" />
                    Programar
                </Button>
            </template>
        </PageHeader>

        <section
            class="grid grid-cols-2 gap-2.5 md:gap-3 xl:grid-cols-4"
            aria-label="Resumen"
        >
            <StatCard
                title="Programados"
                :value="resumen.programados"
                :icon="CalendarClock"
            />
            <StatCard
                title="Vencidos"
                :value="resumen.vencidos"
                :icon="AlarmClock"
                :tone="resumen.vencidos > 0 ? 'rose' : 'slate'"
            />
            <StatCard
                title="En proceso"
                :value="resumen.en_proceso"
                :icon="Wrench"
            />
            <StatCard
                title="Completados (mes)"
                :value="resumen.completados_mes"
                :icon="CircleCheck"
            />
        </section>

        <Tabs v-model="tab" class="w-full gap-4">
            <TabsList class="h-10 w-full rounded-lg p-1 sm:w-fit">
                <TabsTrigger
                    value="lista"
                    class="h-8 flex-1 gap-2 rounded-md px-4 sm:flex-none"
                >
                    <List class="size-4" />
                    Lista
                </TabsTrigger>
                <TabsTrigger
                    value="calendario"
                    class="h-8 flex-1 gap-2 rounded-md px-4 sm:flex-none"
                >
                    <CalendarDays class="size-4" />
                    Calendario
                </TabsTrigger>
            </TabsList>

            <TabsContent value="lista" class="flex flex-col gap-4">
                <FilterBar
                    :search="search"
                    search-placeholder="Activo, técnico o descripción"
                    :active-filters-count="activeFiltersCount"
                    @update:search="applySearch"
                    @clear="clearFilters"
                >
                    <Select
                        v-model="estadoFilter"
                        @update:model-value="applyFilters"
                    >
                        <SelectTrigger
                            class="h-11! w-full lg:h-9! lg:w-40"
                            aria-label="Estado"
                        >
                            <SelectValue placeholder="Estado" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="all"
                                >Todos los estados</SelectItem
                            >
                            <SelectItem
                                v-for="e in options.estados"
                                :key="e.value"
                                :value="e.value"
                                >{{ e.label }}</SelectItem
                            >
                        </SelectContent>
                    </Select>
                    <Select
                        v-model="tipoFilter"
                        @update:model-value="applyFilters"
                    >
                        <SelectTrigger
                            class="h-11! w-full lg:h-9! lg:w-40"
                            aria-label="Tipo"
                        >
                            <SelectValue placeholder="Tipo" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="all">Todos los tipos</SelectItem>
                            <SelectItem
                                v-for="t in options.tipos"
                                :key="t.value"
                                :value="t.value"
                                >{{ t.label }}</SelectItem
                            >
                        </SelectContent>
                    </Select>
                    <Combobox
                        v-model="companyFilter"
                        :options="companyOptions"
                        placeholder="Empresa"
                        search-placeholder="Buscar empresa..."
                        class="h-11 w-full lg:h-9 lg:w-48"
                        @update:model-value="applyFilters"
                    />
                </FilterBar>

                <EmptyState
                    v-if="mantenimientos.data.length === 0"
                    :icon="search || activeFiltersCount ? SearchX : undefined"
                    :title="
                        search || activeFiltersCount
                            ? 'Nada coincide con los filtros'
                            : 'Sin mantenimientos'
                    "
                >
                    <template
                        v-if="search || activeFiltersCount || puedeGestionar"
                        #action
                    >
                        <Button
                            v-if="search || activeFiltersCount"
                            variant="outline"
                            class="h-11 md:h-9"
                            @click="clearFilters"
                        >
                            Quitar filtros
                        </Button>
                        <Button
                            v-else
                            class="h-11 px-5 md:h-9"
                            @click="sheetOpen = true"
                        >
                            <Plus stroke-width="1.75" />
                            Programar
                        </Button>
                    </template>
                </EmptyState>

                <template v-else>
                    <MantenimientoList
                        :mantenimientos="mantenimientos.data"
                        :options="puedeGestionar ? options : null"
                        show-asset
                    />
                    <Pager :links="mantenimientos.links" />
                </template>
            </TabsContent>

            <TabsContent value="calendario">
                <div
                    class="grid gap-4 xl:grid-cols-[minmax(0,1fr)_20rem] 2xl:grid-cols-[minmax(0,1fr)_24rem]"
                >
                    <section
                        class="overflow-hidden rounded-xl border border-border bg-card shadow-[var(--shadow-soft)]"
                        aria-labelledby="calendario-titulo"
                    >
                        <div
                            class="flex items-center justify-between gap-2 border-b border-border py-1.5 pr-2 pl-4"
                        >
                            <h2
                                id="calendario-titulo"
                                class="flex items-center gap-2 text-sm font-semibold text-foreground"
                            >
                                <CalendarDays
                                    class="size-4 text-ink-3"
                                    stroke-width="1.75"
                                />
                                {{ tituloMes }}
                            </h2>
                            <div class="flex items-center gap-1">
                                <Button
                                    variant="outline"
                                    class="h-10 px-3 md:h-8"
                                    @click="irAMes('hoy')"
                                >
                                    Hoy
                                </Button>
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    class="size-11 md:size-8"
                                    aria-label="Mes anterior"
                                    @click="irAMes(-1)"
                                >
                                    <ChevronLeft stroke-width="1.75" />
                                </Button>
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    class="size-11 md:size-8"
                                    aria-label="Mes siguiente"
                                    @click="irAMes(1)"
                                >
                                    <ChevronRight stroke-width="1.75" />
                                </Button>
                            </div>
                        </div>

                        <!-- Celular: agenda del mes -->
                        <ul
                            v-if="diasConEventos.length"
                            class="divide-y divide-border md:hidden"
                        >
                            <li
                                v-for="celda in diasConEventos"
                                :key="celda.fecha"
                                class="flex gap-3 px-3.5 py-3"
                            >
                                <span
                                    class="grid size-11 shrink-0 place-content-center rounded-md text-center leading-none"
                                    :class="
                                        celda.fecha === hoy
                                            ? 'bg-primary text-primary-foreground'
                                            : 'bg-muted text-foreground'
                                    "
                                >
                                    <span
                                        class="text-base font-semibold tabular-nums"
                                        >{{ celda.dia }}</span
                                    >
                                    <span
                                        class="mt-0.5 text-[11px] font-medium opacity-70"
                                        >{{ nombreDia(celda.fecha) }}</span
                                    >
                                </span>
                                <ul
                                    class="flex min-w-0 flex-1 flex-col gap-1.5"
                                >
                                    <li
                                        v-for="evento in celda.eventos"
                                        :key="evento.id"
                                    >
                                        <Link
                                            :href="
                                                evento.asset_public_id
                                                    ? `/activos/${evento.asset_public_id}`
                                                    : '#'
                                            "
                                            class="flex min-h-11 items-center gap-2.5 rounded-md border border-border px-3 py-2 text-sm font-medium text-foreground transition-colors duration-[var(--dur-micro)] outline-none hover:bg-accent focus-visible:ring-2 focus-visible:ring-ring active:bg-accent"
                                        >
                                            <span
                                                aria-hidden="true"
                                                class="size-1.5 shrink-0 rounded-full"
                                                :class="punto(evento.color)"
                                            />
                                            <ShieldAlert
                                                v-if="
                                                    evento.clase === 'garantia'
                                                "
                                                class="size-4 shrink-0 text-ink-3"
                                                stroke-width="1.75"
                                                aria-label="Garantía"
                                            />
                                            <span class="truncate">{{
                                                evento.titulo
                                            }}</span>
                                        </Link>
                                    </li>
                                </ul>
                            </li>
                        </ul>
                        <p
                            v-else
                            class="flex items-center justify-center gap-2 px-4 py-10 text-sm text-muted-foreground md:hidden"
                        >
                            <CalendarDays class="size-4" />
                            Sin eventos este mes
                        </p>

                        <div
                            role="grid"
                            :aria-label="`Calendario de ${tituloMes}`"
                            class="hidden overflow-x-auto md:block"
                        >
                            <div class="min-w-[42rem]">
                                <div
                                    role="row"
                                    class="grid grid-cols-7 border-b border-border"
                                >
                                    <div
                                        v-for="dia in DIAS"
                                        :key="dia"
                                        role="columnheader"
                                        class="px-2 py-1.5 text-xs font-medium text-muted-foreground"
                                    >
                                        {{ dia }}
                                    </div>
                                </div>
                                <div
                                    v-for="(semana, s) in semanas"
                                    :key="s"
                                    role="row"
                                    class="grid grid-cols-7 border-b border-border last:border-b-0"
                                >
                                    <div
                                        v-for="celda in semana"
                                        :key="celda.fecha"
                                        role="gridcell"
                                        :aria-label="
                                            etiquetaDia(
                                                celda.fecha,
                                                celda.eventos.length,
                                            )
                                        "
                                        :class="
                                            cn(
                                                'min-h-24 border-r border-border p-1.5 last:border-r-0 xl:min-h-28 2xl:min-h-32',
                                                !celda.enMes && 'bg-muted/40',
                                            )
                                        "
                                    >
                                        <span
                                            :class="
                                                cn(
                                                    'inline-flex size-6 items-center justify-center rounded-full text-xs tabular-nums',
                                                    celda.enMes
                                                        ? 'text-foreground'
                                                        : 'text-muted-foreground/60',
                                                    celda.fecha === hoy &&
                                                        'bg-primary font-semibold text-primary-foreground',
                                                )
                                            "
                                            >{{ celda.dia }}</span
                                        >
                                        <ul class="mt-1 space-y-1">
                                            <li
                                                v-for="evento in celda.eventos.slice(
                                                    0,
                                                    MAX_CHIPS,
                                                )"
                                                :key="evento.id"
                                            >
                                                <Link
                                                    :href="
                                                        evento.asset_public_id
                                                            ? `/activos/${evento.asset_public_id}`
                                                            : '#'
                                                    "
                                                    :title="`${evento.titulo}${evento.detalle ? ' — ' + evento.detalle : ''}`"
                                                    class="flex items-center gap-1.5 truncate rounded bg-muted/70 px-1.5 py-0.5 text-[11px] leading-4 font-medium text-foreground transition-colors duration-[var(--dur-micro)] outline-none hover:bg-accent focus-visible:ring-2 focus-visible:ring-ring"
                                                >
                                                    <span
                                                        aria-hidden="true"
                                                        class="size-1.5 shrink-0 rounded-full"
                                                        :class="
                                                            punto(evento.color)
                                                        "
                                                    />
                                                    <ShieldAlert
                                                        v-if="
                                                            evento.clase ===
                                                            'garantia'
                                                        "
                                                        class="size-3 shrink-0 text-ink-3"
                                                        aria-label="Garantía"
                                                    />
                                                    <span class="truncate">{{
                                                        evento.titulo
                                                    }}</span>
                                                </Link>
                                            </li>
                                        </ul>
                                        <p
                                            v-if="
                                                celda.eventos.length > MAX_CHIPS
                                            "
                                            class="mt-1 px-1 text-[11px] text-muted-foreground"
                                        >
                                            +{{
                                                celda.eventos.length - MAX_CHIPS
                                            }}
                                            más
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </section>

                    <aside
                        class="h-fit overflow-hidden rounded-xl border border-border bg-card shadow-[var(--shadow-soft)]"
                        aria-labelledby="garantias-titulo"
                    >
                        <h2
                            id="garantias-titulo"
                            class="flex min-h-11 items-center gap-2 border-b border-border px-4 text-sm font-semibold text-foreground"
                        >
                            <ShieldAlert
                                class="size-4 text-ink-3"
                                stroke-width="1.75"
                            />
                            Garantías por vencer
                            <HelpTip
                                text="Las que vencen en los próximos 60 días."
                            />
                        </h2>
                        <div
                            v-if="garantiasPorVencer.length === 0"
                            class="flex flex-col items-center gap-2 px-4 py-8 text-center text-sm text-muted-foreground"
                        >
                            <ShieldCheck
                                class="size-5 text-ink-3"
                                stroke-width="1.75"
                            />
                            Ninguna por vencer
                        </div>
                        <ul v-else class="divide-y divide-border">
                            <li
                                v-for="g in garantiasPorVencer"
                                :key="g.public_id"
                            >
                                <Link
                                    :href="`/activos/${g.public_id}`"
                                    class="block px-4 py-2.5 transition-colors duration-[var(--dur-micro)] outline-none hover:bg-accent focus-visible:bg-accent"
                                >
                                    <div
                                        class="flex items-center justify-between gap-2"
                                    >
                                        <span
                                            class="font-mono text-xs text-muted-foreground"
                                            >{{ g.internal_code }}</span
                                        >
                                        <StatusBadge
                                            :label="g.garantia.label"
                                            :color="g.garantia.color"
                                        />
                                    </div>
                                    <p
                                        class="mt-0.5 truncate text-sm font-medium text-foreground"
                                    >
                                        {{ g.name }}
                                    </p>
                                    <p
                                        class="text-xs text-muted-foreground tabular-nums"
                                    >
                                        {{
                                            diasRestantesTexto(
                                                g.garantia.dias_restantes,
                                            )
                                        }}
                                        · {{ formatDate(g.garantia.hasta) }}
                                    </p>
                                </Link>
                            </li>
                        </ul>
                    </aside>
                </div>
            </TabsContent>
        </Tabs>
    </div>

    <MantenimientoSheet
        v-if="puedeGestionar"
        v-model:open="sheetOpen"
        :options="options"
    />
</template>
