<script setup lang="ts">
import type { RequestPayload } from '@inertiajs/core';
import { Head, Link, router } from '@inertiajs/vue3';
import {
    ArrowRight,
    CheckCircle2,
    CircleAlert,
    CircleDashed,
    PackageCheck,
    RefreshCw,
    Send,
    ShieldCheck,
    Undo2,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import EmptyState from '@/components/EmptyState.vue';
import PageHeader from '@/components/PageHeader.vue';
import Pager from '@/components/Pager.vue';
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

function accion(
    url: string,
    clave: string,
    data: RequestPayload = {},
) {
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

    <div class="flex flex-col gap-6">
        <PageHeader
            title="Integración con People"
            description="People es la fuente oficial de empresas, sucursales y colaboradores. Inventario le informa cada asignación para que genere las responsivas."
        >
            <template v-if="puedeGestionar" #actions>
                <Button
                    variant="outline"
                    :disabled="ocupado !== null"
                    @click="accion('/integraciones/people/probar', 'probar')"
                >
                    <ShieldCheck class="size-4" />
                    Probar conexión
                </Button>
                <Button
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
                    {{
                        ocupado === 'sync'
                            ? 'Sincronizando…'
                            : 'Sincronizar ahora'
                    }}
                </Button>
            </template>
        </PageHeader>

        <!-- Flujo entre sistemas: qué viaja en cada dirección y su estado -->
        <section
            aria-label="Flujo de datos entre People e Inventario"
            class="grid gap-px overflow-hidden rounded-lg border bg-border lg:grid-cols-[1fr_auto_1fr]"
        >
            <div class="bg-card p-5">
                <div class="flex items-baseline justify-between gap-3">
                    <h2 class="text-sm font-semibold">Mr. Lana People</h2>
                    <span class="truncate text-xs text-muted-foreground">
                        {{ config.api_url ?? 'Sin URL configurada' }}
                    </span>
                </div>
                <dl class="mt-4 grid grid-cols-3 gap-4">
                    <div>
                        <dt class="text-xs text-muted-foreground">Empresas</dt>
                        <dd class="mt-0.5 text-xl font-semibold tabular-nums">
                            {{ conteos.empresas
                            }}<span
                                class="text-sm font-normal text-muted-foreground"
                                >/{{ conteos.empresas_total }}</span
                            >
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs text-muted-foreground">
                            Sucursales
                        </dt>
                        <dd class="mt-0.5 text-xl font-semibold tabular-nums">
                            {{ conteos.sucursales
                            }}<span
                                class="text-sm font-normal text-muted-foreground"
                                >/{{ conteos.sucursales_total }}</span
                            >
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs text-muted-foreground">
                            Colaboradores activos
                        </dt>
                        <dd class="mt-0.5 text-xl font-semibold tabular-nums">
                            {{ conteos.colaboradores_activos }}
                        </dd>
                    </div>
                </dl>
                <p class="mt-3 text-xs text-muted-foreground">
                    Vinculados por ID de People.
                    {{ conteos.colaboradores_baja }} con baja ·
                    {{ conteos.responsables_locales }} responsables capturados a
                    mano.
                </p>
            </div>

            <div
                class="flex flex-row items-center justify-center gap-6 bg-card px-6 py-4 lg:flex-col lg:py-5"
            >
                <div
                    class="flex items-center gap-2 rounded-full border px-3 py-1 text-xs font-medium"
                    :class="{
                        'border-emerald-600/30 text-emerald-700 dark:text-emerald-400':
                            estadoConexion === 'ok',
                        'border-destructive/40 text-destructive':
                            estadoConexion === 'error',
                        'text-muted-foreground':
                            estadoConexion === 'pendiente' ||
                            estadoConexion === 'apagada',
                    }"
                    role="status"
                >
                    <CheckCircle2
                        v-if="estadoConexion === 'ok'"
                        class="size-3.5"
                    />
                    <CircleAlert
                        v-else-if="estadoConexion === 'error'"
                        class="size-3.5"
                    />
                    <CircleDashed v-else class="size-3.5" />
                    {{ textoConexion[estadoConexion] }}
                </div>
                <div class="flex flex-col gap-2 text-xs text-muted-foreground">
                    <span class="flex items-center gap-1.5">
                        <ArrowRight class="size-3.5" /> Directorio cada 15 min
                    </span>
                    <span class="flex items-center gap-1.5">
                        <ArrowRight class="size-3.5 rotate-180" /> Asignaciones
                        al instante
                    </span>
                    <span class="flex items-center gap-1.5">
                        <ArrowRight class="size-3.5" />
                        Avisos de baja
                        {{ config.webhook ? 'activos' : 'sin configurar' }}
                    </span>
                </div>
            </div>

            <div class="bg-card p-5">
                <div class="flex items-baseline justify-between gap-3">
                    <h2 class="text-sm font-semibold">Inventario → People</h2>
                    <Button
                        v-if="puedeGestionar && conteos.eventos_pendientes > 0"
                        size="sm"
                        variant="ghost"
                        class="h-7"
                        :disabled="ocupado !== null"
                        @click="
                            accion('/integraciones/people/enviar', 'enviar')
                        "
                    >
                        <Send class="size-3.5" /> Enviar ahora
                    </Button>
                </div>
                <dl class="mt-4 grid grid-cols-3 gap-4">
                    <div>
                        <dt class="text-xs text-muted-foreground">
                            Enviados 24 h
                        </dt>
                        <dd class="mt-0.5 text-xl font-semibold tabular-nums">
                            {{ conteos.eventos_enviados_24h }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs text-muted-foreground">En cola</dt>
                        <dd class="mt-0.5 text-xl font-semibold tabular-nums">
                            {{ conteos.eventos_pendientes }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs text-muted-foreground">
                            Por revisar
                        </dt>
                        <dd
                            class="mt-0.5 text-xl font-semibold tabular-nums"
                            :class="{
                                'text-destructive': conteos.eventos_error > 0,
                            }"
                        >
                            {{ conteos.eventos_error }}
                        </dd>
                    </div>
                </dl>
                <p class="mt-3 text-xs text-muted-foreground">
                    Cada asignación, transferencia o devolución se reintenta
                    hasta que People la confirma.
                </p>
            </div>
        </section>

        <div
            v-if="!config.activa"
            class="rounded-lg border border-dashed p-5 text-sm"
        >
            <p class="font-medium">La integración está desactivada.</p>
            <p class="mt-1 text-muted-foreground">
                Configura el .env y vuelve a cargar: los pasos están en la
                pestaña «Configuración». Mientras tanto, los responsables se
                capturan a mano en Inventario.
            </p>
        </div>

        <Tabs default-value="devoluciones">
            <TabsList>
                <TabsTrigger value="devoluciones">
                    Devoluciones por baja
                    <span
                        v-if="conteos.devoluciones_pendientes"
                        class="ml-1.5 rounded-full bg-primary px-1.5 text-[11px] font-semibold text-primary-foreground tabular-nums"
                        >{{ conteos.devoluciones_pendientes }}</span
                    >
                </TabsTrigger>
                <TabsTrigger value="eventos">Eventos enviados</TabsTrigger>
                <TabsTrigger value="sincronizaciones"
                    >Sincronizaciones</TabsTrigger
                >
                <TabsTrigger value="configuracion">Configuración</TabsTrigger>
            </TabsList>

            <!-- Devoluciones -->
            <TabsContent value="devoluciones" class="mt-4">
                <EmptyState
                    v-if="devoluciones.length === 0"
                    :icon="PackageCheck"
                    title="Sin devoluciones por baja"
                    description="Cuando un colaborador cause baja en People, sus activos regresarán aquí al stock de la empresa para confirmar que se recibieron."
                />
                <ul v-else class="divide-y rounded-lg border bg-card">
                    <li
                        v-for="dev in devoluciones"
                        :key="dev.id"
                        class="grid gap-3 p-4 md:grid-cols-[minmax(0,14rem)_1fr_auto] md:items-start"
                    >
                        <div class="min-w-0">
                            <p class="truncate font-medium">
                                {{ dev.responsable?.nombre ?? 'Colaborador' }}
                            </p>
                            <p class="text-xs text-muted-foreground">
                                {{
                                    [
                                        dev.responsable?.numero_empleado,
                                        dev.responsable?.puesto,
                                    ]
                                        .filter(Boolean)
                                        .join(', ') || 'Sin puesto'
                                }}
                            </p>
                            <p class="mt-1 text-xs text-muted-foreground">
                                {{ dev.folio }} · baja {{ d(dev.fecha_baja) }}
                            </p>
                        </div>
                        <div class="min-w-0">
                            <ul class="flex flex-wrap gap-1.5">
                                <li
                                    v-for="a in dev.activos"
                                    :key="a.asset_id"
                                    class="inline-flex items-center gap-1.5 rounded-md border px-2 py-1 text-xs"
                                    :class="{
                                        'border-destructive/40 text-destructive':
                                            dev.recepcion[a.asset_id] &&
                                            !dev.recepcion[a.asset_id].recibido,
                                    }"
                                >
                                    <Link
                                        :href="`/activos/${a.public_id}`"
                                        class="font-mono font-medium hover:underline"
                                        >{{ a.codigo }}</Link
                                    >
                                    <span class="text-muted-foreground">{{
                                        a.nombre
                                    }}</span>
                                </li>
                            </ul>
                            <p
                                v-if="dev.prestamos.length"
                                class="mt-2 text-xs text-amber-700 dark:text-amber-400"
                            >
                                Tenía {{ dev.prestamos.length }} préstamo(s)
                                abierto(s):
                                {{
                                    dev.prestamos
                                        .map((p) => p.codigo)
                                        .join(', ')
                                }}. Ciérralos en Préstamos.
                            </p>
                        </div>
                        <div class="flex items-center gap-3 md:justify-end">
                            <span
                                v-if="dev.estado === 'recibida'"
                                class="text-xs text-muted-foreground"
                                >Recibida {{ f(dev.recibida_en)
                                }}<template v-if="dev.receptor">
                                    por {{ dev.receptor }}</template
                                ></span
                            >
                            <template v-else>
                                <span
                                    class="text-xs font-medium"
                                    :class="
                                        dev.estado === 'con_faltantes'
                                            ? 'text-destructive'
                                            : 'text-amber-700 dark:text-amber-400'
                                    "
                                    >{{
                                        dev.estado === 'con_faltantes'
                                            ? 'Con faltantes'
                                            : 'Pendiente de recibir'
                                    }}</span
                                >
                                <Button
                                    v-if="
                                        dev.estado === 'pendiente' &&
                                        (can('gestionar-integraciones') ||
                                            can('editar-activos'))
                                    "
                                    size="sm"
                                    @click="abrirRecepcion(dev)"
                                >
                                    <Undo2 class="size-3.5" /> Registrar
                                    recepción
                                </Button>
                            </template>
                        </div>
                    </li>
                </ul>
                <p
                    v-if="pendientes.length"
                    class="mt-2 text-xs text-muted-foreground"
                >
                    Los activos ya están en stock sin responsable; registrar la
                    recepción confirma que físicamente regresaron.
                </p>
            </TabsContent>

            <!-- Eventos -->
            <TabsContent value="eventos" class="mt-4 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div
                        class="inline-flex rounded-md border p-0.5 text-sm"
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
                            class="rounded px-3 py-1 transition-colors focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                            :class="
                                filtroEventos === op.v
                                    ? 'bg-secondary font-medium'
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
                        size="sm"
                        variant="outline"
                        @click="
                            accion(
                                '/integraciones/people/eventos/reintentar',
                                'retry-all',
                            )
                        "
                    >
                        Reintentar todos los errores
                    </Button>
                </div>

                <div
                    v-if="eventos.data.length"
                    class="overflow-x-auto rounded-lg border bg-card"
                >
                    <table class="w-full text-sm">
                        <thead
                            class="border-b text-left text-xs text-muted-foreground"
                        >
                            <tr>
                                <th class="px-3 py-2 font-medium">
                                    Movimiento
                                </th>
                                <th class="px-3 py-2 font-medium">Activo</th>
                                <th class="px-3 py-2 font-medium">
                                    Colaborador
                                </th>
                                <th class="px-3 py-2 font-medium">Ocurrió</th>
                                <th class="px-3 py-2 font-medium">
                                    Estado en People
                                </th>
                                <th class="px-3 py-2">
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
                                    class="px-3 py-2 font-medium whitespace-nowrap"
                                >
                                    {{ tipoEvento[e.tipo] ?? e.tipo }}
                                </td>
                                <td class="px-3 py-2">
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
                                <td class="px-3 py-2">
                                    {{
                                        e.colaborador
                                            ? (nombresColaboradores[
                                                  e.colaborador
                                              ] ?? `People #${e.colaborador}`)
                                            : '—'
                                    }}
                                </td>
                                <td
                                    class="px-3 py-2 whitespace-nowrap text-muted-foreground tabular-nums"
                                >
                                    {{ f(e.ocurrido_en) }}
                                </td>
                                <td class="px-3 py-2">
                                    <span
                                        class="font-medium"
                                        :class="{
                                            'text-emerald-700 dark:text-emerald-400':
                                                e.estado === 'enviado',
                                            'text-destructive':
                                                e.estado === 'error',
                                            'text-muted-foreground':
                                                e.estado === 'descartado',
                                        }"
                                    >
                                        {{
                                            e.resultado
                                                ? (resultadoEvento[
                                                      e.resultado
                                                  ] ?? e.resultado)
                                                : e.estado === 'pendiente'
                                                  ? 'En cola'
                                                  : e.estado
                                        }}
                                    </span>
                                    <span
                                        v-if="
                                            e.estado === 'pendiente' &&
                                            e.intentos
                                        "
                                        class="block text-xs text-muted-foreground"
                                    >
                                        Intento {{ e.intentos }}, siguiente
                                        {{ f(e.proximo_intento_en) }}
                                    </span>
                                    <span
                                        v-if="
                                            e.ultimo_error &&
                                            e.estado !== 'enviado'
                                        "
                                        class="block max-w-sm truncate text-xs text-muted-foreground"
                                        :title="e.ultimo_error"
                                    >
                                        {{ e.ultimo_error }}
                                    </span>
                                </td>
                                <td
                                    class="px-3 py-2 text-right whitespace-nowrap"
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
                                            class="h-7"
                                            @click="
                                                accion(
                                                    `/integraciones/people/eventos/${e.id}/reintentar`,
                                                    'retry',
                                                )
                                            "
                                            >Reintentar</Button
                                        >
                                        <Button
                                            size="sm"
                                            variant="ghost"
                                            class="h-7 text-muted-foreground"
                                            @click="
                                                accion(
                                                    `/integraciones/people/eventos/${e.id}/descartar`,
                                                    'discard',
                                                )
                                            "
                                            >Descartar</Button
                                        >
                                    </template>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <EmptyState
                    v-else
                    :icon="Send"
                    title="No hay eventos en esta vista"
                    description="Se crean al asignar, transferir o devolver activos de colaboradores de People."
                />
                <Pager :links="eventos.links" />
            </TabsContent>

            <!-- Sincronizaciones -->
            <TabsContent value="sincronizaciones" class="mt-4 space-y-3">
                <p class="text-xs text-muted-foreground">
                    Último corte incremental: {{ f(marcaIncremental) }}. Todos
                    los días a las 03:10 se recorre el directorio completo.
                </p>
                <ol class="divide-y rounded-lg border bg-card">
                    <li
                        v-for="s in sincronizaciones"
                        :key="s.id"
                        class="grid gap-2 p-4 md:grid-cols-[12rem_1fr]"
                    >
                        <div>
                            <p
                                class="text-sm font-medium"
                                :class="{
                                    'text-destructive': s.estado === 'fallida',
                                    'text-amber-700 dark:text-amber-400':
                                        s.estado === 'con_avisos',
                                }"
                            >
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
                            <p class="text-xs text-muted-foreground">
                                {{
                                    {
                                        completa: 'Completa',
                                        incremental: 'Incremental',
                                        colaborador: 'Un colaborador',
                                    }[s.tipo] ?? s.tipo
                                }},
                                {{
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
                            </p>
                        </div>
                        <div class="min-w-0 text-sm">
                            <p v-if="s.error" class="text-destructive">
                                {{ s.error }}
                            </p>
                            <dl
                                v-if="Object.keys(s.resumen).length"
                                class="flex flex-wrap gap-x-5 gap-y-1"
                            >
                                <div
                                    v-for="(valor, clave) in s.resumen"
                                    :key="clave"
                                    class="flex gap-1.5"
                                >
                                    <dt class="text-muted-foreground">
                                        {{ etiquetaResumen[clave] ?? clave }}
                                    </dt>
                                    <dd class="font-medium tabular-nums">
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
                                    class="cursor-pointer text-muted-foreground"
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
                    <li
                        v-if="!sincronizaciones.length"
                        class="p-4 text-sm text-muted-foreground"
                    >
                        Aún no se ha sincronizado.
                    </li>
                </ol>
            </TabsContent>

            <!-- Configuración -->
            <TabsContent
                value="configuracion"
                class="mt-4 grid gap-6 lg:grid-cols-2"
            >
                <section class="space-y-3">
                    <h3 class="text-sm font-semibold">Verificación</h3>
                    <ul
                        v-if="ultimaPrueba"
                        class="divide-y rounded-lg border bg-card text-sm"
                    >
                        <li
                            v-for="v in ultimaPrueba.verificaciones"
                            :key="v.nombre"
                            class="flex gap-3 p-3"
                        >
                            <CheckCircle2
                                v-if="v.ok"
                                class="mt-0.5 size-4 shrink-0 text-emerald-600"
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
                        <li class="p-3 text-xs text-muted-foreground">
                            Verificado {{ f(ultimaPrueba.en) }}
                        </li>
                    </ul>
                    <p v-else class="text-sm text-muted-foreground">
                        Usa «Probar conexión» para verificar URL, token y
                        habilidades.
                    </p>
                </section>
                <section class="space-y-3 text-sm">
                    <h3 class="font-semibold">Puesta en marcha</h3>
                    <ol
                        class="list-decimal space-y-3 pl-5 text-muted-foreground"
                    >
                        <li>
                            En el servidor de People, emite el token:
                            <code
                                class="mt-1 block rounded bg-muted px-2 py-1.5 font-mono text-xs text-foreground"
                                >php artisan integraciones:clientes emitir
                                inventario --nombre="Inventario MR LANA"
                                --perfil=inventario --todas-las-empresas</code
                            >
                        </li>
                        <li>
                            En el .env de Inventario:
                            <code
                                class="mt-1 block rounded bg-muted px-2 py-1.5 font-mono text-xs whitespace-pre text-foreground"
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
                                class="mt-1 block rounded bg-muted px-2 py-1.5 font-mono text-xs whitespace-pre text-foreground"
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
                        Avisos recibidos recientemente: {{ webhooks.length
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
                    {{ recibiendo?.folio }}. Marca cada equipo que regresó
                    físicamente.
                </SheetDescription>
            </SheetHeader>
            <div class="flex-1 space-y-3 overflow-y-auto px-4">
                <div
                    v-for="(fila, i) in filas"
                    :key="fila.asset_id"
                    class="space-y-2 rounded-lg border p-3"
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
                        <label class="flex items-center gap-2 text-sm">
                            <Switch
                                v-model="fila.recibido"
                                :aria-label="`Recibido ${recibiendo?.activos[i]?.codigo}`"
                            />
                            {{ fila.recibido ? 'Recibido' : 'No llegó' }}
                        </label>
                    </div>
                    <div
                        v-if="fila.recibido"
                        class="inline-flex rounded-md border p-0.5 text-xs"
                        role="radiogroup"
                        aria-label="Condición"
                    >
                        <button
                            v-for="c in [
                                { v: 'bueno', l: 'Buen estado' },
                                { v: 'regular', l: 'Regular' },
                                { v: 'danado', l: 'Dañado' },
                            ] as const"
                            :key="c.v"
                            type="button"
                            role="radio"
                            :aria-checked="fila.condicion === c.v"
                            class="rounded px-2.5 py-1"
                            :class="
                                fila.condicion === c.v
                                    ? 'bg-secondary font-medium'
                                    : 'text-muted-foreground'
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
                        class="h-8 w-full rounded-md border bg-transparent px-2 text-sm focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                    />
                </div>
                <Textarea
                    v-model="notasRecepcion"
                    placeholder="Notas generales de la devolución (opcional)"
                    rows="2"
                />
            </div>
            <SheetFooter>
                <Button :disabled="ocupado !== null" @click="guardarRecepcion"
                    >Guardar recepción</Button
                >
            </SheetFooter>
        </SheetContent>
    </Sheet>
</template>
