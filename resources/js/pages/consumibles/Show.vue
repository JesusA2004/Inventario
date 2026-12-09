<script setup lang="ts">
import { Head, Link, router, setLayoutProps } from '@inertiajs/vue3';
import {
    ArrowDownToLine,
    ArrowLeftRight,
    ArrowUpFromLine,
    Download,
    Edit,
    History,
    MoreHorizontal,
    SlidersHorizontal,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import {
    formatCantidad,
    formatDateTime,
    formatMoney,
} from '@/components/consumibles/formato';
import MovimientoSheet from '@/components/consumibles/MovimientoSheet.vue';
import StockIndicador from '@/components/consumibles/StockIndicador.vue';
import EmptyState from '@/components/EmptyState.vue';
import IconTile from '@/components/IconTile.vue';
import Pager from '@/components/Pager.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { useCan } from '@/composables/useCan';
import { usePageMeta } from '@/composables/usePageMeta';
import type { Paginated } from '@/types/assets';
import type {
    ConsumibleDetalle,
    EnumOption,
    ExistenciaAlmacen,
    MovimientoConsumible,
    TipoOperacion,
} from '@/types/consumibles';

const props = defineProps<{
    consumible: ConsumibleDetalle;
    existencias: ExistenciaAlmacen[];
    kardex: Paginated<MovimientoConsumible>;
    filters: { almacen_id: number | null };
    actionOptions: {
        responsables: { id: number; full_name: string }[];
        departments: { id: number; name: string }[];
    };
    tipos: EnumOption[];
}>();

setLayoutProps({
    breadcrumbs: [
        { title: 'Consumibles', href: '/consumibles' },
        {
            title: props.consumible.sku,
            href: `/consumibles/${props.consumible.public_id}`,
        },
    ],
});

const { can } = useCan();
const puedeGestionar = computed(() => can('gestionar-consumibles'));

const sheetOpen = ref(false);
const operacion = ref<TipoOperacion>('entrada');
const almacenInicial = ref<number | null>(null);

function abrir(tipo: TipoOperacion, almacenId: number | null = null) {
    operacion.value = tipo;
    almacenInicial.value = almacenId;
    sheetOpen.value = true;
}

const almacenFilter = ref(
    props.filters.almacen_id ? String(props.filters.almacen_id) : 'all',
);

function filtrarKardex() {
    router.get(
        `/consumibles/${props.consumible.public_id}`,
        {
            almacen_id:
                almacenFilter.value !== 'all' ? almacenFilter.value : undefined,
        },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
            only: ['kardex', 'filters'],
        },
    );
}

const kardexExportUrl = computed(
    () =>
        `/consumibles/${props.consumible.public_id}/kardex/exportar${
            almacenFilter.value !== 'all'
                ? `?almacen_id=${almacenFilter.value}`
                : ''
        }`,
);

const almacenesConExistencia = computed(
    () => props.existencias.filter((e) => e.cantidad > 0).length,
);
const meta = usePageMeta();
</script>

<template>
    <Head :title="`${consumible.sku} · ${consumible.nombre}`" />

    <div class="flex w-full flex-col gap-5 md:gap-6">
        <div
            class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between"
        >
            <div class="flex min-w-0 items-start gap-3.5">
                <IconTile
                    :icon="meta.icon"
                    :tone="meta.tone"
                    size="lg"
                    class="tile-pop"
                />
                <div class="min-w-0 space-y-1.5">
                    <p class="font-mono text-sm text-muted-foreground">
                        {{ consumible.sku }}
                    </p>
                    <div class="flex flex-wrap items-center gap-2">
                        <h1
                            class="text-2xl font-semibold tracking-tight text-foreground"
                        >
                            {{ consumible.nombre }}
                        </h1>
                        <StatusBadge
                            v-if="consumible.bajo_stock"
                            label="Bajo mínimo"
                            color="red"
                        />
                        <Badge v-if="!consumible.activo" variant="secondary"
                            >Inactivo</Badge
                        >
                    </div>
                    <p class="text-sm text-muted-foreground">
                        {{ consumible.company?.name }} ·
                        {{ consumible.unidad_label }}
                        <span v-if="consumible.categoria">
                            · {{ consumible.categoria }}</span
                        >
                        <span v-if="consumible.marca">
                            · {{ consumible.marca }}</span
                        >
                    </p>
                    <p
                        v-if="consumible.descripcion"
                        class="max-w-2xl text-sm whitespace-pre-line text-muted-foreground"
                    >
                        {{ consumible.descripcion }}
                    </p>
                </div>
            </div>

            <div
                v-if="puedeGestionar"
                class="flex flex-wrap items-center gap-2"
            >
                <Button @click="abrir('entrada')">
                    <ArrowDownToLine class="mr-1 size-4" />
                    Registrar entrada
                </Button>
                <Button
                    variant="outline"
                    :disabled="consumible.stock_total <= 0"
                    @click="abrir('salida')"
                >
                    <ArrowUpFromLine class="mr-1 size-4" />
                    Registrar salida
                </Button>
                <DropdownMenu>
                    <DropdownMenuTrigger as-child>
                        <Button
                            variant="outline"
                            size="icon"
                            aria-label="Más acciones"
                        >
                            <MoreHorizontal class="size-4" />
                        </Button>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent align="end">
                        <DropdownMenuItem @click="abrir('ajuste')">
                            <SlidersHorizontal class="mr-2 size-4" />
                            Ajustar existencia
                        </DropdownMenuItem>
                        <DropdownMenuItem
                            :disabled="
                                consumible.stock_total <= 0 ||
                                existencias.length < 2
                            "
                            @click="abrir('transferencia')"
                        >
                            <ArrowLeftRight class="mr-2 size-4" />
                            Transferir entre almacenes
                        </DropdownMenuItem>
                        <DropdownMenuSeparator />
                        <DropdownMenuItem as-child>
                            <Link
                                :href="`/consumibles/${consumible.public_id}/editar`"
                            >
                                <Edit class="mr-2 size-4" />
                                Editar datos del consumible
                            </Link>
                        </DropdownMenuItem>
                    </DropdownMenuContent>
                </DropdownMenu>
            </div>
        </div>

        <dl
            class="grid grid-cols-2 divide-border rounded-lg border border-border bg-card text-sm sm:grid-cols-4 sm:divide-x"
        >
            <div class="px-4 py-3">
                <dt class="text-xs text-muted-foreground">Existencia total</dt>
                <dd class="mt-1">
                    <StockIndicador
                        :stock="consumible.stock_total"
                        :minimo="consumible.stock_minimo"
                        :maximo="consumible.stock_maximo"
                        :unidad="consumible.unidad_label.toLowerCase()"
                        class="[&>div:first-child]:justify-start [&>span]:text-left"
                    />
                </dd>
            </div>
            <div class="px-4 py-3">
                <dt class="text-xs text-muted-foreground">Mínimo / máximo</dt>
                <dd class="mt-1 font-medium tabular-nums">
                    {{ formatCantidad(consumible.stock_minimo) }} /
                    {{
                        consumible.stock_maximo !== null
                            ? formatCantidad(consumible.stock_maximo)
                            : '—'
                    }}
                </dd>
            </div>
            <div class="px-4 py-3">
                <dt class="text-xs text-muted-foreground">Costo promedio</dt>
                <dd class="mt-1 font-medium tabular-nums">
                    {{ formatMoney(consumible.costo_promedio) }}
                </dd>
            </div>
            <div class="px-4 py-3">
                <dt class="text-xs text-muted-foreground">
                    Valor en existencia
                </dt>
                <dd class="mt-1 font-medium tabular-nums">
                    {{ formatMoney(consumible.valor_total) }}
                </dd>
            </div>
        </dl>

        <section class="grid gap-3" aria-labelledby="titulo-existencias">
            <div class="flex items-baseline justify-between gap-2">
                <h2
                    id="titulo-existencias"
                    class="text-sm font-semibold text-foreground"
                >
                    Existencias por almacén
                </h2>
                <p class="text-xs text-muted-foreground">
                    Con existencia en {{ almacenesConExistencia }} de
                    {{ existencias.length }}
                </p>
            </div>

            <p
                v-if="existencias.length === 0"
                class="rounded-lg border border-dashed border-border p-6 text-center text-sm text-muted-foreground"
            >
                La empresa no tiene almacenes activos.
                <Link
                    href="/consumibles/almacenes"
                    class="text-primary underline-offset-4 hover:underline"
                    >Crear almacén</Link
                >
            </p>

            <div
                v-else
                class="overflow-x-auto rounded-2xl border border-border bg-card shadow-[var(--shadow-soft)]"
            >
                <table class="w-full text-sm">
                    <thead
                        class="border-b border-border bg-muted/40 text-xs text-muted-foreground"
                    >
                        <tr>
                            <th
                                scope="col"
                                class="px-3 py-2 text-left font-medium"
                            >
                                Almacén
                            </th>
                            <th
                                scope="col"
                                class="px-3 py-2 text-right font-medium"
                            >
                                Existencia
                            </th>
                            <th
                                v-if="puedeGestionar"
                                scope="col"
                                class="px-3 py-2 text-right font-medium"
                            >
                                <span class="sr-only">Acciones</span>
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="existencia in existencias"
                            :key="existencia.almacen_id"
                            class="border-b border-border last:border-0"
                        >
                            <td class="px-3 py-2">
                                <span
                                    class="mr-2 font-mono text-xs text-muted-foreground"
                                    >{{ existencia.clave }}</span
                                >
                                {{ existencia.almacen }}
                                <Badge
                                    v-if="existencia.activo === false"
                                    variant="secondary"
                                    class="ml-2"
                                    >Inactivo</Badge
                                >
                            </td>
                            <td
                                class="px-3 py-2 text-right font-medium tabular-nums"
                                :class="
                                    existencia.cantidad <= 0 &&
                                    'text-muted-foreground'
                                "
                            >
                                {{ formatCantidad(existencia.cantidad) }}
                            </td>
                            <td
                                v-if="puedeGestionar"
                                class="px-3 py-1.5 text-right"
                            >
                                <div class="flex justify-end gap-1">
                                    <Button
                                        v-if="existencia.activo !== false"
                                        variant="ghost"
                                        size="sm"
                                        @click="
                                            abrir(
                                                'entrada',
                                                existencia.almacen_id,
                                            )
                                        "
                                    >
                                        Entrada
                                    </Button>
                                    <Button
                                        variant="ghost"
                                        size="sm"
                                        :disabled="existencia.cantidad <= 0"
                                        @click="
                                            abrir(
                                                'salida',
                                                existencia.almacen_id,
                                            )
                                        "
                                    >
                                        Salida
                                    </Button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="grid gap-3" aria-labelledby="titulo-kardex">
            <div
                class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between"
            >
                <h2
                    id="titulo-kardex"
                    class="text-sm font-semibold text-foreground"
                >
                    Kárdex
                </h2>
                <div class="flex items-center gap-2">
                    <Select
                        v-model="almacenFilter"
                        @update:model-value="filtrarKardex"
                    >
                        <SelectTrigger
                            class="h-8 w-48"
                            aria-label="Filtrar kárdex por almacén"
                        >
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="all"
                                >Todos los almacenes</SelectItem
                            >
                            <SelectItem
                                v-for="e in existencias"
                                :key="e.almacen_id"
                                :value="String(e.almacen_id)"
                                >{{ e.clave }} · {{ e.almacen }}</SelectItem
                            >
                        </SelectContent>
                    </Select>
                    <a :href="kardexExportUrl">
                        <Button variant="outline" size="sm">
                            <Download class="mr-1 size-4" />
                            Exportar kárdex
                        </Button>
                    </a>
                </div>
            </div>

            <EmptyState
                v-if="kardex.data.length === 0"
                :icon="History"
                title="Sin movimientos"
                description="Aquí verás entradas y salidas."
            />

            <div
                v-else
                class="overflow-x-auto rounded-2xl border border-border bg-card shadow-[var(--shadow-soft)]"
            >
                <table class="w-full text-sm">
                    <thead
                        class="border-b border-border bg-muted/40 text-xs text-muted-foreground"
                    >
                        <tr>
                            <th
                                scope="col"
                                class="px-3 py-2 text-left font-medium"
                            >
                                Fecha
                            </th>
                            <th
                                scope="col"
                                class="px-3 py-2 text-left font-medium"
                            >
                                Movimiento
                            </th>
                            <th
                                scope="col"
                                class="hidden px-3 py-2 text-left font-medium md:table-cell"
                            >
                                Almacén
                            </th>
                            <th
                                scope="col"
                                class="px-3 py-2 text-right font-medium"
                            >
                                Cantidad
                            </th>
                            <th
                                scope="col"
                                class="px-3 py-2 text-right font-medium"
                            >
                                Saldo
                            </th>
                            <th
                                scope="col"
                                class="hidden px-3 py-2 text-right font-medium lg:table-cell"
                            >
                                Costo unit.
                            </th>
                            <th
                                scope="col"
                                class="hidden px-3 py-2 text-left font-medium lg:table-cell"
                            >
                                Detalle
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="movimiento in kardex.data"
                            :key="movimiento.id"
                            class="border-b border-border align-top last:border-0"
                        >
                            <td
                                class="px-3 py-2 whitespace-nowrap text-muted-foreground tabular-nums"
                            >
                                {{ formatDateTime(movimiento.created_at) }}
                                <div v-if="movimiento.user" class="text-xs">
                                    {{ movimiento.user }}
                                </div>
                            </td>
                            <td class="px-3 py-2">
                                <StatusBadge
                                    :label="movimiento.tipo.label"
                                    :color="movimiento.tipo.color"
                                />
                                <div
                                    class="mt-1 text-xs text-muted-foreground md:hidden"
                                >
                                    {{ movimiento.almacen?.nombre }}
                                </div>
                            </td>
                            <td class="hidden px-3 py-2 md:table-cell">
                                {{ movimiento.almacen?.nombre }}
                            </td>
                            <td
                                class="px-3 py-2 text-right font-medium whitespace-nowrap tabular-nums"
                                :class="
                                    movimiento.signo > 0
                                        ? 'text-emerald-700 dark:text-emerald-400'
                                        : 'text-foreground'
                                "
                            >
                                {{ movimiento.signo > 0 ? '+' : '−'
                                }}{{ formatCantidad(movimiento.cantidad) }}
                            </td>
                            <td class="px-3 py-2 text-right tabular-nums">
                                {{
                                    formatCantidad(movimiento.saldo_resultante)
                                }}
                            </td>
                            <td
                                class="hidden px-3 py-2 text-right text-muted-foreground tabular-nums lg:table-cell"
                            >
                                {{ formatMoney(movimiento.costo_unitario) }}
                            </td>
                            <td
                                class="hidden max-w-xs px-3 py-2 text-xs text-muted-foreground lg:table-cell"
                            >
                                <p v-if="movimiento.referencia">
                                    Ref.
                                    <span class="text-foreground">{{
                                        movimiento.referencia
                                    }}</span>
                                </p>
                                <p v-if="movimiento.responsable">
                                    Entregado a {{ movimiento.responsable }}
                                    <span v-if="movimiento.department">
                                        · {{ movimiento.department }}</span
                                    >
                                </p>
                                <p v-else-if="movimiento.department">
                                    Área: {{ movimiento.department }}
                                </p>
                                <p
                                    v-if="movimiento.motivo"
                                    class="line-clamp-2"
                                >
                                    {{ movimiento.motivo }}
                                </p>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <Pager :links="kardex.links" />
        </section>
    </div>

    <MovimientoSheet
        v-if="puedeGestionar"
        v-model:open="sheetOpen"
        :tipo="operacion"
        :consumible="consumible"
        :existencias="existencias"
        :responsables="actionOptions.responsables"
        :departments="actionOptions.departments"
        :almacen-inicial="almacenInicial"
    />
</template>
