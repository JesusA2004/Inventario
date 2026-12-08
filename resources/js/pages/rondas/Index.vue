<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    CalendarDays,
    List,
    Plus,
    Route as RouteIcon,
    ScanLine,
    Search,
    X,
} from '@lucide/vue';
import { computed, reactive, ref, watch } from 'vue';
import Combobox from '@/components/Combobox.vue';
import DatePicker from '@/components/DatePicker.vue';
import EmptyState from '@/components/EmptyState.vue';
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

    <div class="flex flex-col gap-5">
        <PageHeader
            title="Rondas de escaneo"
            description="Recorridos programados para verificar con el QR que cada activo sigue en su lugar"
            help-text="Cada ronda toma una foto de los activos esperados al programarse. El responsable asignado recorre el lugar escaneando etiquetas; al terminar, lo que no se escaneó queda como no localizado."
        >
            <template v-if="puedeGestionar" #actions>
                <Button as-child>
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
            class="rounded-lg border border-border bg-card"
        >
            <h2
                id="mis-rondas"
                class="border-b border-border px-4 py-2 text-xs font-medium tracking-wide text-muted-foreground uppercase"
            >
                Mis rondas de hoy
            </h2>
            <ul class="divide-y divide-border">
                <li
                    v-for="r in misRondasHoy"
                    :key="r.id"
                    class="flex flex-col gap-3 px-4 py-3 sm:flex-row sm:items-center"
                >
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-2">
                            <Link
                                :href="`/rondas/${r.id}`"
                                class="truncate text-sm font-medium hover:underline"
                                >{{ r.nombre }}</Link
                            >
                            <StatusBadge
                                :label="r.estado.label"
                                :color="r.estado.color"
                            />
                        </div>
                        <p
                            class="mt-0.5 truncate text-xs text-muted-foreground"
                        >
                            <span class="font-mono">{{ r.folio }}</span> ·
                            {{ r.branch
                            }}<span v-if="r.department">
                                · {{ r.department }}</span
                            >
                            · {{ programacion(r) }}
                        </p>
                    </div>
                    <div class="w-full sm:w-44">
                        <RondaProgreso :totales="r.totales" />
                    </div>
                    <Button as-child class="h-11 sm:h-9">
                        <Link :href="`/rondas/${r.id}/ejecutar`">
                            <ScanLine />
                            {{ actionLabel(r) }}
                        </Link>
                    </Button>
                </li>
            </ul>
        </section>

        <!-- Barra de vista y filtros -->
        <div class="flex flex-col gap-3">
            <div class="flex flex-wrap items-center gap-2">
                <div
                    class="inline-flex rounded-md border border-border bg-muted/50 p-0.5"
                    role="tablist"
                    aria-label="Vista"
                >
                    <button
                        type="button"
                        role="tab"
                        :aria-selected="vista === 'lista'"
                        :class="
                            cn(
                                'inline-flex h-8 items-center gap-1.5 rounded px-3 text-sm',
                                vista === 'lista'
                                    ? 'bg-background font-medium shadow-xs'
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
                                'inline-flex h-8 items-center gap-1.5 rounded px-3 text-sm',
                                vista === 'calendario'
                                    ? 'bg-background font-medium shadow-xs'
                                    : 'text-muted-foreground hover:text-foreground',
                            )
                        "
                        @click="setVista('calendario')"
                    >
                        <CalendarDays class="size-4" /> Calendario
                    </button>
                </div>

                <div class="relative min-w-48 flex-1 sm:max-w-64">
                    <Search
                        class="pointer-events-none absolute top-1/2 left-2.5 size-4 -translate-y-1/2 text-muted-foreground"
                    />
                    <Input
                        v-model="form.q"
                        type="search"
                        placeholder="Buscar por folio o nombre"
                        class="pl-8"
                        aria-label="Buscar por folio o nombre"
                    />
                </div>

                <NativeSelect
                    v-model="form.estado"
                    class="w-40"
                    aria-label="Estado"
                >
                    <NativeSelectOption value=""
                        >Todos los estados</NativeSelectOption
                    >
                    <NativeSelectOption
                        v-for="e in estados"
                        :key="e.value"
                        :value="e.value"
                        >{{ e.label }}</NativeSelectOption
                    >
                </NativeSelect>

                <div class="w-48">
                    <Combobox
                        v-model="form.branch_id"
                        :options="sucursalOptions"
                        placeholder="Todas las sucursales"
                        search-placeholder="Buscar sucursal..."
                        clearable
                    />
                </div>

                <div v-if="responsables.length > 0" class="w-48">
                    <Combobox
                        v-model="form.responsable_id"
                        :options="responsableOptions"
                        placeholder="Todos los responsables"
                        search-placeholder="Buscar usuario..."
                        clearable
                    />
                </div>

                <template v-if="vista === 'lista'">
                    <div class="w-40">
                        <DatePicker
                            v-model="form.desde"
                            placeholder="Desde"
                            from-today
                        />
                    </div>
                    <div class="w-40">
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
                    size="sm"
                    @click="clearFilters"
                >
                    <X />
                    Limpiar filtros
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
                :title="
                    hasFilters
                        ? 'Ninguna ronda coincide con los filtros'
                        : 'Todavía no hay rondas programadas'
                "
                :description="
                    hasFilters
                        ? 'Ajusta o limpia los filtros para ver más resultados.'
                        : 'Programa una ronda para que un responsable recorra una sucursal escaneando los QR de los activos.'
                "
            >
                <template v-if="puedeGestionar && !hasFilters" #action>
                    <Button as-child>
                        <Link href="/rondas/crear">
                            <Plus />
                            Programar ronda
                        </Link>
                    </Button>
                </template>
            </EmptyState>

            <div
                v-else
                class="overflow-x-auto rounded-lg border border-border bg-card"
            >
                <table class="w-full text-sm">
                    <thead>
                        <tr
                            class="border-b border-border text-left text-xs text-muted-foreground"
                        >
                            <th class="px-3 py-2 font-medium">Folio</th>
                            <th class="px-3 py-2 font-medium">Ronda</th>
                            <th
                                class="hidden px-3 py-2 font-medium md:table-cell"
                            >
                                Responsable
                            </th>
                            <th class="px-3 py-2 font-medium">Programada</th>
                            <th class="px-3 py-2 font-medium">Estado</th>
                            <th
                                class="hidden w-44 px-3 py-2 font-medium sm:table-cell"
                            >
                                Avance
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        <tr
                            v-for="r in rondas.data"
                            :key="r.id"
                            class="cursor-pointer hover:bg-accent/40"
                            @click="router.visit(`/rondas/${r.id}`)"
                        >
                            <td class="px-3 py-2.5 align-top">
                                <Link
                                    :href="`/rondas/${r.id}`"
                                    class="font-mono text-xs whitespace-nowrap text-foreground hover:underline"
                                    @click.stop
                                    >{{ r.folio }}</Link
                                >
                            </td>
                            <td class="max-w-72 px-3 py-2.5 align-top">
                                <p class="truncate font-medium">
                                    {{ r.nombre }}
                                </p>
                                <p
                                    class="truncate text-xs text-muted-foreground"
                                >
                                    {{ r.branch
                                    }}<span v-if="r.department">
                                        · {{ r.department }}</span
                                    ><span
                                        v-if="r.recurrencia.value !== 'ninguna'"
                                    >
                                        · {{ r.recurrencia.label }}</span
                                    >
                                </p>
                            </td>
                            <td
                                class="hidden px-3 py-2.5 align-top whitespace-nowrap md:table-cell"
                            >
                                {{ r.responsable?.name ?? '—' }}
                            </td>
                            <td
                                class="px-3 py-2.5 align-top whitespace-nowrap tabular-nums"
                            >
                                {{ programacion(r) }}
                                <p
                                    v-if="
                                        r.fecha_limite &&
                                        r.fecha_limite !== r.programada_para
                                    "
                                    class="text-xs text-muted-foreground"
                                >
                                    Límite {{ formatFecha(r.fecha_limite) }}
                                </p>
                            </td>
                            <td class="px-3 py-2.5 align-top">
                                <div class="flex flex-col items-start gap-1">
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
                                        class="text-xs text-amber-700 dark:text-amber-400"
                                        >Fuera de plazo</span
                                    >
                                </div>
                            </td>
                            <td
                                class="hidden px-3 py-2.5 align-top sm:table-cell"
                            >
                                <RondaProgreso :totales="r.totales" compact />
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div
                v-if="rondas.total > 0"
                class="flex flex-col items-center justify-between gap-2 text-xs text-muted-foreground sm:flex-row"
            >
                <span
                    >Mostrando {{ rondas.from }}–{{ rondas.to }} de
                    {{ rondas.total }}</span
                >
                <Pager :links="rondas.links" />
            </div>
        </template>
    </div>
</template>
