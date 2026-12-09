<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    CalendarDays,
    FileCode2,
    FileText,
    History,
    Image as ImageIcon,
    Printer,
    RotateCcw,
    UserRound,
} from '@lucide/vue';
import type { LucideIcon } from '@lucide/vue';
import { computed, ref } from 'vue';
import EmptyState from '@/components/EmptyState.vue';
import FilterBar from '@/components/FilterBar.vue';
import IconTile from '@/components/IconTile.vue';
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
import type { Tone } from '@/lib/tones';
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

const FORMATO_STYLE: Record<
    Impresion['formato'],
    { icon: LucideIcon; tone: Tone }
> = {
    html: { icon: Printer, tone: 'sky' },
    pdf: { icon: FileText, tone: 'rose' },
    svg: { icon: ImageIcon, tone: 'lilac' },
    zpl: { icon: FileCode2, tone: 'peach' },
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

    <div class="flex w-full flex-col gap-6">
        <PageHeader
            title="Bitácora de impresiones"
            description="Quién imprimió qué y cuándo"
            help-text="Cada impresión guarda una copia del diseño usado: al reimprimir se obtiene exactamente la misma etiqueta aunque la plantilla haya cambiado después."
            :icon="History"
            :count="impresiones.total"
        >
            <template #actions>
                <Button as-child class="h-11 rounded-xl px-5">
                    <Link href="/etiquetas"
                        ><Printer class="size-4" /> Imprimir etiquetas</Link
                    >
                </Button>
            </template>
        </PageHeader>

        <FilterBar
            :search="search"
            search-placeholder="Código de activo o motivo"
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
            title="Sin impresiones"
            description="Aquí aparecerá cada impresión o descarga."
        />

        <ul
            v-else
            class="grid gap-3 md:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4"
        >
            <li
                v-for="i in impresiones.data"
                :key="i.id"
                class="lift flex flex-col gap-3 rounded-2xl border border-border bg-card p-4 shadow-[var(--shadow-soft)]"
            >
                <div class="flex items-start gap-3">
                    <IconTile
                        :icon="FORMATO_STYLE[i.formato].icon"
                        :tone="FORMATO_STYLE[i.formato].tone"
                    />
                    <div class="min-w-0 flex-1">
                        <p
                            class="truncate font-medium text-foreground"
                            :class="i.plantilla_eliminada ? 'italic' : ''"
                        >
                            {{ i.plantilla }}
                        </p>
                        <p class="truncate text-xs text-muted-foreground">
                            {{ FORMATOS[i.formato] }} ·
                            <span class="font-mono">{{ i.medidas }}</span>
                        </p>
                    </div>
                    <div class="shrink-0 text-right">
                        <p
                            class="text-2xl leading-none font-semibold text-p-rose-ink tabular-nums"
                        >
                            {{ i.cantidad }}
                        </p>
                        <p class="mt-1 text-[11px] text-muted-foreground">
                            {{ i.copias > 1 ? `${i.copias} c/u` : 'etiquetas' }}
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap gap-1">
                    <span
                        v-for="c in i.codigos"
                        :key="c"
                        class="rounded-full bg-muted px-2 py-0.5 font-mono text-[11px] text-foreground"
                        >{{ c }}</span
                    >
                    <span
                        v-if="i.total_activos > i.codigos.length"
                        class="px-1 py-0.5 text-[11px] text-muted-foreground"
                    >
                        +{{ i.total_activos - i.codigos.length }}
                    </span>
                </div>

                <div
                    v-if="i.reimpresion_de_id || i.motivo"
                    class="rounded-xl bg-p-rose/50 px-3 py-2 text-xs"
                >
                    <p
                        v-if="i.reimpresion_de_id"
                        class="flex items-center gap-1.5 text-p-rose-ink"
                    >
                        <RotateCcw class="size-3.5" />
                        Reimpresión de #{{ i.reimpresion_de_id }}
                    </p>
                    <p v-if="i.motivo" class="mt-0.5 text-foreground">
                        «{{ i.motivo }}»
                    </p>
                </div>

                <div
                    class="mt-auto flex items-center justify-between gap-2 border-t border-border pt-3"
                >
                    <div class="min-w-0 text-xs text-muted-foreground">
                        <p class="flex items-center gap-1 truncate">
                            <CalendarDays class="size-3.5 shrink-0" />
                            {{ when(i.created_at).date }}
                            {{ when(i.created_at).time }}
                        </p>
                        <p class="mt-0.5 flex items-center gap-1 truncate">
                            <UserRound class="size-3.5 shrink-0" />
                            {{ i.usuario ?? 'Usuario eliminado' }}
                        </p>
                    </div>
                    <Button
                        v-if="i.total_activos <= MAX_REPRINT"
                        variant="outline"
                        as-child
                        class="h-11 shrink-0 rounded-xl"
                    >
                        <Link :href="reprintUrl(i)"
                            ><RotateCcw class="size-4" /> Reimprimir</Link
                        >
                    </Button>
                    <span
                        v-else
                        class="shrink-0 text-[11px] text-muted-foreground"
                        title="Demasiados activos para reimprimir desde aquí; usa los filtros del centro de impresión."
                        >Reimprime desde el centro</span
                    >
                </div>
                <p class="sr-only">
                    {{
                        i.modo === 'hoja'
                            ? `Hoja, desde la posición ${i.posicion_inicial}`
                            : 'Una por página'
                    }}
                </p>
            </li>
        </ul>

        <div
            class="flex flex-col items-center justify-between gap-2 sm:flex-row"
        >
            <p class="text-sm text-muted-foreground tabular-nums">
                {{ impresiones.from ?? 0 }}–{{ impresiones.to ?? 0 }} de
                {{ impresiones.total }}
            </p>
            <Pager :links="impresiones.links" />
        </div>
    </div>
</template>
