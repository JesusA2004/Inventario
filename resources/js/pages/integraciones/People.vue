<script setup lang="ts">
import type { RequestPayload } from '@inertiajs/core';
import { Head, Link, router } from '@inertiajs/vue3';
import {
    ArrowDownToLine,
    ArrowLeftRight,
    ArrowUpFromLine,
    BellRing,
    Boxes,
    CheckCircle2,
    CircleAlert,
    CircleDashed,
    Clock,
    Info,
    Landmark,
    MapPin,
    PackageCheck,
    PlugZap,
    RefreshCw,
    RotateCcw,
    Send,
    Settings2,
    ShieldCheck,
    Terminal,
    TriangleAlert,
    Undo2,
    UsersRound,
} from '@lucide/vue';
import type { LucideIcon } from '@lucide/vue';
import { computed, ref } from 'vue';
import EmptyState from '@/components/EmptyState.vue';
import IconTile from '@/components/IconTile.vue';
import PageHeader from '@/components/PageHeader.vue';
import Pager from '@/components/Pager.vue';
import PersonAvatar from '@/components/PersonAvatar.vue';
import StatCard from '@/components/StatCard.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetFooter,
    SheetHeader,
    SheetTitle,
} from '@/components/ui/sheet';
import { Switch } from '@/components/ui/switch';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { Textarea } from '@/components/ui/textarea';
import { useCan } from '@/composables/useCan';
import type { Tone } from '@/lib/tones';
import type { Paginated } from '@/types/assets';

type Verificacion = { nombre: string; ok: boolean; detalle: string };
type Evento = {
    id: number;
    id_evento: string;
    tipo: string;
    estado: string;
    resultado: string | null;
    intentos: number;
    ultimo_error: string | null;
    ocurrido_en: string | null;
    enviado_en: string | null;
    proximo_intento_en: string | null;
    colaborador: number | null;
    asset: { public_id: string; code: string; name: string } | null;
};
type Sincronizacion = {
    id: number;
    tipo: string;
    origen: string;
    estado: string;
    resumen: Record<string, number>;
    avisos: string[];
    error: string | null;
    usuario: string | null;
    iniciada_en: string | null;
    duracion_s: number | null;
};
type ActivoDevuelto = {
    asset_id: number;
    public_id: string;
    codigo: string;
    nombre: string;
    serie: string | null;
};
type Devolucion = {
    id: number;
    folio: string | null;
    estado: 'pendiente' | 'recibida' | 'con_faltantes';
    origen: string;
    fecha_baja: string | null;
    detectada_en: string | null;
    recibida_en: string | null;
    receptor: string | null;
    responsable: {
        id: number;
        nombre: string;
        numero_empleado: string | null;
        puesto: string | null;
        sucursal: string | null;
    } | null;
    activos: ActivoDevuelto[];
    prestamos: { codigo: string | null; nombre: string | null }[];
    recepcion: Record<
        string,
        { recibido: boolean; condicion: string | null; nota: string | null }
    >;
    notas: string | null;
};

const props = defineProps<{
    config: {
        activa: boolean;
        api_url: string | null;
        token: boolean;
        webhook: boolean;
        webhook_url: string;
        crear_catalogos: boolean;
    };
    ultimaPrueba: {
        ok: boolean;
        verificaciones: Verificacion[];
        en: string;
    } | null;
    marcaIncremental: string | null;
    conteos: Record<string, number>;
    filtroEventos: string;
    eventos: Paginated<Evento>;
    nombresColaboradores: Record<string, string>;
    sincronizaciones: Sincronizacion[];
    devoluciones: Devolucion[];
    webhooks: {
        id: number;
        evento: string;
        colaborador_id: number | null;
        estado: string;
        error: string | null;
        created_at: string;
    }[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Integración People', href: '/integraciones/people' },
        ],
    },
});

const { can } = useCan();
const puedeGestionar = computed(() => can('gestionar-integraciones'));
const ocupado = ref<string | null>(null);

function accion(url: string, clave: string, data: RequestPayload = {}) {
    ocupado.value = clave;
    router.post(url, data, {
        preserveScroll: true,
        onFinish: () => (ocupado.value = null),
    });
}

const fecha = new Intl.DateTimeFormat('es-MX', {
    dateStyle: 'medium',
    timeStyle: 'short',
});
const soloFecha = new Intl.DateTimeFormat('es-MX', { dateStyle: 'medium' });
function f(valor: string | null): string {
    return valor ? fecha.format(new Date(valor)) : '—';
}
function d(valor: string | null): string {
    return valor ? soloFecha.format(new Date(`${valor}T12:00:00`)) : '—';
}

const estadoConexion = computed<'ok' | 'error' | 'pendiente' | 'apagada'>(
    () => {
        if (!props.config.activa) {
            return 'apagada';
        }

        if (!props.ultimaPrueba) {
            return 'pendiente';
        }

        return props.ultimaPrueba.ok ? 'ok' : 'error';
    },
);

const textoConexion = {
    ok: 'Conectado',
    error: 'Con problemas',
    pendiente: 'Sin verificar',
    apagada: 'Desactivada',
};

const tonoConexion = computed<Tone>(
    () =>
        ({ ok: 'mint', error: 'rose', pendiente: 'lemon', apagada: 'slate' })[
            estadoConexion.value
        ] as Tone,
);
const colorConexion = computed(
    () =>
        ({ ok: 'green', error: 'red', pendiente: 'amber', apagada: 'gray' })[
            estadoConexion.value
        ],
);

function estadoEvento(e: Evento): string {
    if (e.resultado) {
        return resultadoEvento[e.resultado] ?? e.resultado;
    }

    return e.estado === 'pendiente' ? 'En cola' : e.estado;
}

function colorEvento(e: Evento): string {
    return (
        {
            enviado: 'green',
            error: 'red',
            descartado: 'gray',
            pendiente: 'blue',
        }[e.estado] ?? 'gray'
    );
}

function colaborador(e: Evento): string {
    return e.colaborador
        ? (props.nombresColaboradores[e.colaborador] ??
              `People #${e.colaborador}`)
        : '—';
}

function reintentar(e: Evento) {
    accion(`/integraciones/people/eventos/${e.id}/reintentar`, 'retry');
}

function descartar(e: Evento) {
    accion(`/integraciones/people/eventos/${e.id}/descartar`, 'discard');
}

const iconoSync: Record<string, LucideIcon> = {
    exitosa: CheckCircle2,
    con_avisos: TriangleAlert,
    fallida: CircleAlert,
    en_curso: RefreshCw,
};
const tonoSync: Record<string, Tone> = {
    exitosa: 'mint',
    con_avisos: 'lemon',
    fallida: 'rose',
    en_curso: 'sky',
};

const tipoEvento: Record<string, string> = {
    asignacion: 'Asignación',
    transferencia: 'Transferencia',
    devolucion: 'Devolución',
    actualizacion: 'Actualización',
    baja: 'Baja del activo',
};
const resultadoEvento: Record<string, string> = {
    aplicado: 'Aplicado',
    sin_cambios: 'Sin cambios',
    obsoleto: 'Ya superado',
    sin_colaborador: 'Colaborador no encontrado',
    rechazado: 'Rechazado',
};
const etiquetaResumen: Record<string, string> = {
    empresas_creadas: 'Empresas nuevas',
    empresas_vinculadas: 'Empresas vinculadas',
    sucursales_creadas: 'Sucursales nuevas',
    sucursales_vinculadas: 'Sucursales vinculadas',
    departamentos_creados: 'Áreas nuevas',
    colaboradores_creados: 'Colaboradores nuevos',
    colaboradores_actualizados: 'Colaboradores actualizados',
    colaboradores_sin_empresa: 'Sin empresa vinculada',
    responsables_vinculados_por_nombre: 'Vinculados por nombre',
    bajas_procesadas: 'Bajas procesadas',
    activos_devueltos_a_stock: 'Activos devueltos a stock',
};

const pendientes = computed(() =>
    props.devoluciones.filter((x) => x.estado !== 'recibida'),
);

// ---- recepción física de una devolución
const recibiendo = ref<Devolucion | null>(null);
const filas = ref<
    {
        asset_id: number;
        recibido: boolean;
        condicion: 'bueno' | 'regular' | 'danado';
        nota: string;
    }[]
>([]);
const notasRecepcion = ref('');

function abrirRecepcion(dev: Devolucion) {
    recibiendo.value = dev;
    notasRecepcion.value = '';
    filas.value = dev.activos.map((a) => ({
        asset_id: a.asset_id,
        recibido: true,
        condicion: 'bueno',
        nota: '',
    }));
}

function guardarRecepcion() {
    if (!recibiendo.value) {
        return;
    }

    accion(
        `/integraciones/people/devoluciones/${recibiendo.value.id}/recepcion`,
        'recepcion',
        { activos: filas.value, notas: notasRecepcion.value || null },
    );
    recibiendo.value = null;
}

function filtrarEventos(valor: string) {
    router.get(
        '/integraciones/people',
        { eventos: valor },
        {
            preserveScroll: true,
            preserveState: true,
            only: ['eventos', 'filtroEventos', 'nombresColaboradores'],
        },
    );
}
</script>

<template>
    <Head title="Integración con People" />

    <div class="flex w-full flex-col gap-5 md:gap-6">
        <PageHeader
            title="People"
            description="Directorio y asignaciones"
            help-text="People es la fuente oficial de empresas, sucursales y colaboradores. Inventario le informa cada asignación para que genere las responsivas."
        >
            <template v-if="puedeGestionar" #actions>
                <Button
                    variant="outline"
                    class="h-11 flex-1 rounded-xl sm:h-10 sm:flex-none"
                    :disabled="ocupado !== null"
                    @click="accion('/integraciones/people/probar', 'probar')"
                >
                    <ShieldCheck class="size-4" />
                    Probar
                </Button>
                <Button
                    class="h-11 flex-1 rounded-xl sm:h-10 sm:flex-none"
                    :disabled="ocupado !== null || !config.activa"
                    @click="accion('/integraciones/people/sincronizar', 'sync')"
                >
                    <RefreshCw
                        class="size-4"
                        :class="{
                            'animate-spin motion-reduce:animate-none':
                                ocupado === 'sync',
                        }"
                    />
                    {{ ocupado === 'sync' ? 'Sincronizando…' : 'Sincronizar' }}
                </Button>
            </template>
        </PageHeader>

        <!-- Estado de la conexión y flujo entre sistemas -->
        <section
            aria-label="Flujo de datos entre People e Inventario"
            class="flex flex-col gap-4 rounded-2xl border border-border bg-card p-4 shadow-[var(--shadow-soft)] sm:p-5 lg:flex-row lg:items-center"
        >
            <div class="flex min-w-0 items-center gap-3 lg:flex-1">
                <IconTile
                    :icon="
                        estadoConexion === 'ok'
                            ? CheckCircle2
                            : estadoConexion === 'error'
                              ? CircleAlert
                              : CircleDashed
                    "
                    :tone="tonoConexion"
                />
                <div class="min-w-0">
                    <div role="status">
                        <StatusBadge
                            :label="textoConexion[estadoConexion]"
                            :color="colorConexion"
                        />
                    </div>
                    <p
                        class="mt-1 truncate text-xs text-muted-foreground"
                        :title="config.api_url ?? undefined"
                    >
                        {{ config.api_url ?? 'Sin URL configurada' }}
                    </p>
                </div>
            </div>
            <ul class="flex flex-wrap gap-2 text-xs">
                <li
                    class="inline-flex items-center gap-1.5 rounded-full bg-p-aqua px-3 py-1.5 text-p-aqua-ink"
                >
                    <ArrowDownToLine class="size-3.5" /> Directorio cada 15 min
                </li>
                <li
                    class="inline-flex items-center gap-1.5 rounded-full bg-p-sky px-3 py-1.5 text-p-sky-ink"
                >
                    <ArrowUpFromLine class="size-3.5" /> Asignaciones al
                    instante
                </li>
                <li
                    class="inline-flex items-center gap-1.5 rounded-full px-3 py-1.5"
                    :class="
                        config.webhook
                            ? 'bg-p-mint text-p-mint-ink'
                            : 'bg-p-slate text-p-slate-ink'
                    "
                >
                    <BellRing class="size-3.5" />
                    Avisos de baja
                    {{ config.webhook ? 'activos' : 'sin configurar' }}
                </li>
            </ul>
            <Button
                v-if="puedeGestionar && conteos.eventos_pendientes > 0"
                variant="outline"
                class="h-11 rounded-xl sm:h-10"
                :disabled="ocupado !== null"
                @click="accion('/integraciones/people/enviar', 'enviar')"
            >
                <Send class="size-4" /> Enviar cola
            </Button>
        </section>

        <!-- Números -->
        <section
            aria-label="Resumen"
            class="grid grid-cols-2 gap-3 sm:grid-cols-3 md:gap-4 xl:grid-cols-6"
        >
            <StatCard
                title="Empresas"
                :value="`${conteos.empresas}/${conteos.empresas_total}`"
                :icon="Landmark"
                tone="peach"
            />
            <StatCard
                title="Sucursales"
                :value="`${conteos.sucursales}/${conteos.sucursales_total}`"
                :icon="MapPin"
                tone="lilac"
            />
            <StatCard
                title="Colaboradores"
                :value="conteos.colaboradores_activos"
                :hint="`${conteos.colaboradores_baja} con baja · ${conteos.responsables_locales} a mano`"
                :icon="UsersRound"
                tone="aqua"
            />
            <StatCard
                title="Enviados 24 h"
                :value="conteos.eventos_enviados_24h"
                :icon="Send"
                tone="mint"
            />
            <StatCard
                title="En cola"
                :value="conteos.eventos_pendientes"
                :icon="Clock"
                tone="sky"
            />
            <StatCard
                title="Por revisar"
                :value="conteos.eventos_error"
                :icon="CircleAlert"
                :tone="conteos.eventos_error > 0 ? 'rose' : 'slate'"
            />
        </section>

        <div
            v-if="!config.activa"
            class="flex items-center gap-3 rounded-2xl border border-dashed border-border bg-card/60 p-4"
        >
            <IconTile :icon="PlugZap" tone="slate" />
            <div class="min-w-0 text-sm">
                <p class="font-medium">Integración desactivada</p>
                <p class="text-muted-foreground">
                    Pasos en la pestaña Configuración.
                </p>
            </div>
        </div>

        <Tabs default-value="devoluciones" class="w-full gap-4">
            <TabsList
                class="h-auto w-full justify-start gap-1 overflow-x-auto rounded-2xl p-1 sm:w-fit"
            >
                <TabsTrigger
                    value="devoluciones"
                    class="h-10 flex-none gap-2 rounded-xl px-3"
                >
                    <Undo2 class="size-4" />
                    Devoluciones
                    <span
                        v-if="conteos.devoluciones_pendientes"
                        class="rounded-full bg-primary px-1.5 text-[11px] font-semibold text-primary-foreground tabular-nums"
                        >{{ conteos.devoluciones_pendientes }}</span
                    >
                </TabsTrigger>
                <TabsTrigger
                    value="eventos"
                    class="h-10 flex-none gap-2 rounded-xl px-3"
                >
                    <Send class="size-4" />
                    Eventos
                </TabsTrigger>
                <TabsTrigger
                    value="sincronizaciones"
                    class="h-10 flex-none gap-2 rounded-xl px-3"
                >
                    <RefreshCw class="size-4" />
                    Sincronizaciones
                </TabsTrigger>
                <TabsTrigger
                    value="configuracion"
                    class="h-10 flex-none gap-2 rounded-xl px-3"
                >
                    <Settings2 class="size-4" />
                    Configuración
                </TabsTrigger>
            </TabsList>

            <!-- Devoluciones -->
            <TabsContent value="devoluciones" class="flex flex-col gap-3">
                <EmptyState
                    v-if="devoluciones.length === 0"
                    :icon="PackageCheck"
                    title="Sin devoluciones por baja"
                    description="Aquí llegan los equipos de quien cause baja en People."
                />
                <ul v-else class="grid gap-3 lg:grid-cols-2 2xl:grid-cols-3">
                    <li
                        v-for="dev in devoluciones"
                        :key="dev.id"
                        class="flex flex-col gap-4 rounded-2xl border border-border bg-card p-4 shadow-[var(--shadow-soft)]"
                    >
                        <div class="flex items-start gap-3">
                            <PersonAvatar
                                :name="dev.responsable?.nombre ?? 'Colaborador'"
                                :muted="dev.estado === 'recibida'"
                            />
                            <div class="min-w-0 flex-1">
                                <p class="truncate font-medium">
                                    {{
                                        dev.responsable?.nombre ?? 'Colaborador'
                                    }}
                                </p>
                                <p
                                    class="truncate text-xs text-muted-foreground"
                                >
                                    {{
                                        [
                                            dev.responsable?.numero_empleado,
                                            dev.responsable?.puesto,
                                        ]
                                            .filter(Boolean)
                                            .join(', ') || 'Sin puesto'
                                    }}
                                </p>
                                <p class="text-xs text-muted-foreground">
                                    {{ dev.folio }} · baja
                                    {{ d(dev.fecha_baja) }}
                                </p>
                            </div>
                            <StatusBadge
                                :label="
                                    dev.estado === 'recibida'
                                        ? 'Recibida'
                                        : dev.estado === 'con_faltantes'
                                          ? 'Con faltantes'
                                          : 'Por recibir'
                                "
                                :color="
                                    dev.estado === 'recibida'
                                        ? 'green'
                                        : dev.estado === 'con_faltantes'
                                          ? 'red'
                                          : 'amber'
                                "
                                class="shrink-0"
                            />
                        </div>

                        <ul class="flex flex-wrap gap-1.5">
                            <li
                                v-for="a in dev.activos"
                                :key="a.asset_id"
                                class="inline-flex max-w-full items-center gap-1.5 rounded-lg px-2 py-1 text-xs"
                                :class="
                                    dev.recepcion[a.asset_id] &&
                                    !dev.recepcion[a.asset_id].recibido
                                        ? 'bg-p-rose text-p-rose-ink'
                                        : 'bg-p-sky text-p-sky-ink'
                                "
                            >
                                <Link
                                    :href="`/activos/${a.public_id}`"
                                    class="font-mono font-medium hover:underline"
                                    >{{ a.codigo }}</Link
                                >
                                <span class="truncate opacity-80">{{
                                    a.nombre
                                }}</span>
                            </li>
                        </ul>

                        <p
                            v-if="dev.prestamos.length"
                            class="flex items-start gap-2 rounded-xl bg-p-lemon px-3 py-2 text-xs text-p-lemon-ink"
                        >
                            <ArrowLeftRight class="mt-0.5 size-3.5 shrink-0" />
                            <span>
                                {{ dev.prestamos.length }} préstamo(s)
                                abierto(s):
                                {{
                                    dev.prestamos
                                        .map((p) => p.codigo)
                                        .join(', ')
                                }}
                            </span>
                        </p>

                        <div
                            class="mt-auto flex flex-wrap items-center justify-between gap-2"
                        >
                            <span
                                v-if="dev.estado === 'recibida'"
                                class="text-xs text-muted-foreground"
                                >{{ f(dev.recibida_en)
                                }}<template v-if="dev.receptor">
                                    · {{ dev.receptor }}</template
                                ></span
                            >
                            <Button
                                v-if="
                                    dev.estado === 'pendiente' &&
                                    (can('gestionar-integraciones') ||
                                        can('editar-activos'))
                                "
                                class="h-11 w-full rounded-xl sm:ml-auto sm:h-10 sm:w-auto"
                                @click="abrirRecepcion(dev)"
                            >
                                <Undo2 class="size-4" /> Registrar recepción
                            </Button>
                        </div>
                    </li>
                </ul>
                <p
                    v-if="pendientes.length"
                    class="flex items-center gap-1.5 text-xs text-muted-foreground"
                >
                    <Info class="size-3.5 shrink-0" />
                    Ya están en stock; registrar la recepción confirma que
                    regresaron.
                </p>
            </TabsContent>

            <!-- Eventos -->
            <TabsContent value="eventos" class="flex flex-col gap-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div
                        class="inline-flex max-w-full overflow-x-auto rounded-xl border border-border bg-card p-1 text-sm"
                        role="group"
                        aria-label="Filtrar eventos"
                    >
                        <button
                            v-for="op in [
                                { v: 'pendientes', l: 'En cola' },
                                { v: 'errores', l: 'Por revisar' },
                                { v: 'enviados', l: 'Enviados' },
                                { v: 'todos', l: 'Todos' },
                            ]"
                            :key="op.v"
                            type="button"
                            class="h-10 shrink-0 rounded-lg px-3 transition-colors focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                            :class="
                                filtroEventos === op.v
                                    ? 'bg-p-sky font-medium text-p-sky-ink'
                                    : 'text-muted-foreground hover:text-foreground'
                            "
                            :aria-pressed="filtroEventos === op.v"
                            @click="filtrarEventos(op.v)"
                        >
                            {{ op.l }}
                        </button>
                    </div>
                    <Button
                        v-if="puedeGestionar && conteos.eventos_error > 0"
                        variant="outline"
                        class="h-11 rounded-xl sm:h-10"
                        @click="
                            accion(
                                '/integraciones/people/eventos/reintentar',
                                'retry-all',
                            )
                        "
                    >
                        <RotateCcw class="size-4" />
                        Reintentar errores
                    </Button>
                </div>

                <template v-if="eventos.data.length">
                    <!-- Escritorio: tabla -->
                    <div
                        class="hidden overflow-x-auto rounded-2xl border border-border bg-card shadow-[var(--shadow-soft)] md:block"
                    >
                        <table class="w-full text-sm">
                            <thead
                                class="border-b text-left text-xs text-muted-foreground"
                            >
                                <tr>
                                    <th class="px-4 py-3 font-medium">
                                        Movimiento
                                    </th>
                                    <th class="px-4 py-3 font-medium">
                                        Activo
                                    </th>
                                    <th class="px-4 py-3 font-medium">
                                        Colaborador
                                    </th>
                                    <th class="px-4 py-3 font-medium">
                                        Ocurrió
                                    </th>
                                    <th class="px-4 py-3 font-medium">
                                        En People
                                    </th>
                                    <th class="px-4 py-3">
                                        <span class="sr-only">Acciones</span>
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="divide-y">
                                <tr
                                    v-for="e in eventos.data"
                                    :key="e.id"
                                    class="align-top"
                                >
                                    <td
                                        class="px-4 py-3 font-medium whitespace-nowrap"
                                    >
                                        {{ tipoEvento[e.tipo] ?? e.tipo }}
                                    </td>
                                    <td class="px-4 py-3">
                                        <Link
                                            v-if="e.asset"
                                            :href="`/activos/${e.asset.public_id}`"
                                            class="hover:underline"
                                        >
                                            <span class="font-mono text-xs">{{
                                                e.asset.code
                                            }}</span>
                                            <span
                                                class="block text-xs text-muted-foreground"
                                                >{{ e.asset.name }}</span
                                            >
                                        </Link>
                                    </td>
                                    <td class="px-4 py-3">
                                        {{ colaborador(e) }}
                                    </td>
                                    <td
                                        class="px-4 py-3 whitespace-nowrap text-muted-foreground tabular-nums"
                                    >
                                        {{ f(e.ocurrido_en) }}
                                    </td>
                                    <td class="px-4 py-3">
                                        <StatusBadge
                                            :label="estadoEvento(e)"
                                            :color="colorEvento(e)"
                                        />
                                        <span
                                            v-if="
                                                e.estado === 'pendiente' &&
                                                e.intentos
                                            "
                                            class="mt-1 block text-xs text-muted-foreground"
                                        >
                                            Intento {{ e.intentos }}, siguiente
                                            {{ f(e.proximo_intento_en) }}
                                        </span>
                                        <span
                                            v-if="
                                                e.ultimo_error &&
                                                e.estado !== 'enviado'
                                            "
                                            class="mt-1 block max-w-sm truncate text-xs text-muted-foreground"
                                            :title="e.ultimo_error"
                                        >
                                            {{ e.ultimo_error }}
                                        </span>
                                    </td>
                                    <td
                                        class="px-4 py-3 text-right whitespace-nowrap"
                                    >
                                        <template
                                            v-if="
                                                puedeGestionar &&
                                                e.estado === 'error'
                                            "
                                        >
                                            <Button
                                                size="sm"
                                                variant="ghost"
                                                @click="reintentar(e)"
                                                >Reintentar</Button
                                            >
                                            <Button
                                                size="sm"
                                                variant="ghost"
                                                class="text-muted-foreground"
                                                @click="descartar(e)"
                                                >Descartar</Button
                                            >
                                        </template>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Celular: tarjetas -->
                    <ul class="grid gap-3 md:hidden">
                        <li
                            v-for="e in eventos.data"
                            :key="e.id"
                            class="flex flex-col gap-3 rounded-2xl border border-border bg-card p-4 shadow-[var(--shadow-soft)]"
                        >
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="font-medium">
                                        {{ tipoEvento[e.tipo] ?? e.tipo }}
                                    </p>
                                    <p
                                        class="text-xs text-muted-foreground tabular-nums"
                                    >
                                        {{ f(e.ocurrido_en) }}
                                    </p>
                                </div>
                                <StatusBadge
                                    :label="estadoEvento(e)"
                                    :color="colorEvento(e)"
                                    class="shrink-0"
                                />
                            </div>
                            <div class="flex items-center gap-2 text-sm">
                                <PersonAvatar
                                    v-if="e.colaborador"
                                    :name="colaborador(e)"
                                    size="sm"
                                />
                                <span class="truncate">{{
                                    colaborador(e)
                                }}</span>
                            </div>
                            <Link
                                v-if="e.asset"
                                :href="`/activos/${e.asset.public_id}`"
                                class="flex min-h-11 items-center gap-2 rounded-xl bg-p-sky px-3 text-sm text-p-sky-ink"
                            >
                                <Boxes class="size-4 shrink-0" />
                                <span class="font-mono text-xs font-medium">{{
                                    e.asset.code
                                }}</span>
                                <span class="truncate opacity-80">{{
                                    e.asset.name
                                }}</span>
                            </Link>
                            <p
                                v-if="e.ultimo_error && e.estado !== 'enviado'"
                                class="line-clamp-2 text-xs text-muted-foreground"
                            >
                                {{ e.ultimo_error }}
                            </p>
                            <div
                                v-if="puedeGestionar && e.estado === 'error'"
                                class="grid grid-cols-2 gap-2"
                            >
                                <Button
                                    variant="outline"
                                    class="h-11 rounded-xl"
                                    @click="reintentar(e)"
                                    >Reintentar</Button
                                >
                                <Button
                                    variant="ghost"
                                    class="h-11 rounded-xl text-muted-foreground"
                                    @click="descartar(e)"
                                    >Descartar</Button
                                >
                            </div>
                        </li>
                    </ul>
                </template>
                <EmptyState
                    v-else
                    :icon="Send"
                    title="Sin eventos aquí"
                    description="Se crean al asignar, transferir o devolver."
                />
                <Pager :links="eventos.links" />
            </TabsContent>

            <!-- Sincronizaciones -->
            <TabsContent value="sincronizaciones" class="flex flex-col gap-3">
                <p
                    class="flex items-center gap-1.5 text-xs text-muted-foreground"
                >
                    <Clock class="size-3.5 shrink-0" />
                    Último corte: {{ f(marcaIncremental) }} · completa a diario
                    a las 03:10
                </p>
                <EmptyState
                    v-if="!sincronizaciones.length"
                    :icon="RefreshCw"
                    title="Aún no se ha sincronizado"
                />
                <ol v-else class="grid gap-3 lg:grid-cols-2 2xl:grid-cols-3">
                    <li
                        v-for="s in sincronizaciones"
                        :key="s.id"
                        class="flex flex-col gap-3 rounded-2xl border border-border bg-card p-4 shadow-[var(--shadow-soft)]"
                    >
                        <div class="flex items-start gap-3">
                            <IconTile
                                :icon="iconoSync[s.estado] ?? RefreshCw"
                                :tone="tonoSync[s.estado] ?? 'sky'"
                                size="sm"
                            />
                            <div class="min-w-0 flex-1">
                                <p class="font-medium">
                                    {{
                                        {
                                            exitosa: 'Exitosa',
                                            con_avisos: 'Con avisos',
                                            fallida: 'Fallida',
                                            en_curso: 'En curso',
                                        }[s.estado] ?? s.estado
                                    }}
                                </p>
                                <p
                                    class="text-xs text-muted-foreground tabular-nums"
                                >
                                    {{ f(s.iniciada_en) }}
                                </p>
                            </div>
                            <span
                                class="shrink-0 text-right text-xs text-muted-foreground"
                            >
                                {{
                                    {
                                        completa: 'Completa',
                                        incremental: 'Incremental',
                                        colaborador: 'Un colaborador',
                                    }[s.tipo] ?? s.tipo
                                }}<br />{{
                                    {
                                        programada: 'programada',
                                        manual: s.usuario
                                            ? `por ${s.usuario}`
                                            : 'manual',
                                        webhook: 'por aviso de People',
                                        consola: 'desde consola',
                                    }[s.origen] ?? s.origen
                                }}<template v-if="s.duracion_s !== null"
                                    >, {{ s.duracion_s }} s</template
                                >
                            </span>
                        </div>
                        <div class="min-w-0 text-sm">
                            <p v-if="s.error" class="text-destructive">
                                {{ s.error }}
                            </p>
                            <dl
                                v-if="Object.keys(s.resumen).length"
                                class="flex flex-wrap gap-1.5"
                            >
                                <div
                                    v-for="(valor, clave) in s.resumen"
                                    :key="clave"
                                    class="flex gap-1.5 rounded-lg bg-muted px-2 py-1 text-xs"
                                >
                                    <dt class="text-muted-foreground">
                                        {{ etiquetaResumen[clave] ?? clave }}
                                    </dt>
                                    <dd class="font-semibold tabular-nums">
                                        {{ valor }}
                                    </dd>
                                </div>
                            </dl>
                            <p
                                v-else-if="!s.error"
                                class="text-muted-foreground"
                            >
                                Sin cambios.
                            </p>
                            <details
                                v-if="s.avisos.length"
                                class="mt-2 text-xs"
                            >
                                <summary
                                    class="flex min-h-11 cursor-pointer items-center text-muted-foreground md:min-h-0"
                                >
                                    {{ s.avisos.length }} aviso(s)
                                </summary>
                                <ul class="mt-1 list-disc space-y-0.5 pl-4">
                                    <li v-for="(a, i) in s.avisos" :key="i">
                                        {{ a }}
                                    </li>
                                </ul>
                            </details>
                        </div>
                    </li>
                </ol>
            </TabsContent>

            <!-- Configuración -->
            <TabsContent
                value="configuracion"
                class="grid gap-4 lg:grid-cols-2"
            >
                <section
                    class="flex flex-col gap-4 rounded-2xl border border-border bg-card p-5 shadow-[var(--shadow-soft)]"
                >
                    <div class="flex items-center gap-3">
                        <IconTile :icon="ShieldCheck" tone="mint" />
                        <h2 class="text-lg font-semibold">Verificación</h2>
                    </div>
                    <ul v-if="ultimaPrueba" class="divide-y text-sm">
                        <li
                            v-for="v in ultimaPrueba.verificaciones"
                            :key="v.nombre"
                            class="flex gap-3 py-3"
                        >
                            <CheckCircle2
                                v-if="v.ok"
                                class="mt-0.5 size-4 shrink-0 text-p-mint-ink"
                                aria-label="Correcto"
                            />
                            <CircleAlert
                                v-else
                                class="mt-0.5 size-4 shrink-0 text-destructive"
                                aria-label="Con error"
                            />
                            <div class="min-w-0">
                                <p class="font-medium">{{ v.nombre }}</p>
                                <p
                                    class="text-xs break-words text-muted-foreground"
                                >
                                    {{ v.detalle }}
                                </p>
                            </div>
                        </li>
                        <li class="pt-3 text-xs text-muted-foreground">
                            Verificado {{ f(ultimaPrueba.en) }}
                        </li>
                    </ul>
                    <p v-else class="text-sm text-muted-foreground">
                        Usa «Probar» para verificar URL, token y habilidades.
                    </p>
                </section>
                <section
                    class="flex min-w-0 flex-col gap-4 rounded-2xl border border-border bg-card p-5 text-sm shadow-[var(--shadow-soft)]"
                >
                    <div class="flex items-center gap-3">
                        <IconTile :icon="Terminal" tone="slate" />
                        <h2 class="text-lg font-semibold">Puesta en marcha</h2>
                    </div>
                    <ol
                        class="list-decimal space-y-3 pl-5 text-muted-foreground"
                    >
                        <li>
                            En el servidor de People, emite el token:
                            <code
                                class="mt-1 block overflow-x-auto rounded-lg bg-muted px-2 py-1.5 font-mono text-xs text-foreground"
                                >php artisan integraciones:clientes emitir
                                inventario --nombre="Inventario MR LANA"
                                --perfil=inventario --todas-las-empresas</code
                            >
                        </li>
                        <li>
                            En el .env de Inventario:
                            <code
                                class="mt-1 block overflow-x-auto rounded-lg bg-muted px-2 py-1.5 font-mono text-xs whitespace-pre text-foreground"
                                >PEOPLE_INTEGRACION_ACTIVA=true
                                PEOPLE_API_URL=https://people.mr-lana.com/api/integracion/v1
                                PEOPLE_API_TOKEN=ppl_int_…
                                PEOPLE_WEBHOOK_SECRET=&lt;secreto
                                compartido&gt;</code
                            >
                        </li>
                        <li>
                            En el .env de People, para los avisos de baja:
                            <code
                                class="mt-1 block overflow-x-auto rounded-lg bg-muted px-2 py-1.5 font-mono text-xs whitespace-pre text-foreground"
                                >INVENTARIO_WEBHOOK_ACTIVO=true
                                INVENTARIO_WEBHOOK_URL={{
                                    config.webhook_url
                                }}
                                INVENTARIO_WEBHOOK_SECRET=&lt;el mismo
                                secreto&gt;</code
                            >
                        </li>
                        <li>
                            Ejecuta
                            <code class="font-mono text-xs text-foreground"
                                >php artisan config:cache</code
                            >, deja corriendo el scheduler y un worker de colas.
                        </li>
                    </ol>
                    <p class="text-xs text-muted-foreground">
                        Avisos recibidos: {{ webhooks.length
                        }}<template v-if="webhooks[0]"
                            >, el último {{ f(webhooks[0].created_at) }} ({{
                                webhooks[0].evento
                            }})</template
                        >.
                    </p>
                </section>
            </TabsContent>
        </Tabs>
    </div>

    <Sheet
        :open="recibiendo !== null"
        @update:open="(v) => !v && (recibiendo = null)"
    >
        <SheetContent class="flex w-full flex-col gap-0 sm:max-w-lg">
            <SheetHeader>
                <SheetTitle>Registrar recepción</SheetTitle>
                <SheetDescription>
                    {{ recibiendo?.responsable?.nombre }},
                    {{ recibiendo?.folio }}. Marca lo que regresó.
                </SheetDescription>
            </SheetHeader>
            <div class="flex-1 space-y-3 overflow-y-auto px-4">
                <div
                    v-for="(fila, i) in filas"
                    :key="fila.asset_id"
                    class="space-y-3 rounded-2xl border border-border p-3"
                    :class="{ 'bg-p-rose/40': !fila.recibido }"
                >
                    <div class="flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <p class="font-mono text-sm font-medium">
                                {{ recibiendo?.activos[i]?.codigo }}
                            </p>
                            <p class="truncate text-xs text-muted-foreground">
                                {{ recibiendo?.activos[i]?.nombre
                                }}<template v-if="recibiendo?.activos[i]?.serie"
                                    >, serie
                                    {{
                                        recibiendo?.activos[i]?.serie
                                    }}</template
                                >
                            </p>
                        </div>
                        <label
                            class="flex min-h-11 shrink-0 items-center gap-2 text-sm"
                        >
                            <Switch
                                v-model="fila.recibido"
                                :aria-label="`Recibido ${recibiendo?.activos[i]?.codigo}`"
                            />
                            {{ fila.recibido ? 'Recibido' : 'No llegó' }}
                        </label>
                    </div>
                    <div
                        v-if="fila.recibido"
                        class="grid grid-cols-3 gap-1 rounded-xl border border-border p-1 text-xs"
                        role="radiogroup"
                        aria-label="Condición"
                    >
                        <button
                            v-for="c in [
                                {
                                    v: 'bueno',
                                    l: 'Bueno',
                                    t: 'bg-p-mint text-p-mint-ink',
                                },
                                {
                                    v: 'regular',
                                    l: 'Regular',
                                    t: 'bg-p-lemon text-p-lemon-ink',
                                },
                                {
                                    v: 'danado',
                                    l: 'Dañado',
                                    t: 'bg-p-rose text-p-rose-ink',
                                },
                            ] as const"
                            :key="c.v"
                            type="button"
                            role="radio"
                            :aria-checked="fila.condicion === c.v"
                            class="h-10 rounded-lg px-2.5 transition-colors"
                            :class="
                                fila.condicion === c.v
                                    ? `${c.t} font-medium`
                                    : 'text-muted-foreground hover:bg-muted'
                            "
                            @click="fila.condicion = c.v"
                        >
                            {{ c.l }}
                        </button>
                    </div>
                    <input
                        v-model="fila.nota"
                        type="text"
                        maxlength="300"
                        :placeholder="
                            fila.recibido
                                ? 'Nota (opcional)'
                                : '¿Qué pasó con el equipo?'
                        "
                        class="h-11 w-full rounded-xl border border-border bg-transparent px-3 text-sm focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                    />
                </div>
                <Textarea
                    v-model="notasRecepcion"
                    placeholder="Notas generales (opcional)"
                    rows="2"
                />
            </div>
            <SheetFooter>
                <Button
                    class="h-11 rounded-xl"
                    :disabled="ocupado !== null"
                    @click="guardarRecepcion"
                    >Guardar recepción</Button
                >
            </SheetFooter>
        </SheetContent>
    </Sheet>
</template>
