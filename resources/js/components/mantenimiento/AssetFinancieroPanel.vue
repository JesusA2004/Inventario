<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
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
        class="rounded-xl border border-border bg-card"
        aria-labelledby="titulo-financiero"
    >
        <header
            class="flex flex-wrap items-center justify-between gap-2 border-b border-border px-4 py-3"
        >
            <h2
                id="titulo-financiero"
                class="text-sm font-semibold text-foreground"
            >
                Datos financieros y garantía
            </h2>
            <StatusBadge
                :label="financiero.garantia.label"
                :color="financiero.garantia.color"
            />
        </header>

        <div
            v-if="sinDatos"
            class="px-4 py-6 text-center text-sm text-muted-foreground"
        >
            Sin datos de compra todavía.
            <Link
                v-if="editHref"
                :href="editHref"
                class="text-primary underline-offset-4 hover:underline"
                >Capturar valor, proveedor y garantía</Link
            >
        </div>

        <div v-else class="grid gap-4 p-4 lg:grid-cols-[1fr_minmax(0,22rem)]">
            <dl class="grid grid-cols-2 gap-x-4 gap-y-3 text-sm sm:grid-cols-3">
                <div>
                    <dt class="text-xs text-muted-foreground">
                        Valor de adquisición
                    </dt>
                    <dd class="font-medium tabular-nums">
                        {{ formatMoney(financiero.valor_adquisicion, moneda) }}
                    </dd>
                </div>
                <div>
                    <dt class="text-xs text-muted-foreground">
                        Valor en libros hoy
                    </dt>
                    <dd class="font-medium tabular-nums">
                        {{
                            dep.calculable
                                ? formatMoney(dep.valor_en_libros, moneda)
                                : '—'
                        }}
                    </dd>
                </div>
                <div>
                    <dt class="text-xs text-muted-foreground">
                        Depreciación acumulada
                    </dt>
                    <dd class="font-medium tabular-nums">
                        <template v-if="dep.calculable">
                            {{
                                formatMoney(dep.depreciacion_acumulada, moneda)
                            }}
                            <span
                                class="text-xs font-normal text-muted-foreground"
                                >({{ dep.porcentaje_depreciado }} %)</span
                            >
                        </template>
                        <template v-else>—</template>
                    </dd>
                </div>
                <div>
                    <dt class="text-xs text-muted-foreground">Vida útil</dt>
                    <dd class="font-medium tabular-nums">
                        <template v-if="dep.vida_util_meses">
                            {{ dep.vida_util_meses }} meses
                            <span
                                v-if="dep.vida_util_heredada"
                                class="text-xs font-normal text-muted-foreground"
                                >(del tipo)</span
                            >
                        </template>
                        <template v-else>—</template>
                    </dd>
                </div>
                <div>
                    <dt class="text-xs text-muted-foreground">
                        Meses restantes
                    </dt>
                    <dd class="font-medium tabular-nums">
                        {{ dep.calculable ? dep.meses_restantes : '—' }}
                    </dd>
                </div>
                <div>
                    <dt class="text-xs text-muted-foreground">
                        Depreciación mensual
                    </dt>
                    <dd class="font-medium tabular-nums">
                        {{
                            dep.calculable
                                ? formatMoney(dep.depreciacion_mensual, moneda)
                                : '—'
                        }}
                    </dd>
                </div>
                <div>
                    <dt class="text-xs text-muted-foreground">Proveedor</dt>
                    <dd class="font-medium">
                        {{ financiero.proveedor?.nombre ?? '—' }}
                        <span
                            v-if="financiero.proveedor?.telefono"
                            class="block text-xs font-normal text-muted-foreground"
                            >{{ financiero.proveedor.telefono }}</span
                        >
                    </dd>
                </div>
                <div>
                    <dt class="text-xs text-muted-foreground">Factura</dt>
                    <dd class="font-medium">
                        {{ financiero.numero_factura ?? '—' }}
                    </dd>
                </div>
                <div>
                    <dt class="text-xs text-muted-foreground">Garantía</dt>
                    <dd class="font-medium">
                        {{ garantiaDetalle ?? 'Sin garantía registrada' }}
                    </dd>
                </div>
            </dl>

            <div class="grid content-start gap-2">
                <p class="text-xs text-muted-foreground">
                    Valor en libros · línea recta
                </p>
                <DepreciacionChart
                    v-if="dep.calculable"
                    :serie="dep.serie"
                    :valor-actual="dep.valor_en_libros"
                    :moneda="moneda"
                />
                <p
                    v-else
                    class="rounded-md border border-dashed border-border p-3 text-xs text-muted-foreground"
                >
                    {{ dep.motivo }}
                </p>
            </div>
        </div>
    </section>
</template>
