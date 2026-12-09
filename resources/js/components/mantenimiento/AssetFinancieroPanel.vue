<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ReceiptText, ShieldCheck } from '@lucide/vue';
import { computed } from 'vue';
import AssetShowFields from '@/components/assets/AssetShowFields.vue';
import type { AssetField } from '@/components/assets/AssetShowFields.vue';
import AssetShowSection from '@/components/assets/AssetShowSection.vue';
import DepreciacionChart from '@/components/mantenimiento/DepreciacionChart.vue';
import { formatDate, formatMoney } from '@/components/mantenimiento/formato';
import StatusBadge from '@/components/StatusBadge.vue';
import type { FinancieroResumen } from '@/types/asset-financials';

const props = defineProps<{
    financiero: FinancieroResumen;
    editHref?: string;
    /** Fecha de compra del activo (no viene en el resumen financiero). */
    purchaseDate?: string | null;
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

const garantiaCampos = computed<AssetField[]>(() => {
    const g = props.financiero.garantia;
    const p = props.financiero.proveedor;

    return [
        { label: 'Vigencia', value: g.hasta ? formatDate(g.hasta) : null },
        {
            label: 'Tiempo restante',
            value:
                g.dias_restantes === null
                    ? null
                    : g.dias_restantes < 0
                      ? 'Vencida'
                      : g.dias_restantes === 0
                        ? 'Vence hoy'
                        : `${g.dias_restantes} ${g.dias_restantes === 1 ? 'día' : 'días'}`,
        },
        { label: 'Proveedor', value: p?.nombre },
        { label: 'Contacto', value: p?.contacto },
        {
            label: 'Teléfono',
            value: p?.telefono,
            href: p?.telefono ? `tel:${p.telefono}` : null,
        },
        {
            label: 'Correo',
            value: p?.correo,
            href: p?.correo ? `mailto:${p.correo}` : null,
        },
    ];
});

const compraCampos = computed<AssetField[]>(() => {
    const f = props.financiero;
    const d = dep.value;

    return [
        {
            label: 'Valor de compra',
            value:
                f.valor_adquisicion === null
                    ? null
                    : formatMoney(f.valor_adquisicion, moneda.value),
        },
        {
            label: 'Fecha de compra',
            value: props.purchaseDate ? formatDate(props.purchaseDate) : null,
        },
        { label: 'Proveedor', value: f.proveedor?.nombre },
        { label: 'RFC', value: f.proveedor?.rfc, mono: true },
        { label: 'Número de factura', value: f.numero_factura, mono: true },
        {
            label: 'Valor actual',
            value: d.calculable
                ? formatMoney(d.valor_en_libros, moneda.value)
                : null,
        },
        {
            label: 'Depreciación mensual',
            value: d.calculable
                ? formatMoney(d.depreciacion_mensual, moneda.value)
                : null,
        },
        {
            label: 'Vida útil',
            value: d.vida_util_meses
                ? `${d.vida_util_meses} meses${d.vida_util_heredada ? ' (del tipo)' : ''}`
                : null,
        },
        {
            label: 'Vida restante',
            value: d.calculable ? `${d.meses_restantes} meses` : null,
        },
    ];
});
</script>

<template>
    <AssetShowSection title="Garantía" :icon="ShieldCheck">
        <template #actions>
            <StatusBadge
                :label="financiero.garantia.label"
                :color="financiero.garantia.color"
                class="mr-2"
            />
        </template>
        <p
            v-if="financiero.garantia.value === 'sin_garantia'"
            class="flex min-h-11 flex-wrap items-center justify-between gap-2 text-sm text-muted-foreground"
        >
            Sin garantía registrada.
            <Link
                v-if="editHref"
                :href="editHref"
                class="inline-flex min-h-11 items-center font-medium text-primary underline-offset-4 hover:underline"
                >Agregar</Link
            >
        </p>
        <AssetShowFields v-else :items="garantiaCampos" hide-empty />
    </AssetShowSection>

    <AssetShowSection title="Compra y factura" :icon="ReceiptText">
        <p
            v-if="sinDatos && !purchaseDate"
            class="flex min-h-11 flex-wrap items-center justify-between gap-2 text-sm text-muted-foreground"
        >
            Sin datos de compra.
            <Link
                v-if="editHref"
                :href="editHref"
                class="inline-flex min-h-11 items-center font-medium text-primary underline-offset-4 hover:underline"
                >Agregar</Link
            >
        </p>
        <div
            v-else
            class="grid gap-x-8 lg:grid-cols-[minmax(0,1fr)_minmax(0,18rem)]"
        >
            <AssetShowFields :items="compraCampos" hide-empty />

            <div class="grid min-w-0 content-start gap-3 py-3">
                <div v-if="dep.calculable">
                    <div
                        class="flex items-baseline justify-between text-[13px] text-muted-foreground"
                    >
                        <span>Depreciado</span>
                        <span
                            class="text-sm font-medium text-foreground tabular-nums"
                            >{{ dep.porcentaje_depreciado }} %</span
                        >
                    </div>
                    <div
                        class="mt-1.5 h-1.5 overflow-hidden rounded-full bg-muted"
                        aria-hidden="true"
                    >
                        <div
                            class="h-full origin-left rounded-full bg-foreground/55"
                            :style="{
                                width: `${Math.min(100, dep.porcentaje_depreciado ?? 0)}%`,
                            }"
                        />
                    </div>
                </div>
                <DepreciacionChart
                    v-if="dep.calculable"
                    :serie="dep.serie"
                    :valor-actual="dep.valor_en_libros"
                    :moneda="moneda"
                />
                <p
                    v-else-if="dep.motivo"
                    class="rounded-md border border-dashed border-border p-3 text-[13px] text-muted-foreground"
                >
                    {{ dep.motivo }}
                </p>
            </div>
        </div>

        <div v-if="$slots.default" class="border-t border-border py-1.5">
            <slot />
        </div>
    </AssetShowSection>
</template>
