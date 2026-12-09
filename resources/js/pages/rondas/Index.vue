<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    CalendarDays,
    Clock,
    List,
    MapPin,
    Plus,
    Route as RouteIcon,
    ScanLine,
    Search,
    TriangleAlert,
    UserRound,
    X,
} from '@lucide/vue';
import { computed, reactive, ref, watch } from 'vue';
import Combobox from '@/components/Combobox.vue';
import DatePicker from '@/components/DatePicker.vue';
import EmptyState from '@/components/EmptyState.vue';
import IconTile from '@/components/IconTile.vue';
import PageHeader from '@/components/PageHeader.vue';
import Pager from '@/components/Pager.vue';
import { formatFecha, todayIso } from '@/components/rondas/format';
import RondaCalendario from '@/components/rondas/RondaCalendario.vue';
import RondaProgreso from '@/components/rondas/RondaProgreso.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    NativeSelect,
    NativeSelectOption,
} from '@/components/ui/native-select';
import { cn } from '@/lib/utils';
import type { Paginated } from '@/types/assets';
import type { EnumValue, RondaResumen } from '@/types/rondas';

type Filtros = {
    estado: string | null;
    branch_id: number | null;
    responsable_id: number | null;
    desde: string | null;
    hasta: string | null;
    q: string | null;
};

const props = defineProps<{
    rondas: Paginated<RondaResumen>;
    calendario: RondaResumen[];
    misRondasHoy: RondaResumen[];
    filtros: Filtros;
    vista: 'lista' | 'calendario';
    mes: string;
    estados: EnumValue[];
    sucursales: Array<{ id: number; name: string }>;
    responsables: Array<{ id: number; name: string; email: string }>;
    puedeGestionar: boolean;
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'Rondas de escaneo', href: '/rondas' }] },
});

const form = reactive({
    q: props.filtros.q ?? '',
    estado: props.filtros.estado ?? '',
    branch_id: props.filtros.branch_id as number | string | null,
    responsable_id: props.filtros.responsable_id as number | string | null,
    desde: props.filtros.desde,
    hasta: props.filtros.hasta,
});

const vista = ref(props.vista);
const mes = ref(props.mes);

const hasFilters = computed(
    () =>
        Boolean(form.q) ||
        Boolean(form.estado) ||
        Boolean(form.branch_id) ||
        Boolean(form.responsable_id) ||
        Boolean(form.desde) ||
        Boolean(form.hasta),
);

function params() {
    return {
        q: form.q || undefined,
        estado: form.estado || undefined,
        branch_id: form.branch_id || undefined,
        responsable_id: form.responsable_id || undefined,
        desde: vista.value === 'lista' ? form.desde || undefined : undefined,
        hasta: vista.value === 'lista' ? form.hasta || undefined : undefined,
        vista: vista.value === 'calendario' ? 'calendario' : undefined,
        mes: vista.value === 'calendario' ? mes.value : undefined,
    };
}

function apply() {
    router.get('/rondas', params(), {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
}

let searchTimer: ReturnType<typeof setTimeout> | undefined;
watch(
    () => form.q,
    () => {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(apply, 300);
    },
);
watch(
    () => [
        form.estado,
        form.branch_id,
        form.responsable_id,
        form.desde,
        form.hasta,
    ],
    apply,
);

function setVista(value: 'lista' | 'calendario') {
    if (vista.value === value) {
        return;
    }

    vista.value = value;
    apply();
}

function setMes(value: string) {
    mes.value = value;
    apply();
}

function clearFilters() {
    form.q = '';
    form.estado = '';
    form.branch_id = null;
    form.responsable_id = null;
    form.desde = null;
    form.hasta = null;
}

const sucursalOptions = computed(() =>
    props.sucursales.map((s) => ({ value: s.id, label: s.name })),
);
const responsableOptions = computed(() =>
    props.responsables.map((r) => ({
        value: r.id,
        label: r.name,
        description: r.email,
    })),
);

const today = todayIso();

function actionLabel(r: RondaResumen): string {
    return r.iniciada_en ? 'Continuar ronda' : 'Iniciar ronda';
}

function programacion(r: RondaResumen): string {
    const fecha =
        r.programada_para === today ? 'Hoy' : formatFecha(r.programada_para);

    return r.hora_inicio_programada
        ? `${fecha}, ${r.hora_inicio_programada}`
        : fecha;
}
</script>

<template>
    <Head title="Rondas de escaneo" />

    <div class="flex w-full flex-col gap-6">
        <PageHeader
            title="Rondas"
            description="Recorridos con QR por sucursal"
            help-text="Cada ronda toma una foto de los activos esperados al programarse. El responsable recorre el lugar escaneando etiquetas; al terminar, lo que no se escaneó queda como no localizado."
            :count="rondas.total"
        >
            <template v-if="puedeGestionar" #actions>
                <Button as-child class="h-11 px-5">
                    <Link href="/rondas/crear">
                        <Plus />
                        Programar ronda
                    </Link>
                </Button>
            </template>
        </PageHeader>

        <!-- Mis rondas de hoy -->
        <section
            v-if="misRondasHoy.length > 0"
            aria-labelledby="mis-rondas"
            class="flex flex-col gap-3"
        >
            <h2
                id="mis-rondas"
                class="text-sm font-medium text-muted-foreground"
            >
                Mis rondas de hoy
            </h2>
            <ul
                class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4"
            >
                <li
                    v-for="r in misRondasHoy"
                    :key="r.id"
                    class="lift flex flex-col gap-4 rounded-xl border border-border bg-card p-4 shadow-[var(--shadow-soft)]"
                >
                    <div class="flex items-start gap-3">
                        <IconTile :icon="RouteIcon" />
                        <div class="min-w-0 flex-1">
                            <Link
                                :href="`/rondas/${r.id}`"
                                class="block truncate font-semibold hover:underline"
                                >{{ r.nombre }}</Link
                            >
                            <p
                                class="mt-0.5 flex items-center gap-1 truncate text-sm text-muted-foreground"
                            >
                                <MapPin class="size-3.5 shrink-0" />
                                <span class="truncate"
                                    >{{ r.branch
                                    }}<span v-if="r.department">
                                        · {{ r.department }}</span
                                    ></span
                                >
                            </p>
                        </div>
                        <StatusBadge
                            :label="r.estado.label"
                            :color="r.estado.color"
                        />
                    </div>
                    <div class="flex items-center gap-3 text-sm">
                        <span
                            class="inline-flex shrink-0 items-center gap-1 text-muted-foreground tabular-nums"
                        >
                            <Clock class="size-3.5" />
                            {{ programacion(r) }}
                        </span>
                        <RondaProgreso :totales="r.totales" class="flex-1" />
                    </div>
                    <Button as-child class="h-11 w-full">
                        <Link :href="`/rondas/${r.id}/ejecutar`">
                            <ScanLine />
                            {{ actionLabel(r) }}
                        </Link>
                    </Button>
                </li>
            </ul>
        </section>

        <!-- Vista y filtros -->
        <div
            class="flex flex-col gap-3 rounded-xl border border-border bg-card p-3 shadow-[var(--shadow-soft)] lg:flex-row lg:flex-wrap lg:items-center"
        >
            <div
                class="inline-flex shrink-0 self-start rounded-lg bg-muted p-0.5"
                role="tablist"
                aria-label="Vista"
            >
                <button
                    type="button"
                    role="tab"
                    :aria-selected="vista === 'lista'"
                    :class="
                        cn(
                            'inline-flex h-9 items-center gap-1.5 rounded-md px-3 text-sm',
                            vista === 'lista'
                                ? 'bg-card font-medium text-foreground shadow-[var(--shadow-soft)]'
                                : 'text-muted-foreground hover:text-foreground',
                        )
                    "
                    @click="setVista('lista')"
                >
                    <List class="size-4" /> Lista
                </button>
                <button
                    type="button"
                    role="tab"
                    :aria-selected="vista === 'calendario'"
                    :class="
                        cn(
                            'inline-flex h-9 items-center gap-1.5 rounded-md px-3 text-sm',
                            vista === 'calendario'
                                ? 'bg-card font-medium text-foreground shadow-[var(--shadow-soft)]'
                                : 'text-muted-foreground hover:text-foreground',
                        )
                    "
                    @click="setVista('calendario')"
                >
                    <CalendarDays class="size-4" /> Calendario
                </button>
            </div>

            <div class="relative w-full lg:w-64 lg:flex-none">
                <Search
                    class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                />
                <Input
                    v-model="form.q"
                    type="search"
                    placeholder="Folio o nombre"
                    class="h-10 pl-9"
                    aria-label="Buscar por folio o nombre"
                />
            </div>

            <div
                class="grid grid-cols-2 gap-2 sm:grid-cols-3 lg:flex lg:flex-1 lg:flex-wrap lg:items-center"
            >
                <NativeSelect
                    v-model="form.estado"
                    class="w-full lg:w-40"
                    aria-label="Estado"
                >
                    <NativeSelectOption value="">Estado</NativeSelectOption>
                    <NativeSelectOption
                        v-for="e in estados"
                        :key="e.value"
                        :value="e.value"
                        >{{ e.label }}</NativeSelectOption
                    >
                </NativeSelect>

                <div class="min-w-0 lg:w-48">
                    <Combobox
                        v-model="form.branch_id"
                        :options="sucursalOptions"
                        placeholder="Sucursal"
                        search-placeholder="Buscar sucursal..."
                        clearable
                    />
                </div>

                <div v-if="responsables.length > 0" class="min-w-0 lg:w-48">
                    <Combobox
                        v-model="form.responsable_id"
                        :options="responsableOptions"
                        placeholder="Responsable"
                        search-placeholder="Buscar usuario..."
                        clearable
                    />
                </div>

                <template v-if="vista === 'lista'">
                    <div class="min-w-0 lg:w-40">
                        <DatePicker
                            v-model="form.desde"
                            placeholder="Desde"
                            from-today
                        />
                    </div>
                    <div class="min-w-0 lg:w-40">
                        <DatePicker
                            v-model="form.hasta"
                            placeholder="Hasta"
                            from-today
                        />
                    </div>
                </template>

                <Button
                    v-if="hasFilters"
                    variant="ghost"
                    class="h-10"
                    @click="clearFilters"
                >
                    <X />
                    Limpiar
                </Button>
            </div>
        </div>

        <RondaCalendario
            v-if="vista === 'calendario'"
            :mes="mes"
            :rondas="calendario"
            @update:mes="setMes"
        />

        <template v-else>
            <EmptyState
                v-if="rondas.data.length === 0"
                :icon="RouteIcon"
                :title="hasFilters ? 'Sin coincidencias' : 'Aún no hay rondas'"
                :description="
                    hasFilters
                        ? 'Ajusta o limpia los filtros.'
                        : 'Programa la primera para recorrer una sucursal.'
                "
            >
                <template v-if="puedeGestionar && !hasFilters" #action>
                    <Button as-child class="h-11">
                        <Link href="/rondas/crear">
                            <Plus />
                            Programar ronda
                        </Link>
                    </Button>
                </template>
            </EmptyState>

            <template v-else>
                <!-- Celular y tableta: lista enriquecida -->
                <ul
                    class="divide-y divide-border overflow-hidden rounded-xl border border-border bg-card shadow-[var(--shadow-soft)] lg:hidden"
                >
                    <li v-for="r in rondas.data" :key="r.id">
                        <Link
                            :href="`/rondas/${r.id}`"
                            class="flex flex-col gap-2 px-4 py-3 outline-none focus-visible:bg-accent active:bg-accent"
                        >
                            <div class="flex items-start gap-3">
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm font-medium">
                                        {{ r.nombre }}
                                    </p>
                                    <p
                                        class="truncate text-xs text-muted-foreground tabular-nums"
                                    >
                                        {{ r.folio }} · {{ r.branch
                                        }}<template v-if="r.department">
                                            · {{ r.department }}</template
                                        >
                                    </p>
                                </div>
                                <StatusBadge
                                    :label="r.estado.label"
                                    :color="r.estado.color"
                                />
                            </div>
                            <RondaProgreso :totales="r.totales" />
                            <div
                                class="flex items-center gap-3 text-xs text-muted-foreground"
                            >
                                <span
                                    class="inline-flex shrink-0 items-center gap-1 tabular-nums"
                                >
                                    <CalendarDays
                                        class="size-3.5 text-ink-3"
                                        stroke-width="1.75"
                                    />
                                    {{ programacion(r) }}
                                </span>
                                <span
                                    v-if="r.responsable"
                                    class="inline-flex min-w-0 items-center gap-1"
                                >
                                    <UserRound
                                        class="size-3.5 shrink-0 text-ink-3"
                                        stroke-width="1.75"
                                    />
                                    <span class="truncate">{{
                                        r.responsable.name
                                    }}</span>
                                </span>
                                <span
                                    v-if="
                                        r.fuera_de_plazo &&
                                        r.estado.value !== 'vencida' &&
                                        r.estado.value !== 'cancelada'
                                    "
                                    class="ml-auto inline-flex shrink-0 items-center gap-1 font-medium text-warning"
                                >
                                    <TriangleAlert
                                        class="size-3.5"
                                        stroke-width="1.75"
                                    />
                                    Fuera de plazo
                                </span>
                            </div>
                        </Link>
                    </li>
                </ul>

                <!-- Escritorio: tabla -->
                <div
                    class="hidden overflow-hidden rounded-xl border border-border bg-card shadow-[var(--shadow-soft)] lg:block"
                >
                    <table class="w-full text-sm">
                        <thead>
                            <tr
                                class="border-b border-border text-left text-xs text-muted-foreground"
                            >
                                <th class="px-4 py-3 font-medium">Ronda</th>
                                <th class="px-4 py-3 font-medium">
                                    Responsable
                                </th>
                                <th class="px-4 py-3 font-medium">
                                    Programada
                                </th>
                                <th class="px-4 py-3 font-medium">Estado</th>
                                <th class="w-56 px-4 py-3 font-medium">
                                    Avance
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            <tr
                                v-for="r in rondas.data"
                                :key="r.id"
                                class="cursor-pointer"
                                @click="router.visit(`/rondas/${r.id}`)"
                            >
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-3">
                                        <IconTile :icon="RouteIcon" size="sm" />
                                        <div class="min-w-0">
                                            <Link
                                                :href="`/rondas/${r.id}`"
                                                class="block truncate font-medium hover:underline"
                                                @click.stop
                                                >{{ r.nombre }}</Link
                                            >
                                            <p
                                                class="truncate text-xs text-muted-foreground"
                                            >
                                                <span class="tabular-nums">{{
                                                    r.folio
                                                }}</span>
                                                · {{ r.branch
                                                }}<span v-if="r.department">
                                                    · {{ r.department }}</span
                                                ><span
                                                    v-if="
                                                        r.recurrencia.value !==
                                                        'ninguna'
                                                    "
                                                >
                                                    ·
                                                    {{
                                                        r.recurrencia.label
                                                    }}</span
                                                >
                                            </p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    {{ r.responsable?.name ?? '—' }}
                                </td>
                                <td
                                    class="px-4 py-3 whitespace-nowrap tabular-nums"
                                >
                                    {{ programacion(r) }}
                                    <p
                                        v-if="
                                            r.fecha_limite &&
                                            r.fecha_limite !== r.programada_para
                                        "
                                        class="text-xs text-muted-foreground"
                                    >
                                        Límite
                                        {{ formatFecha(r.fecha_limite) }}
                                    </p>
                                </td>
                                <td class="px-4 py-3">
                                    <div
                                        class="flex flex-col items-start gap-1"
                                    >
                                        <StatusBadge
                                            :label="r.estado.label"
                                            :color="r.estado.color"
                                        />
                                        <span
                                            v-if="
                                                r.fuera_de_plazo &&
                                                r.estado.value !== 'vencida' &&
                                                r.estado.value !== 'cancelada'
                                            "
                                            class="text-xs text-warning"
                                            >Fuera de plazo</span
                                        >
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <RondaProgreso
                                        :totales="r.totales"
                                        compact
                                    />
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </template>

            <div
                v-if="rondas.total > 0"
                class="flex flex-col items-center justify-between gap-2 text-xs text-muted-foreground sm:flex-row"
            >
                <span class="tabular-nums"
                    >{{ rondas.from }}–{{ rondas.to }} de
                    {{ rondas.total }}</span
                >
                <Pager :links="rondas.links" />
            </div>
        </template>
    </div>
</template>
