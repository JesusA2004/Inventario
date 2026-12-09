<script setup lang="ts">
import { Head, Link, router, setLayoutProps, useForm } from '@inertiajs/vue3';
import {
    Ban,
    Boxes,
    CalendarCheck,
    CalendarClock,
    CircleCheck,
    CircleX,
    Download,
    Ellipsis,
    ExternalLink,
    Flag,
    History,
    Hourglass,
    Lock,
    MapPin,
    MapPinned,
    NotebookPen,
    Play,
    Repeat,
    RotateCcw,
    ScanLine,
    Shapes,
    Timer,
    TriangleAlert,
    UserRound,
} from '@lucide/vue';
import type { LucideIcon } from '@lucide/vue';
import { computed, ref } from 'vue';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import EmptyState from '@/components/EmptyState.vue';
import IconTile from '@/components/IconTile.vue';
import InputError from '@/components/InputError.vue';
import PageHeader from '@/components/PageHeader.vue';
import {
    formatDuracion,
    formatFecha,
    formatFechaHora,
    formatHora,
} from '@/components/rondas/format';
import ProgressRing from '@/components/rondas/ProgressRing.vue';
import RondaProgreso from '@/components/rondas/RondaProgreso.vue';
import StatCard from '@/components/StatCard.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import { statusColorClass } from '@/lib/statusColors';
import type { Tone } from '@/lib/tones';
import { cn } from '@/lib/utils';
import type {
    EnumValue,
    RondaActivo,
    RondaDetalle,
    RondaEscaneo,
} from '@/types/rondas';

const props = defineProps<{
    ronda: RondaDetalle;
    activos: RondaActivo[];
    escaneos: RondaEscaneo[];
    totalEscaneos: number;
    serie: Array<{
        id: number;
        folio: string;
        programada_para: string;
        estado: EnumValue;
    }>;
    permisos: { ejecutar: boolean; cancelar: boolean };
}>();

setLayoutProps({
    breadcrumbs: [
        { title: 'Rondas de escaneo', href: '/rondas' },
        { title: props.ronda.folio, href: `/rondas/${props.ronda.id}` },
    ],
});

const abierta = computed(() =>
    ['programada', 'en_curso', 'vencida'].includes(props.ronda.estado.value),
);

const incidencias = computed(
    () =>
        props.activos.filter(
            (a) =>
                a.estado.value === 'con_incidencia' ||
                (a.condicion !== null && a.condicion.value !== 'bueno'),
        ).length,
);

// --- Filtro de la tabla ---------------------------------------------------
const filtro = ref<string>('todos');
const filtros = computed(() => {
    const count = (fn: (a: RondaActivo) => boolean) =>
        props.activos.filter(fn).length;

    return [
        { key: 'todos', label: 'Todos', count: props.activos.length },
        {
            key: 'pendiente',
            label: 'Pendientes',
            count: count((a) => a.estado.value === 'pendiente'),
        },
        {
            key: 'verificado',
            label: 'Verificados',
            count: count((a) => a.estado.value === 'verificado'),
        },
        {
            key: 'no_localizado',
            label: 'No localizados',
            count: count((a) => a.estado.value === 'no_localizado'),
        },
        {
            key: 'con_incidencia',
            label: 'Con incidencia',
            count: count((a) => a.estado.value === 'con_incidencia'),
        },
        {
            key: 'fuera_de_ruta',
            label: 'Fuera de ruta',
            count: count((a) => !a.esperado),
        },
    ].filter((f) => f.key === 'todos' || f.count > 0);
});

const activosFiltrados = computed(() => {
    if (filtro.value === 'todos') {
        return props.activos;
    }

    if (filtro.value === 'fuera_de_ruta') {
        return props.activos.filter((a) => !a.esperado);
    }

    return props.activos.filter((a) => a.estado.value === filtro.value);
});

// --- Acciones -------------------------------------------------------------
const completarOpen = ref(false);
const completando = ref(false);

function iniciar() {
    router.post(`/rondas/${props.ronda.id}/iniciar`);
}

function completar() {
    completando.value = true;
    router.post(
        `/rondas/${props.ronda.id}/completar`,
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                completando.value = false;
                completarOpen.value = false;
            },
        },
    );
}

const cancelarOpen = ref(false);
const cancelForm = useForm({ motivo: '', continuar_serie: true });

function cancelar() {
    cancelForm.post(`/rondas/${props.ronda.id}/cancelar`, {
        preserveScroll: true,
        onSuccess: () => {
            cancelarOpen.value = false;
            cancelForm.reset();
        },
    });
}

// --- Bitácora -------------------------------------------------------------
const resultadoIcon: Record<string, LucideIcon> = {
    verificado: CircleCheck,
    duplicado: RotateCcw,
    fuera_de_ruta: MapPinned,
    no_reconocido: CircleX,
    ronda_cerrada: Lock,
    marcado_no_localizado: Ban,
    marcado_incidencia: TriangleAlert,
};

const toneText: Record<string, string> = {
    green: 'text-p-mint-ink',
    blue: 'text-p-sky-ink',
    red: 'text-p-rose-ink',
    amber: 'text-p-lemon-ink',
    slate: 'text-muted-foreground',
    gray: 'text-muted-foreground',
};

const escaneosPorDia = computed(() => {
    const groups: Array<{ dia: string; items: RondaEscaneo[] }> = [];

    for (const e of props.escaneos) {
        const dia = e.created_at
            ? new Intl.DateTimeFormat('es-MX', {
                  weekday: 'long',
                  day: 'numeric',
                  month: 'long',
              }).format(new Date(e.created_at))
            : '—';
        const last = groups[groups.length - 1];

        if (last && last.dia === dia) {
            last.items.push(e);
        } else {
            groups.push({ dia, items: [e] });
        }
    }

    return groups;
});

const datos = computed<
    Array<{ label: string; value: string; icon: LucideIcon; tone: Tone }>
>(() => [
    {
        label: 'Responsable',
        value: props.ronda.responsable?.name ?? '—',
        icon: UserRound,
        tone: 'peach',
    },
    {
        label: 'Programada',
        value: [
            formatFecha(props.ronda.programada_para),
            props.ronda.hora_inicio_programada,
        ]
            .filter(Boolean)
            .join(' '),
        icon: CalendarClock,
        tone: 'sky',
    },
    {
        label: 'Límite',
        value: props.ronda.fecha_limite
            ? formatFecha(props.ronda.fecha_limite)
            : 'Mismo día',
        icon: CalendarCheck,
        tone: 'lemon',
    },
    {
        label: 'Inicio',
        value: formatFechaHora(props.ronda.iniciada_en),
        icon: Play,
        tone: 'mint',
    },
    {
        label: props.ronda.cancelada_en ? 'Cancelación' : 'Cierre',
        value: formatFechaHora(
            props.ronda.completada_en ?? props.ronda.cancelada_en,
        ),
        icon: props.ronda.cancelada_en ? Ban : Flag,
        tone: props.ronda.cancelada_en ? 'rose' : 'aqua',
    },
    {
        label: 'Duración',
        value: formatDuracion(props.ronda.duracion_min),
        icon: Timer,
        tone: 'lilac',
    },
]);

const lectoresUnicos = computed(
    () => new Set(props.escaneos.map((e) => e.usuario).filter(Boolean)).size,
);
</script>

<template>
    <Head :title="`${ronda.folio} · ${ronda.nombre}`" />

    <div class="flex w-full flex-col gap-6">
        <PageHeader :title="ronda.nombre">
            <template #actions>
                <div class="flex items-center gap-2">
                    <template v-if="permisos.ejecutar">
                        <Button
                            v-if="!ronda.iniciada_en"
                            class="h-11 flex-1 rounded-xl px-5 sm:flex-none"
                            @click="iniciar"
                        >
                            <Play />
                            Iniciar ronda
                        </Button>
                        <Button
                            v-else
                            as-child
                            class="h-11 flex-1 rounded-xl px-5 sm:flex-none"
                        >
                            <Link :href="`/rondas/${ronda.id}/ejecutar`">
                                <ScanLine />
                                Continuar ronda
                            </Link>
                        </Button>
                        <Button
                            variant="outline"
                            class="h-11 rounded-xl"
                            @click="completarOpen = true"
                        >
                            <Flag />
                            Completar
                        </Button>
                    </template>
                    <DropdownMenu>
                        <DropdownMenuTrigger as-child>
                            <Button
                                variant="outline"
                                class="size-11 shrink-0 rounded-xl"
                                aria-label="Más acciones"
                            >
                                <Ellipsis />
                            </Button>
                        </DropdownMenuTrigger>
                        <DropdownMenuContent
                            align="end"
                            class="w-56 rounded-2xl p-1.5"
                        >
                            <DropdownMenuItem as-child>
                                <a
                                    :href="`/rondas/${ronda.id}/pdf`"
                                    target="_blank"
                                    rel="noopener"
                                >
                                    <Download />
                                    Descargar PDF
                                </a>
                            </DropdownMenuItem>
                            <template v-if="permisos.cancelar">
                                <DropdownMenuSeparator />
                                <DropdownMenuItem
                                    variant="destructive"
                                    @click="cancelarOpen = true"
                                >
                                    <Ban />
                                    Cancelar ronda
                                </DropdownMenuItem>
                            </template>
                        </DropdownMenuContent>
                    </DropdownMenu>
                </div>
            </template>
        </PageHeader>

        <!-- Resumen: avance + datos -->
        <section
            class="relative overflow-hidden rounded-2xl border border-border bg-card p-4 shadow-[var(--shadow-soft)] sm:p-6"
        >
            <span
                aria-hidden="true"
                class="pointer-events-none absolute -top-16 -left-16 size-48 rounded-full bg-p-lemon opacity-70 blur-3xl"
            />
            <div
                class="relative flex flex-col items-center gap-6 sm:flex-row sm:items-start"
            >
                <ProgressRing
                    :value="ronda.totales.escaneados"
                    :max="ronda.totales.esperados"
                    :size="128"
                />
                <div class="flex w-full min-w-0 flex-1 flex-col gap-4">
                    <div class="flex flex-wrap items-center gap-2 text-sm">
                        <span
                            class="rounded-full bg-muted px-2.5 py-0.5 font-mono text-xs"
                            >{{ ronda.folio }}</span
                        >
                        <StatusBadge
                            :label="ronda.estado.label"
                            :color="ronda.estado.color"
                        />
                        <StatusBadge
                            v-if="
                                ronda.fuera_de_plazo &&
                                ronda.estado.value !== 'vencida' &&
                                ronda.estado.value !== 'cancelada'
                            "
                            :label="
                                ronda.completada_en
                                    ? 'Completada fuera de plazo'
                                    : 'Fuera de plazo'
                            "
                            color="orange"
                        />
                        <span
                            class="inline-flex min-w-0 items-center gap-1 text-muted-foreground"
                        >
                            <MapPin class="size-4 shrink-0" />
                            <span class="truncate"
                                >{{ ronda.company }} · {{ ronda.branch
                                }}<span v-if="ronda.department">
                                    · {{ ronda.department }}</span
                                ></span
                            >
                        </span>
                    </div>
                    <dl
                        class="grid grid-cols-2 gap-3 text-sm sm:grid-cols-3 2xl:grid-cols-6"
                    >
                        <div
                            v-for="d in datos"
                            :key="d.label"
                            class="flex min-w-0 items-center gap-2.5"
                        >
                            <IconTile :icon="d.icon" :tone="d.tone" size="sm" />
                            <div class="min-w-0">
                                <dt
                                    class="truncate text-xs text-muted-foreground"
                                >
                                    {{ d.label }}
                                </dt>
                                <dd class="truncate font-medium tabular-nums">
                                    {{ d.value }}
                                </dd>
                            </div>
                        </div>
                    </dl>
                    <RondaProgreso :totales="ronda.totales" />
                </div>
            </div>
        </section>

        <!-- Números -->
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-5">
            <StatCard
                title="Esperados"
                :value="ronda.totales.esperados"
                :icon="Boxes"
                tone="sky"
            />
            <StatCard
                title="Localizados"
                :value="ronda.totales.escaneados"
                :hint="`${ronda.totales.porcentaje}%`"
                :icon="CircleCheck"
                tone="mint"
            />
            <StatCard
                :title="abierta ? 'Pendientes' : 'No localizados'"
                :value="
                    abierta
                        ? ronda.totales.pendientes
                        : ronda.totales.no_localizados
                "
                :icon="abierta ? Hourglass : CircleX"
                :tone="
                    !abierta && ronda.totales.no_localizados > 0
                        ? 'rose'
                        : 'slate'
                "
            />
            <StatCard
                title="Fuera de ruta"
                :value="ronda.totales.fuera_de_ruta"
                :icon="MapPinned"
                tone="lilac"
            />
            <StatCard
                title="Incidencias"
                :value="incidencias"
                :icon="TriangleAlert"
                :tone="incidencias > 0 ? 'peach' : 'slate'"
                class="col-span-2 sm:col-span-1"
            />
        </div>

        <!-- Notas -->
        <section
            v-if="
                ronda.notas ||
                ronda.motivo_cancelacion ||
                ronda.alcance_tipos.length ||
                ronda.recurrencia.value !== 'ninguna'
            "
            class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4"
        >
            <div
                v-if="ronda.motivo_cancelacion"
                class="flex gap-3 rounded-2xl border border-border bg-card p-4 text-sm"
            >
                <IconTile :icon="Ban" tone="rose" size="sm" />
                <div class="min-w-0">
                    <p class="text-xs text-muted-foreground">Motivo</p>
                    <p>{{ ronda.motivo_cancelacion }}</p>
                </div>
            </div>
            <div
                v-if="ronda.notas"
                class="flex gap-3 rounded-2xl border border-border bg-card p-4 text-sm sm:col-span-2"
            >
                <IconTile :icon="NotebookPen" tone="peach" size="sm" />
                <div class="min-w-0">
                    <p class="text-xs text-muted-foreground">Instrucciones</p>
                    <p class="whitespace-pre-line">{{ ronda.notas }}</p>
                </div>
            </div>
            <div
                v-if="ronda.alcance_tipos.length"
                class="flex gap-3 rounded-2xl border border-border bg-card p-4 text-sm"
            >
                <IconTile :icon="Shapes" tone="lilac" size="sm" />
                <div class="min-w-0">
                    <p class="text-xs text-muted-foreground">Tipos</p>
                    <p>{{ ronda.alcance_tipos.join(', ') }}</p>
                </div>
            </div>
            <div
                v-if="ronda.recurrencia.value !== 'ninguna'"
                class="flex gap-3 rounded-2xl border border-border bg-card p-4 text-sm"
            >
                <IconTile :icon="Repeat" tone="aqua" size="sm" />
                <div class="min-w-0">
                    <p class="text-xs text-muted-foreground">Repetición</p>
                    <p>{{ ronda.recurrencia.label }}</p>
                </div>
            </div>
        </section>

        <div
            class="grid gap-5 xl:grid-cols-[minmax(0,1fr)_24rem] 2xl:grid-cols-[minmax(0,1fr)_28rem]"
        >
            <!-- Activos -->
            <section
                class="min-w-0 overflow-hidden rounded-2xl border border-border bg-card shadow-[var(--shadow-soft)]"
            >
                <header
                    class="flex flex-wrap items-center gap-1.5 border-b border-border px-4 py-3"
                >
                    <h2 class="mr-2 flex items-center gap-2 font-semibold">
                        <IconTile :icon="Boxes" tone="sky" size="sm" />
                        Activos
                    </h2>
                    <button
                        v-for="f in filtros"
                        :key="f.key"
                        type="button"
                        :aria-pressed="filtro === f.key"
                        :class="
                            cn(
                                'inline-flex h-9 items-center gap-1.5 rounded-full px-3 text-xs transition-colors',
                                filtro === f.key
                                    ? 'bg-p-lemon font-medium text-p-lemon-ink'
                                    : 'text-muted-foreground hover:bg-muted hover:text-foreground',
                            )
                        "
                        @click="filtro = f.key"
                    >
                        {{ f.label }}
                        <span class="font-semibold tabular-nums">{{
                            f.count
                        }}</span>
                    </button>
                </header>

                <div v-if="activosFiltrados.length === 0" class="p-4">
                    <EmptyState
                        :icon="Boxes"
                        :title="
                            activos.length === 0
                                ? 'Sin activos en su alcance'
                                : 'Nada en este filtro'
                        "
                    />
                </div>
                <template v-else>
                    <!-- Celular: tarjetas -->
                    <ul class="divide-y divide-border md:hidden">
                        <li
                            v-for="a in activosFiltrados"
                            :key="a.id"
                            class="flex flex-col gap-2 px-4 py-3"
                        >
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <Link
                                        v-if="a.asset"
                                        :href="`/activos/${a.asset.public_id}`"
                                        class="font-mono text-xs hover:underline"
                                        >{{ a.asset.internal_code }}</Link
                                    >
                                    <p class="truncate font-medium">
                                        {{ a.asset?.name }}
                                    </p>
                                </div>
                                <StatusBadge
                                    :label="a.estado.label"
                                    :color="a.estado.color"
                                />
                            </div>
                            <div
                                class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-muted-foreground"
                            >
                                <span class="inline-flex items-center gap-1">
                                    <MapPin class="size-3.5" />
                                    {{ a.asset?.area ?? 'Sin área' }}
                                </span>
                                <span
                                    v-if="a.escaneado_por"
                                    class="inline-flex items-center gap-1"
                                >
                                    <UserRound class="size-3.5" />
                                    {{ a.escaneado_por }}
                                </span>
                                <span
                                    v-if="a.condicion"
                                    :class="toneText[a.condicion.color]"
                                    >{{ a.condicion.label }}</span
                                >
                                <a
                                    v-if="a.maps_url"
                                    :href="a.maps_url"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="inline-flex min-h-11 items-center gap-1 text-primary"
                                >
                                    <MapPinned class="size-3.5" />
                                    Mapa
                                </a>
                            </div>
                            <p
                                v-if="a.comentario"
                                class="text-xs text-foreground/80"
                            >
                                “{{ a.comentario }}”
                            </p>
                        </li>
                    </ul>
                    <div class="hidden overflow-x-auto md:block">
                        <table class="w-full text-sm">
                            <thead>
                                <tr
                                    class="border-b border-border text-left text-xs text-muted-foreground"
                                >
                                    <th class="px-4 py-2.5 font-medium">
                                        Activo
                                    </th>
                                    <th class="px-3 py-2 font-medium">
                                        Estado
                                    </th>
                                    <th
                                        class="hidden px-3 py-2 font-medium md:table-cell"
                                    >
                                        Condición
                                    </th>
                                    <th class="px-3 py-2 font-medium">
                                        Registrado por
                                    </th>
                                    <th
                                        class="hidden px-3 py-2 font-medium sm:table-cell"
                                    >
                                        Ubicación
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-border">
                                <tr
                                    v-for="a in activosFiltrados"
                                    :key="a.id"
                                    class="align-top transition-colors hover:bg-p-lemon/40"
                                >
                                    <td class="max-w-80 px-3 py-2">
                                        <Link
                                            v-if="a.asset"
                                            :href="`/activos/${a.asset.public_id}`"
                                            class="font-mono text-xs hover:underline"
                                            >{{ a.asset.internal_code }}</Link
                                        >
                                        <p class="truncate">
                                            {{ a.asset?.name }}
                                        </p>
                                        <p
                                            class="truncate text-xs text-muted-foreground"
                                        >
                                            {{ a.asset?.area ?? 'Sin área'
                                            }}<span
                                                v-if="
                                                    !a.esperado &&
                                                    a.asset?.sucursal
                                                "
                                            >
                                                · asignado a
                                                {{ a.asset.sucursal }}</span
                                            >
                                        </p>
                                        <p
                                            v-if="a.comentario"
                                            class="mt-1 text-xs text-foreground/80"
                                        >
                                            “{{ a.comentario }}”
                                        </p>
                                    </td>
                                    <td class="px-3 py-2">
                                        <StatusBadge
                                            :label="a.estado.label"
                                            :color="a.estado.color"
                                        />
                                    </td>
                                    <td class="hidden px-3 py-2 md:table-cell">
                                        <span
                                            v-if="a.condicion"
                                            :class="toneText[a.condicion.color]"
                                            >{{ a.condicion.label }}</span
                                        >
                                        <span
                                            v-else
                                            class="text-muted-foreground"
                                            >—</span
                                        >
                                    </td>
                                    <td class="px-3 py-2 whitespace-nowrap">
                                        <template v-if="a.escaneado_por">
                                            <p>{{ a.escaneado_por }}</p>
                                            <p
                                                class="text-xs text-muted-foreground tabular-nums"
                                            >
                                                {{
                                                    formatFechaHora(
                                                        a.escaneado_en,
                                                    )
                                                }}
                                            </p>
                                        </template>
                                        <span
                                            v-else
                                            class="text-muted-foreground"
                                            >—</span
                                        >
                                    </td>
                                    <td
                                        class="hidden px-3 py-2 whitespace-nowrap sm:table-cell"
                                    >
                                        <a
                                            v-if="a.maps_url"
                                            :href="a.maps_url"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="inline-flex items-center gap-1 text-xs text-primary hover:underline"
                                        >
                                            Ver en mapa
                                            <ExternalLink class="size-3" />
                                            <span class="sr-only"
                                                >(abre Google Maps)</span
                                            >
                                        </a>
                                        <span
                                            v-if="a.precision_m"
                                            class="block text-xs text-muted-foreground"
                                            >±{{
                                                Math.round(a.precision_m)
                                            }}
                                            m</span
                                        >
                                        <span
                                            v-if="!a.maps_url"
                                            class="text-muted-foreground"
                                            >—</span
                                        >
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </template>
            </section>

            <!-- Bitácora -->
            <section
                class="min-w-0 overflow-hidden rounded-2xl border border-border bg-card shadow-[var(--shadow-soft)]"
                aria-labelledby="bitacora"
            >
                <header
                    class="flex items-center gap-2.5 border-b border-border px-4 py-3"
                >
                    <IconTile :icon="History" tone="lilac" size="sm" />
                    <div class="min-w-0">
                        <h2 id="bitacora" class="font-semibold">Lecturas</h2>
                        <p class="truncate text-xs text-muted-foreground">
                            {{ totalEscaneos }}
                            {{ totalEscaneos === 1 ? 'registro' : 'registros' }}
                            <span v-if="lectoresUnicos > 0">
                                · {{ lectoresUnicos }}
                                {{
                                    lectoresUnicos === 1
                                        ? 'persona'
                                        : 'personas'
                                }}</span
                            >
                            <span v-if="totalEscaneos > escaneos.length">
                                · últimas {{ escaneos.length }}</span
                            >
                        </p>
                    </div>
                </header>
                <div v-if="escaneos.length === 0" class="p-4">
                    <EmptyState
                        :icon="History"
                        tone="lilac"
                        title="Sin lecturas todavía"
                    />
                </div>
                <div v-else class="max-h-[44rem] overflow-y-auto">
                    <div v-for="g in escaneosPorDia" :key="g.dia">
                        <p
                            class="sticky top-0 z-10 border-b border-border bg-muted/80 px-3 py-1 text-xs font-medium text-muted-foreground backdrop-blur first-letter:uppercase"
                        >
                            {{ g.dia }}
                        </p>
                        <ol class="relative px-3 py-2">
                            <li
                                v-for="e in g.items"
                                :key="e.id"
                                class="relative flex gap-3 pb-3 last:pb-1"
                            >
                                <span
                                    class="w-14 shrink-0 pt-0.5 font-mono text-[11px] text-muted-foreground tabular-nums"
                                    >{{ formatHora(e.created_at, true) }}</span
                                >
                                <span
                                    :class="
                                        cn(
                                            'grid size-7 shrink-0 place-items-center rounded-lg',
                                            statusColorClass(e.resultado.color),
                                        )
                                    "
                                    aria-hidden="true"
                                >
                                    <component
                                        :is="
                                            resultadoIcon[e.resultado.value] ??
                                            CircleCheck
                                        "
                                        class="size-4"
                                    />
                                </span>
                                <div class="min-w-0 flex-1 text-sm">
                                    <p class="leading-tight">
                                        <span class="font-medium">{{
                                            e.usuario ?? 'Usuario eliminado'
                                        }}</span>
                                        <span
                                            :class="
                                                cn(
                                                    'ml-1 text-xs',
                                                    toneText[e.resultado.color],
                                                )
                                            "
                                            >{{
                                                e.resultado.label.toLowerCase()
                                            }}</span
                                        >
                                    </p>
                                    <p v-if="e.asset" class="truncate text-xs">
                                        <Link
                                            :href="`/activos/${e.asset.public_id}`"
                                            class="font-mono hover:underline"
                                            >{{ e.asset.internal_code }}</Link
                                        >
                                        <span class="text-muted-foreground">
                                            · {{ e.asset.name }}</span
                                        >
                                    </p>
                                    <p
                                        v-else-if="e.valor_leido"
                                        class="truncate font-mono text-xs text-muted-foreground"
                                        :title="e.valor_leido"
                                    >
                                        {{ e.valor_leido }}
                                    </p>
                                    <p
                                        class="text-[11px] text-muted-foreground"
                                    >
                                        {{
                                            e.origen === 'manual'
                                                ? 'Manual'
                                                : 'Cámara'
                                        }}
                                        <template v-if="e.maps_url">
                                            ·
                                            <a
                                                :href="e.maps_url"
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                class="text-primary hover:underline"
                                                >mapa</a
                                            >
                                        </template>
                                    </p>
                                </div>
                            </li>
                        </ol>
                    </div>
                </div>
            </section>
        </div>

        <!-- Serie -->
        <section
            v-if="serie.length > 1"
            class="rounded-2xl border border-border bg-card shadow-[var(--shadow-soft)]"
        >
            <h2
                class="flex items-center gap-2.5 border-b border-border px-4 py-3 font-semibold"
            >
                <IconTile :icon="Repeat" tone="aqua" size="sm" />
                Serie
                <span class="text-sm font-normal text-muted-foreground">{{
                    ronda.recurrencia.label.toLowerCase()
                }}</span>
            </h2>
            <ul class="flex flex-wrap gap-2 p-4">
                <li v-for="s in serie" :key="s.id">
                    <Link
                        :href="`/rondas/${s.id}`"
                        :aria-current="s.id === ronda.id ? 'page' : undefined"
                        :class="
                            cn(
                                'lift inline-flex min-h-11 items-center gap-2 rounded-xl border bg-background px-3 py-1.5 text-xs',
                                s.id === ronda.id
                                    ? 'border-primary bg-p-lemon/50'
                                    : 'border-border',
                            )
                        "
                    >
                        <span class="font-mono">{{ s.folio }}</span>
                        <span class="text-muted-foreground tabular-nums">{{
                            formatFecha(s.programada_para)
                        }}</span>
                        <StatusBadge
                            :label="s.estado.label"
                            :color="s.estado.color"
                        />
                    </Link>
                </li>
            </ul>
        </section>
    </div>

    <ConfirmDialog
        v-model:open="completarOpen"
        title="¿Completar la ronda?"
        :description="`Los ${ronda.totales.pendientes} activos pendientes quedarán como no localizados y ya no se podrán registrar lecturas.${ronda.recurrencia.value !== 'ninguna' ? ' Se programará la siguiente ronda de la serie.' : ''}`"
        confirm-text="Completar ronda"
        :loading="completando"
        @confirm="completar"
    />

    <Dialog v-model:open="cancelarOpen">
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>Cancelar {{ ronda.folio }}</DialogTitle>
                <DialogDescription>
                    La ronda se cierra sin marcar activos como no localizados.
                    Las lecturas registradas se conservan.
                </DialogDescription>
            </DialogHeader>
            <form class="space-y-3" @submit.prevent="cancelar">
                <div class="grid gap-2">
                    <Label for="motivo">Motivo</Label>
                    <Textarea
                        id="motivo"
                        v-model="cancelForm.motivo"
                        rows="3"
                        maxlength="500"
                        placeholder="Ejemplo: sucursal cerrada por remodelación"
                    />
                    <InputError :message="cancelForm.errors.motivo" />
                </div>
                <label
                    v-if="ronda.recurrencia.value !== 'ninguna'"
                    class="flex items-start gap-2 text-sm"
                >
                    <Checkbox
                        :model-value="cancelForm.continuar_serie"
                        class="mt-0.5"
                        @update:model-value="
                            (v) => (cancelForm.continuar_serie = v === true)
                        "
                    />
                    <span
                        >Programar la siguiente ronda de la serie
                        <span class="block text-xs text-muted-foreground"
                            >Desmárcalo para detener la repetición.</span
                        ></span
                    >
                </label>
                <DialogFooter class="gap-2">
                    <Button
                        type="button"
                        variant="outline"
                        @click="cancelarOpen = false"
                        >Volver</Button
                    >
                    <Button
                        type="submit"
                        variant="destructive"
                        :disabled="
                            cancelForm.processing ||
                            cancelForm.motivo.trim().length < 3
                        "
                    >
                        <Spinner v-if="cancelForm.processing" />
                        Cancelar ronda
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
