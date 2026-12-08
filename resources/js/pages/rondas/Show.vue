<script setup lang="ts">
import { Head, Link, router, setLayoutProps, useForm } from '@inertiajs/vue3';
import {
    Ban,
    CircleCheck,
    CircleX,
    Download,
    ExternalLink,
    Flag,
    Lock,
    MapPinned,
    Play,
    RotateCcw,
    ScanLine,
    TriangleAlert,
} from '@lucide/vue';
import type { LucideIcon } from '@lucide/vue';
import { computed, ref } from 'vue';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import InputError from '@/components/InputError.vue';
import PageHeader from '@/components/PageHeader.vue';
import {
    formatDuracion,
    formatFecha,
    formatFechaHora,
    formatHora,
} from '@/components/rondas/format';
import RondaProgreso from '@/components/rondas/RondaProgreso.vue';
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
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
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
    green: 'text-emerald-700 dark:text-emerald-400',
    blue: 'text-sky-700 dark:text-sky-400',
    red: 'text-red-700 dark:text-red-400',
    amber: 'text-amber-700 dark:text-amber-400',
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

const lectoresUnicos = computed(
    () => new Set(props.escaneos.map((e) => e.usuario).filter(Boolean)).size,
);
</script>

<template>
    <Head :title="`${ronda.folio} · ${ronda.nombre}`" />

    <div class="flex flex-col gap-5">
        <PageHeader :title="ronda.nombre">
            <template #actions>
                <template v-if="permisos.ejecutar">
                    <Button v-if="!ronda.iniciada_en" @click="iniciar">
                        <Play />
                        Iniciar ronda
                    </Button>
                    <Button v-else as-child>
                        <Link :href="`/rondas/${ronda.id}/ejecutar`">
                            <ScanLine />
                            Continuar ronda
                        </Link>
                    </Button>
                    <Button variant="outline" @click="completarOpen = true">
                        <Flag />
                        Completar ronda
                    </Button>
                </template>
                <Button variant="outline" as-child>
                    <a
                        :href="`/rondas/${ronda.id}/pdf`"
                        target="_blank"
                        rel="noopener"
                    >
                        <Download />
                        Descargar PDF
                    </a>
                </Button>
                <Button
                    v-if="permisos.cancelar"
                    variant="ghost"
                    class="text-destructive hover:text-destructive"
                    @click="cancelarOpen = true"
                >
                    <Ban />
                    Cancelar ronda
                </Button>
            </template>
        </PageHeader>

        <!-- Encabezado de datos -->
        <section class="rounded-lg border border-border bg-card">
            <div
                class="flex flex-wrap items-center gap-x-3 gap-y-1 border-b border-border px-4 py-2.5 text-sm"
            >
                <span class="font-mono text-xs">{{ ronda.folio }}</span>
                <StatusBadge
                    :label="ronda.estado.label"
                    :color="ronda.estado.color"
                />
                <span
                    v-if="
                        ronda.fuera_de_plazo &&
                        ronda.estado.value !== 'vencida' &&
                        ronda.estado.value !== 'cancelada'
                    "
                    class="text-xs text-amber-700 dark:text-amber-400"
                    >{{
                        ronda.completada_en
                            ? 'Completada fuera de plazo'
                            : 'Fuera de plazo'
                    }}</span
                >
                <span class="text-muted-foreground">
                    {{ ronda.company }} · {{ ronda.branch
                    }}<span v-if="ronda.department">
                        · {{ ronda.department }}</span
                    >
                </span>
            </div>
            <dl
                class="grid grid-cols-2 gap-x-6 gap-y-3 px-4 py-3 text-sm sm:grid-cols-3 lg:grid-cols-6"
            >
                <div>
                    <dt class="text-xs text-muted-foreground">Responsable</dt>
                    <dd class="truncate font-medium">
                        {{ ronda.responsable?.name ?? '—' }}
                    </dd>
                </div>
                <div>
                    <dt class="text-xs text-muted-foreground">Programada</dt>
                    <dd class="font-medium tabular-nums">
                        {{ formatFecha(ronda.programada_para) }}
                        <span v-if="ronda.hora_inicio_programada">{{
                            ronda.hora_inicio_programada
                        }}</span>
                    </dd>
                </div>
                <div>
                    <dt class="text-xs text-muted-foreground">Fecha límite</dt>
                    <dd class="font-medium tabular-nums">
                        {{
                            ronda.fecha_limite
                                ? formatFecha(ronda.fecha_limite)
                                : 'Mismo día'
                        }}
                    </dd>
                </div>
                <div>
                    <dt class="text-xs text-muted-foreground">Inicio</dt>
                    <dd class="font-medium tabular-nums">
                        {{ formatFechaHora(ronda.iniciada_en) }}
                    </dd>
                </div>
                <div>
                    <dt class="text-xs text-muted-foreground">
                        {{ ronda.cancelada_en ? 'Cancelación' : 'Cierre' }}
                    </dt>
                    <dd class="font-medium tabular-nums">
                        {{
                            formatFechaHora(
                                ronda.completada_en ?? ronda.cancelada_en,
                            )
                        }}
                    </dd>
                </div>
                <div>
                    <dt class="text-xs text-muted-foreground">Duración</dt>
                    <dd class="font-medium tabular-nums">
                        {{ formatDuracion(ronda.duracion_min) }}
                    </dd>
                </div>
            </dl>

            <!-- KPIs -->
            <dl
                class="grid grid-cols-2 border-t border-border sm:grid-cols-5 [&>div]:border-border [&>div]:px-4 [&>div]:py-3 sm:[&>div:not(:last-child)]:border-r max-sm:[&>div:not(:nth-last-child(-n+1))]:border-b max-sm:[&>div:nth-child(odd)]:border-r"
            >
                <div>
                    <dt class="text-xs text-muted-foreground">Esperados</dt>
                    <dd class="text-xl font-semibold tabular-nums">
                        {{ ronda.totales.esperados }}
                    </dd>
                </div>
                <div>
                    <dt class="text-xs text-muted-foreground">Localizados</dt>
                    <dd class="text-xl font-semibold tabular-nums">
                        {{ ronda.totales.escaneados }}
                        <span class="text-sm font-normal text-muted-foreground"
                            >{{ ronda.totales.porcentaje }}%</span
                        >
                    </dd>
                </div>
                <div>
                    <dt class="text-xs text-muted-foreground">
                        {{ abierta ? 'Pendientes' : 'No localizados' }}
                    </dt>
                    <dd
                        :class="
                            cn(
                                'text-xl font-semibold tabular-nums',
                                !abierta &&
                                    ronda.totales.no_localizados > 0 &&
                                    'text-red-700 dark:text-red-400',
                            )
                        "
                    >
                        {{
                            abierta
                                ? ronda.totales.pendientes
                                : ronda.totales.no_localizados
                        }}
                    </dd>
                </div>
                <div>
                    <dt class="text-xs text-muted-foreground">Fuera de ruta</dt>
                    <dd class="text-xl font-semibold tabular-nums">
                        {{ ronda.totales.fuera_de_ruta }}
                    </dd>
                </div>
                <div>
                    <dt class="text-xs text-muted-foreground">Incidencias</dt>
                    <dd
                        :class="
                            cn(
                                'text-xl font-semibold tabular-nums',
                                incidencias > 0 &&
                                    'text-amber-700 dark:text-amber-400',
                            )
                        "
                    >
                        {{ incidencias }}
                    </dd>
                </div>
            </dl>
            <div class="border-t border-border px-4 py-3">
                <RondaProgreso :totales="ronda.totales" />
            </div>

            <div
                v-if="
                    ronda.notas ||
                    ronda.motivo_cancelacion ||
                    ronda.alcance_tipos.length ||
                    ronda.recurrencia.value !== 'ninguna'
                "
                class="space-y-1 border-t border-border px-4 py-3 text-sm"
            >
                <p v-if="ronda.motivo_cancelacion">
                    <span class="text-muted-foreground"
                        >Motivo de cancelación:</span
                    >
                    {{ ronda.motivo_cancelacion }}
                </p>
                <p v-if="ronda.notas" class="whitespace-pre-line">
                    <span class="text-muted-foreground">Instrucciones:</span>
                    {{ ronda.notas }}
                </p>
                <p v-if="ronda.alcance_tipos.length">
                    <span class="text-muted-foreground">Tipos incluidos:</span>
                    {{ ronda.alcance_tipos.join(', ') }}
                </p>
                <p v-if="ronda.recurrencia.value !== 'ninguna'">
                    <span class="text-muted-foreground">Repetición:</span>
                    {{ ronda.recurrencia.label }}
                </p>
            </div>
        </section>

        <div class="grid gap-5 xl:grid-cols-[minmax(0,1fr)_24rem]">
            <!-- Activos -->
            <section class="min-w-0 rounded-lg border border-border bg-card">
                <header
                    class="flex flex-wrap items-center gap-1.5 border-b border-border px-3 py-2"
                >
                    <h2 class="mr-2 text-sm font-semibold">Activos</h2>
                    <button
                        v-for="f in filtros"
                        :key="f.key"
                        type="button"
                        :aria-pressed="filtro === f.key"
                        :class="
                            cn(
                                'inline-flex h-7 items-center gap-1 rounded-md px-2 text-xs',
                                filtro === f.key
                                    ? 'bg-accent font-medium text-accent-foreground'
                                    : 'text-muted-foreground hover:text-foreground',
                            )
                        "
                        @click="filtro = f.key"
                    >
                        {{ f.label }}
                        <span class="tabular-nums">{{ f.count }}</span>
                    </button>
                </header>

                <p
                    v-if="activosFiltrados.length === 0"
                    class="p-8 text-center text-sm text-muted-foreground"
                >
                    {{
                        activos.length === 0
                            ? 'Esta ronda no tiene activos en su alcance.'
                            : 'Ningún activo en este filtro.'
                    }}
                </p>
                <div v-else class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr
                                class="border-b border-border text-left text-xs text-muted-foreground"
                            >
                                <th class="px-3 py-2 font-medium">Activo</th>
                                <th class="px-3 py-2 font-medium">Estado</th>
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
                                class="align-top"
                            >
                                <td class="max-w-80 px-3 py-2">
                                    <Link
                                        v-if="a.asset"
                                        :href="`/activos/${a.asset.public_id}`"
                                        class="font-mono text-xs hover:underline"
                                        >{{ a.asset.internal_code }}</Link
                                    >
                                    <p class="truncate">{{ a.asset?.name }}</p>
                                    <p
                                        class="truncate text-xs text-muted-foreground"
                                    >
                                        {{ a.asset?.area ?? 'Sin área'
                                        }}<span
                                            v-if="
                                                !a.esperado && a.asset?.sucursal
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
                                    <span v-else class="text-muted-foreground"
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
                                                formatFechaHora(a.escaneado_en)
                                            }}
                                        </p>
                                    </template>
                                    <span v-else class="text-muted-foreground"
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
            </section>

            <!-- Bitácora -->
            <section
                class="min-w-0 rounded-lg border border-border bg-card"
                aria-labelledby="bitacora"
            >
                <header class="border-b border-border px-3 py-2">
                    <h2 id="bitacora" class="text-sm font-semibold">
                        Bitácora de lecturas
                    </h2>
                    <p class="text-xs text-muted-foreground">
                        {{ totalEscaneos }}
                        {{ totalEscaneos === 1 ? 'registro' : 'registros' }}
                        <span v-if="lectoresUnicos > 0">
                            · {{ lectoresUnicos }}
                            {{
                                lectoresUnicos === 1 ? 'persona' : 'personas'
                            }}</span
                        >
                        <span v-if="totalEscaneos > escaneos.length">
                            · se muestran los {{ escaneos.length }} más
                            recientes</span
                        >
                    </p>
                </header>
                <p
                    v-if="escaneos.length === 0"
                    class="p-8 text-center text-sm text-muted-foreground"
                >
                    Todavía no hay lecturas. Aquí aparecerá quién escaneó cada
                    activo y a qué hora.
                </p>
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
                                <component
                                    :is="
                                        resultadoIcon[e.resultado.value] ??
                                        CircleCheck
                                    "
                                    :class="
                                        cn(
                                            'mt-0.5 size-4 shrink-0',
                                            toneText[e.resultado.color],
                                        )
                                    "
                                    aria-hidden="true"
                                />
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
            class="rounded-lg border border-border bg-card"
        >
            <h2 class="border-b border-border px-3 py-2 text-sm font-semibold">
                Serie ({{ ronda.recurrencia.label.toLowerCase() }})
            </h2>
            <ul class="flex flex-wrap gap-1.5 p-3">
                <li v-for="s in serie" :key="s.id">
                    <Link
                        :href="`/rondas/${s.id}`"
                        :aria-current="s.id === ronda.id ? 'page' : undefined"
                        :class="
                            cn(
                                'inline-flex items-center gap-2 rounded-md border px-2 py-1 text-xs hover:bg-accent/50',
                                s.id === ronda.id
                                    ? 'border-primary'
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
