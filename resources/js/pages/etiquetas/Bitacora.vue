<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { History, Printer, RotateCcw } from '@lucide/vue';
import { computed, ref } from 'vue';
import EmptyState from '@/components/EmptyState.vue';
import FilterBar from '@/components/FilterBar.vue';
import PageHeader from '@/components/PageHeader.vue';
import Pager from '@/components/Pager.vue';
import { Button } from '@/components/ui/button';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import type { Paginated } from '@/types/assets';

type Impresion = {
    id: number;
    created_at: string | null;
    usuario: string | null;
    plantilla_id: number | null;
    plantilla: string;
    plantilla_eliminada: boolean;
    medidas: string;
    formato: 'pdf' | 'html' | 'svg' | 'zpl';
    modo: 'hoja' | 'etiqueta';
    cantidad: number;
    copias: number;
    total_activos: number;
    activos: string[];
    codigos: string[];
    posicion_inicial: number;
    motivo: string | null;
    reimpresion_de_id: number | null;
};

const props = defineProps<{
    impresiones: Paginated<Impresion>;
    filters: { q?: string; formato?: string; plantilla?: number | string };
    plantillas: { id: number; nombre: string }[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Etiquetas QR', href: '/etiquetas' },
            { title: 'Bitácora de impresiones', href: '/etiquetas/bitacora' },
        ],
    },
});

const FORMATOS: Record<Impresion['formato'], string> = {
    html: 'Impresión',
    pdf: 'PDF',
    svg: 'SVG',
    zpl: 'ZPL',
};

const search = ref(props.filters.q ?? '');
const formato = ref(props.filters.formato ?? 'all');
const plantilla = ref(
    props.filters.plantilla ? String(props.filters.plantilla) : 'all',
);

function apply() {
    router.get(
        '/etiquetas/bitacora',
        {
            q: search.value || undefined,
            formato: formato.value !== 'all' ? formato.value : undefined,
            plantilla: plantilla.value !== 'all' ? plantilla.value : undefined,
        },
        { preserveState: true, replace: true },
    );
}

const activeFilters = computed(
    () =>
        (formato.value !== 'all' ? 1 : 0) + (plantilla.value !== 'all' ? 1 : 0),
);

function clear() {
    search.value = '';
    formato.value = 'all';
    plantilla.value = 'all';
    apply();
}

const MAX_REPRINT = 250;

function reprintUrl(i: Impresion): string {
    const params = new URLSearchParams({
        activos: i.activos.join(','),
        reimpresion_de: String(i.id),
    });

    if (i.plantilla_id && !i.plantilla_eliminada) {
        params.set('plantilla', String(i.plantilla_id));
    }

    return `/etiquetas?${params.toString()}`;
}

function when(value: string | null): { date: string; time: string } {
    if (!value) {
        return { date: '', time: '' };
    }

    const d = new Date(value);

    return {
        date: d.toLocaleDateString('es-MX', {
            day: 'numeric',
            month: 'short',
            year: 'numeric',
        }),
        time: d.toLocaleTimeString('es-MX', {
            hour: '2-digit',
            minute: '2-digit',
        }),
    };
}
</script>

<template>
    <Head title="Bitácora de impresiones" />

    <div class="flex flex-col gap-6">
        <PageHeader
            title="Bitácora de impresiones"
            description="Quién imprimió qué etiquetas, con qué plantilla y cuándo"
            help-text="Cada impresión guarda una copia del diseño usado: al reimprimir se obtiene exactamente la misma etiqueta aunque la plantilla haya cambiado después."
        >
            <template #actions>
                <Button as-child>
                    <Link href="/etiquetas"
                        ><Printer class="size-4" /> Ir al centro de
                        impresión</Link
                    >
                </Button>
            </template>
        </PageHeader>

        <FilterBar
            :search="search"
            search-placeholder="Buscar por código de activo o motivo…"
            :active-filters-count="activeFilters"
            @update:search="
                (v: string) => {
                    search = v;
                    apply();
                }
            "
            @clear="clear"
        >
            <Select v-model="formato" @update:model-value="apply">
                <SelectTrigger class="w-full lg:w-48"
                    ><SelectValue placeholder="Formato"
                /></SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">Todos los formatos</SelectItem>
                    <SelectItem
                        v-for="(label, key) in FORMATOS"
                        :key="key"
                        :value="key"
                        >{{ label }}</SelectItem
                    >
                </SelectContent>
            </Select>
            <Select v-model="plantilla" @update:model-value="apply">
                <SelectTrigger class="w-full lg:w-52"
                    ><SelectValue placeholder="Plantilla"
                /></SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">Todas las plantillas</SelectItem>
                    <SelectItem
                        v-for="p in plantillas"
                        :key="p.id"
                        :value="String(p.id)"
                        >{{ p.nombre }}</SelectItem
                    >
                </SelectContent>
            </Select>
        </FilterBar>

        <EmptyState
            v-if="impresiones.data.length === 0"
            :icon="History"
            title="Sin impresiones registradas"
            description="Aquí aparecerá cada impresión, PDF o exportación de etiquetas."
        />

        <div
            v-else
            class="overflow-x-auto rounded-xl border border-border bg-card"
        >
            <table class="w-full min-w-[860px] text-sm">
                <thead
                    class="border-b border-border bg-muted/40 text-left text-xs text-muted-foreground"
                >
                    <tr>
                        <th scope="col" class="px-4 py-2.5 font-medium">
                            Fecha
                        </th>
                        <th scope="col" class="px-4 py-2.5 font-medium">
                            Plantilla
                        </th>
                        <th scope="col" class="px-4 py-2.5 font-medium">
                            Activos
                        </th>
                        <th
                            scope="col"
                            class="px-4 py-2.5 text-right font-medium"
                        >
                            Etiquetas
                        </th>
                        <th scope="col" class="px-4 py-2.5 font-medium">
                            Detalle
                        </th>
                        <th scope="col" class="px-4 py-2.5">
                            <span class="sr-only">Acciones</span>
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="i in impresiones.data"
                        :key="i.id"
                        class="border-b border-border align-top last:border-b-0"
                    >
                        <td class="px-4 py-3 whitespace-nowrap">
                            <p class="text-foreground">
                                {{ when(i.created_at).date }}
                            </p>
                            <p class="text-xs text-muted-foreground">
                                {{ when(i.created_at).time }} ·
                                {{ i.usuario ?? 'Usuario eliminado' }}
                            </p>
                        </td>
                        <td class="px-4 py-3">
                            <p
                                class="text-foreground"
                                :class="i.plantilla_eliminada ? 'italic' : ''"
                            >
                                {{ i.plantilla }}
                            </p>
                            <p
                                class="font-mono text-[11px] text-muted-foreground"
                            >
                                {{ i.medidas }}
                            </p>
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex max-w-xs flex-wrap gap-1">
                                <span
                                    v-for="c in i.codigos"
                                    :key="c"
                                    class="rounded bg-muted px-1.5 py-0.5 font-mono text-[11px] text-foreground"
                                    >{{ c }}</span
                                >
                                <span
                                    v-if="i.total_activos > i.codigos.length"
                                    class="px-1 py-0.5 text-[11px] text-muted-foreground"
                                >
                                    y
                                    {{ i.total_activos - i.codigos.length }} más
                                </span>
                            </div>
                        </td>
                        <td
                            class="px-4 py-3 text-right whitespace-nowrap tabular-nums"
                        >
                            <p class="text-foreground">{{ i.cantidad }}</p>
                            <p
                                v-if="i.copias > 1"
                                class="text-[11px] text-muted-foreground"
                            >
                                {{ i.copias }} por activo
                            </p>
                        </td>
                        <td class="px-4 py-3">
                            <div
                                class="flex flex-wrap items-center gap-1.5 text-xs"
                            >
                                <span
                                    class="rounded-md border border-border px-1.5 py-0.5 font-medium text-foreground"
                                    >{{ FORMATOS[i.formato] }}</span
                                >
                                <span class="text-muted-foreground">
                                    {{
                                        i.modo === 'hoja'
                                            ? `Hoja · desde la posición ${i.posicion_inicial}`
                                            : 'Una por página'
                                    }}
                                </span>
                            </div>
                            <p
                                v-if="i.reimpresion_de_id"
                                class="mt-1 text-xs text-muted-foreground"
                            >
                                Reimpresión de #{{ i.reimpresion_de_id }}
                            </p>
                            <p
                                v-if="i.motivo"
                                class="mt-1 max-w-xs text-xs text-foreground"
                            >
                                «{{ i.motivo }}»
                            </p>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <Button
                                v-if="i.total_activos <= MAX_REPRINT"
                                variant="ghost"
                                size="sm"
                                as-child
                            >
                                <Link :href="reprintUrl(i)"
                                    ><RotateCcw class="size-3.5" />
                                    Reimprimir</Link
                                >
                            </Button>
                            <span
                                v-else
                                class="text-[11px] text-muted-foreground"
                                title="Demasiados activos para reimprimir desde aquí; usa los filtros del centro de impresión."
                                >Reimprime desde el centro</span
                            >
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="flex items-center justify-between">
            <p class="text-sm text-muted-foreground">
                {{ impresiones.from ?? 0 }}–{{ impresiones.to ?? 0 }} de
                {{ impresiones.total }} impresiones
            </p>
            <Pager :links="impresiones.links" />
        </div>
    </div>
</template>
