<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ReceiptText } from '@lucide/vue';
import { computed } from 'vue';
import IconTile from '@/components/IconTile.vue';
import DepreciacionChart from '@/components/mantenimiento/DepreciacionChart.vue';
import { formatDate, formatMoney } from '@/components/mantenimiento/formato';
import StatusBadge from '@/components/StatusBadge.vue';
import type { FinancieroResumen } from '@/types/asset-financials';

const props = defineProps<{
    financiero: FinancieroResumen;
    editHref?: string;
}>();

const dep = computed(() => props.financiero.depreciacion);
const moneda = computed(() => props.financiero.moneda);

const sinDatos = computed(
    () =>
        props.financiero.valor_adquisicion === null &&
        !props.financiero.proveedor &&
        !props.financiero.numero_factura &&
        props.financiero.garantia.value === 'sin_garantia',
);

const garantiaDetalle = computed(() => {
    const g = props.financiero.garantia;

    if (g.dias_restantes === null) {
        return null;
    }

    if (g.dias_restantes < 0) {
        return `Venció el ${formatDate(g.hasta)}`;
    }

    if (g.dias_restantes === 0) {
        return 'Vence hoy';
    }

    return `Vence el ${formatDate(g.hasta)} (${g.dias_restantes} ${g.dias_restantes === 1 ? 'día' : 'días'})`;
});
</script>

<template>
    <section
        class="rounded-[20px] border border-border bg-card shadow-[var(--shadow-soft)]"
        aria-labelledby="titulo-financiero"
    >
        <header
            class="flex flex-wrap items-center justify-between gap-2 px-4 pt-4 sm:px-6 sm:pt-5"
        >
            <h2
                id="titulo-financiero"
                class="flex items-center gap-2.5 font-semibold tracking-[-0.01em] text-foreground"
            >
                <IconTile :icon="ReceiptText" tone="mint" size="sm" />
                Compra y garantía
            </h2>
            <StatusBadge
                :label="financiero.garantia.label"
                :color="financiero.garantia.color"
                class="rounded-full"
            />
        </header>

        <div
            v-if="sinDatos"
            class="flex flex-wrap items-center justify-between gap-2 px-4 pt-2 pb-4 sm:px-6 sm:pb-5"
        >
            <p class="text-sm text-muted-foreground">Sin datos de compra.</p>
            <Link
                v-if="editHref"
                :href="editHref"
                class="inline-flex min-h-11 items-center text-sm font-medium text-primary underline-offset-4 hover:underline"
                >Agregar</Link
            >
        </div>

        <div
            v-else
            class="grid gap-5 px-4 pt-4 pb-4 sm:px-6 sm:pb-6 lg:grid-cols-[minmax(0,1fr)_minmax(0,20rem)]"
        >
            <div class="flex min-w-0 flex-col gap-5">
                <dl class="grid grid-cols-2 gap-4 sm:grid-cols-3">
                    <div class="min-w-0">
                        <dt class="text-sm text-muted-foreground">Costó</dt>
                        <dd
                            class="truncate text-xl font-semibold tracking-[-0.02em] text-p-sky-ink tabular-nums"
                        >
                            {{
                                formatMoney(
                                    financiero.valor_adquisicion,
                                    moneda,
                                )
                            }}
                        </dd>
                    </div>
                    <div class="min-w-0">
                        <dt class="text-sm text-muted-foreground">Vale hoy</dt>
                        <dd
                            class="truncate text-xl font-semibold tracking-[-0.02em] text-p-mint-ink tabular-nums"
                        >
                            {{
                                dep.calculable
                                    ? formatMoney(dep.valor_en_libros, moneda)
                                    : '—'
                            }}
                        </dd>
                    </div>
                    <div class="col-span-2 min-w-0 sm:col-span-1">
                        <dt class="text-sm text-muted-foreground">
                            Depreciado
                        </dt>
                        <dd
                            class="flex items-center gap-2 text-xl font-semibold tracking-[-0.02em] text-foreground tabular-nums"
                        >
                            <template v-if="dep.calculable">
                                {{ dep.porcentaje_depreciado }} %
                                <span
                                    class="h-2 flex-1 overflow-hidden rounded-full bg-p-slate"
                                    aria-hidden="true"
                                >
                                    <span
                                        class="block h-full rounded-full bg-p-peach-ink/70 transition-[width] duration-700"
                                        :style="{
                                            width: `${Math.min(100, dep.porcentaje_depreciado ?? 0)}%`,
                                        }"
                                    />
                                </span>
                            </template>
                            <template v-else>—</template>
                        </dd>
                    </div>
                </dl>

                <dl
                    class="grid grid-cols-2 gap-x-4 gap-y-3 border-t border-border pt-4 text-sm sm:grid-cols-3"
                >
                    <div class="min-w-0">
                        <dt class="text-muted-foreground">Proveedor</dt>
                        <dd class="truncate font-medium text-foreground">
                            {{ financiero.proveedor?.nombre ?? '—' }}
                        </dd>
                        <dd
                            v-if="financiero.proveedor?.telefono"
                            class="truncate text-muted-foreground tabular-nums"
                        >
                            {{ financiero.proveedor.telefono }}
                        </dd>
                    </div>
                    <div class="min-w-0">
                        <dt class="text-muted-foreground">Factura</dt>
                        <dd class="truncate font-medium text-foreground">
                            {{ financiero.numero_factura ?? '—' }}
                        </dd>
                    </div>
                    <div class="min-w-0">
                        <dt class="text-muted-foreground">Garantía</dt>
                        <dd class="font-medium text-foreground">
                            {{ garantiaDetalle ?? 'Sin garantía' }}
                        </dd>
                    </div>
                    <div class="min-w-0">
                        <dt class="text-muted-foreground">Vida útil</dt>
                        <dd class="font-medium text-foreground tabular-nums">
                            <template v-if="dep.vida_util_meses">
                                {{ dep.vida_util_meses }} meses
                                <span
                                    v-if="dep.vida_util_heredada"
                                    class="font-normal text-muted-foreground"
                                    >(del tipo)</span
                                >
                            </template>
                            <template v-else>—</template>
                        </dd>
                    </div>
                    <div class="min-w-0">
                        <dt class="text-muted-foreground">Le quedan</dt>
                        <dd class="font-medium text-foreground tabular-nums">
                            {{
                                dep.calculable
                                    ? `${dep.meses_restantes} meses`
                                    : '—'
                            }}
                        </dd>
                    </div>
                    <div class="min-w-0">
                        <dt class="text-muted-foreground">Por mes</dt>
                        <dd class="font-medium text-foreground tabular-nums">
                            {{
                                dep.calculable
                                    ? formatMoney(
                                          dep.depreciacion_mensual,
                                          moneda,
                                      )
                                    : '—'
                            }}
                        </dd>
                    </div>
                </dl>
            </div>

            <div class="grid min-w-0 content-start gap-2">
                <DepreciacionChart
                    v-if="dep.calculable"
                    :serie="dep.serie"
                    :valor-actual="dep.valor_en_libros"
                    :moneda="moneda"
                />
                <p
                    v-else
                    class="rounded-xl border border-dashed border-border p-3 text-sm text-muted-foreground"
                >
                    {{ dep.motivo }}
                </p>
            </div>
        </div>
    </section>
</template>
