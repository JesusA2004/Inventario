<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight } from '@lucide/vue';
import { computed } from 'vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { statusColorClass } from '@/lib/statusColors';
import { cn } from '@/lib/utils';
import type { RondaResumen } from '@/types/rondas';
import {
    formatFechaCorta,
    parseLocalDate,
    toIsoDate,
    todayIso,
} from './format';

const props = defineProps<{
    mes: string; // YYYY-MM
    rondas: RondaResumen[];
}>();

const emit = defineEmits<{
    'update:mes': [value: string];
}>();

const weekdays = ['Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom'];
const MAX_PER_DAY = 3;

const monthStart = computed(() => parseLocalDate(`${props.mes}-01`));

const title = computed(() => {
    const text = new Intl.DateTimeFormat('es-MX', {
        month: 'long',
        year: 'numeric',
    }).format(monthStart.value);

    return text.charAt(0).toUpperCase() + text.slice(1);
});

const byDay = computed(() => {
    const map = new Map<string, RondaResumen[]>();

    for (const ronda of props.rondas) {
        const list = map.get(ronda.programada_para) ?? [];
        list.push(ronda);
        map.set(ronda.programada_para, list);
    }

    return map;
});

const days = computed(() => {
    const start = new Date(monthStart.value);
    const offset = (start.getDay() + 6) % 7; // lunes = 0
    start.setDate(start.getDate() - offset);

    const end = new Date(
        monthStart.value.getFullYear(),
        monthStart.value.getMonth() + 1,
        0,
    );
    const endOffset = 6 - ((end.getDay() + 6) % 7);
    end.setDate(end.getDate() + endOffset);

    const result: Array<{
        iso: string;
        day: number;
        inMonth: boolean;
        isToday: boolean;
        rondas: RondaResumen[];
    }> = [];
    const today = todayIso();

    for (
        const cursor = new Date(start);
        cursor <= end;
        cursor.setDate(cursor.getDate() + 1)
    ) {
        const iso = toIsoDate(cursor);
        result.push({
            iso,
            day: cursor.getDate(),
            inMonth: cursor.getMonth() === monthStart.value.getMonth(),
            isToday: iso === today,
            rondas: byDay.value.get(iso) ?? [],
        });
    }

    return result;
});

const agenda = computed(() =>
    days.value.filter((d) => d.inMonth && d.rondas.length > 0),
);

function shift(months: number) {
    const date = new Date(
        monthStart.value.getFullYear(),
        monthStart.value.getMonth() + months,
        1,
    );
    emit('update:mes', toIsoDate(date).slice(0, 7));
}

function goToday() {
    emit('update:mes', todayIso().slice(0, 7));
}

function dotClass(color: string): string {
    return statusColorClass(color);
}
</script>

<template>
    <section class="rounded-lg border border-border bg-card">
        <header
            class="flex items-center justify-between gap-2 border-b border-border px-3 py-2"
        >
            <h2 class="text-sm font-semibold">{{ title }}</h2>
            <div class="flex items-center gap-1">
                <Button variant="outline" size="sm" @click="goToday"
                    >Hoy</Button
                >
                <Button
                    variant="ghost"
                    size="icon-sm"
                    aria-label="Mes anterior"
                    @click="shift(-1)"
                >
                    <ChevronLeft />
                </Button>
                <Button
                    variant="ghost"
                    size="icon-sm"
                    aria-label="Mes siguiente"
                    @click="shift(1)"
                >
                    <ChevronRight />
                </Button>
            </div>
        </header>

        <!-- Cuadrícula mensual (escritorio) -->
        <div class="hidden md:block">
            <div
                class="grid grid-cols-7 border-b border-border text-xs text-muted-foreground"
            >
                <div v-for="w in weekdays" :key="w" class="px-2 py-1.5">
                    {{ w }}
                </div>
            </div>
            <div class="grid grid-cols-7">
                <div
                    v-for="(d, index) in days"
                    :key="d.iso"
                    :class="
                        cn(
                            'min-h-28 border-border p-1.5',
                            index % 7 !== 6 && 'border-r',
                            index < days.length - 7 && 'border-b',
                            !d.inMonth && 'bg-muted/40',
                        )
                    "
                >
                    <div class="mb-1 flex items-center justify-between">
                        <span
                            :class="
                                cn(
                                    'inline-flex size-6 items-center justify-center rounded-full text-xs tabular-nums',
                                    d.isToday
                                        ? 'bg-primary font-semibold text-primary-foreground'
                                        : d.inMonth
                                          ? 'text-foreground'
                                          : 'text-muted-foreground',
                                )
                            "
                            :aria-current="d.isToday ? 'date' : undefined"
                            >{{ d.day }}</span
                        >
                    </div>
                    <ul class="space-y-0.5">
                        <li
                            v-for="r in d.rondas.slice(0, MAX_PER_DAY)"
                            :key="r.id"
                        >
                            <Link
                                :href="`/rondas/${r.id}`"
                                :title="`${r.folio} · ${r.nombre} · ${r.estado.label}`"
                                :class="
                                    cn(
                                        'flex items-center gap-1 truncate rounded border px-1 py-0.5 text-[11px] leading-tight hover:opacity-80',
                                        dotClass(r.estado.color),
                                    )
                                "
                            >
                                <span
                                    v-if="r.hora_inicio_programada"
                                    class="tabular-nums"
                                    >{{ r.hora_inicio_programada }}</span
                                >
                                <span class="truncate">{{
                                    r.branch ?? r.nombre
                                }}</span>
                                <span class="sr-only"
                                    >, {{ r.estado.label }}</span
                                >
                            </Link>
                        </li>
                        <li
                            v-if="d.rondas.length > MAX_PER_DAY"
                            class="px-1 text-[11px] text-muted-foreground"
                        >
                            {{ d.rondas.length - MAX_PER_DAY }} más
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Agenda (teléfono) -->
        <div class="md:hidden">
            <p
                v-if="agenda.length === 0"
                class="px-3 py-8 text-center text-sm text-muted-foreground"
            >
                No hay rondas programadas en este mes.
            </p>
            <div
                v-for="d in agenda"
                :key="d.iso"
                class="border-b border-border last:border-b-0"
            >
                <p
                    :class="
                        cn(
                            'bg-muted/50 px-3 py-1.5 text-xs font-medium capitalize',
                            d.isToday
                                ? 'text-primary'
                                : 'text-muted-foreground',
                        )
                    "
                >
                    {{ formatFechaCorta(d.iso) }}
                    <span v-if="d.isToday"> · hoy</span>
                </p>
                <Link
                    v-for="r in d.rondas"
                    :key="r.id"
                    :href="`/rondas/${r.id}`"
                    class="flex items-center justify-between gap-3 px-3 py-2.5 hover:bg-accent/50"
                >
                    <div class="min-w-0">
                        <p class="truncate text-sm font-medium">
                            {{ r.nombre }}
                        </p>
                        <p class="truncate text-xs text-muted-foreground">
                            <span class="font-mono">{{ r.folio }}</span>
                            <span v-if="r.hora_inicio_programada">
                                · {{ r.hora_inicio_programada }}</span
                            >
                            · {{ r.responsable?.name }}
                        </p>
                    </div>
                    <StatusBadge
                        :label="r.estado.label"
                        :color="r.estado.color"
                    />
                </Link>
            </div>
        </div>
    </section>
</template>
