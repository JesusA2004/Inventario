<script setup lang="ts">
import { ChevronDown, History } from '@lucide/vue';
import { computed, ref } from 'vue';
import EmptyState from '@/components/EmptyState.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { Button } from '@/components/ui/button';

type Movement = {
    id: number;
    type_label: string;
    old_value: string | null;
    new_value: string | null;
    comment: string | null;
    user: string | null;
    created_at: string;
};

type Review = {
    id: number;
    reviewed_at: string;
    physical_status: string;
    location_ok: boolean;
    responsible_ok: boolean;
    notes: string | null;
    user: string | null;
};

type Loan = {
    id: number;
    status: { value: string; label: string; color: string };
    loan_date: string;
    expected_return_date: string | null;
    assigned_to: string | null;
    reason: string | null;
};

const props = withDefaults(
    defineProps<{
        movements: Movement[];
        reviews: Review[];
        loans: Loan[];
        /** Eventos visibles antes de "Ver más". 0 los muestra todos. */
        limit?: number;
    }>(),
    { limit: 12 },
);

type Event = {
    key: string;
    at: number;
    dateOnly: boolean;
    /** Sólo las revisiones con hallazgos llevan color (atención). */
    dot: string;
    title: string;
    change?: { from: string; to: string };
    detail?: string | null;
    by?: string | null;
    chip?: { label: string; color: string };
};

function parse(value: string): { at: number; dateOnly: boolean } {
    const dateOnly = /^\d{4}-\d{2}-\d{2}$/.test(value);

    return {
        at: new Date(dateOnly ? `${value}T12:00:00` : value).getTime(),
        dateOnly,
    };
}

const events = computed<Event[]>(() => {
    const list: Event[] = [];

    for (const movement of props.movements) {
        list.push({
            key: `m-${movement.id}`,
            ...parse(movement.created_at),
            dot: 'bg-ink-3',
            title: movement.type_label,
            change:
                movement.old_value || movement.new_value
                    ? {
                          from: movement.old_value ?? '—',
                          to: movement.new_value ?? '—',
                      }
                    : undefined,
            detail: movement.comment,
            by: movement.user,
        });
    }

    for (const review of props.reviews) {
        const issues = [
            !review.location_ok && 'ubicación incorrecta',
            !review.responsible_ok && 'responsable incorrecto',
        ].filter(Boolean);

        list.push({
            key: `r-${review.id}`,
            ...parse(review.reviewed_at),
            dot: issues.length ? 'bg-warning' : 'bg-success',
            title: `Revisión · ${review.physical_status}`,
            detail: issues.length
                ? `Con ${issues.join(' y ')}. ${review.notes ?? ''}`.trim()
                : review.notes,
            by: review.user,
        });
    }

    for (const loan of props.loans) {
        list.push({
            key: `l-${loan.id}`,
            ...parse(loan.loan_date),
            dot: 'bg-ink-3',
            title: `Préstamo a ${loan.assigned_to ?? 'sin asignar'}`,
            detail: loan.reason,
            chip: loan.status,
        });
    }

    return list.sort((a, b) => b.at - a.at);
});

const expanded = ref(false);
const visible = computed(() =>
    expanded.value || !props.limit
        ? events.value
        : events.value.slice(0, props.limit),
);
const hidden = computed(() => events.value.length - visible.value.length);

function formatWhen(event: Event): string {
    return new Intl.DateTimeFormat('es-MX', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
        ...(event.dateOnly ? {} : { hour: '2-digit', minute: '2-digit' }),
    }).format(event.at);
}
</script>

<template>
    <EmptyState
        v-if="events.length === 0"
        title="Sin movimientos todavía"
        :icon="History"
    />

    <div v-else>
        <ol class="relative">
            <li
                v-for="(event, i) in visible"
                :key="event.key"
                class="relative flex gap-3 pb-4 last:pb-0"
            >
                <span
                    v-if="i < visible.length - 1"
                    class="absolute top-4 bottom-0 left-[4.5px] w-px bg-border"
                    aria-hidden="true"
                />
                <span
                    class="relative mt-[7px] size-2.5 shrink-0 rounded-full ring-4 ring-card"
                    :class="event.dot"
                    aria-hidden="true"
                />
                <div class="min-w-0 flex-1">
                    <div
                        class="flex flex-wrap items-baseline justify-between gap-x-3"
                    >
                        <p
                            class="flex min-w-0 flex-wrap items-center gap-x-2 gap-y-1 text-sm font-medium text-foreground"
                        >
                            {{ event.title }}
                            <StatusBadge
                                v-if="event.chip"
                                :label="event.chip.label"
                                :color="event.chip.color"
                            />
                        </p>
                        <p
                            class="shrink-0 text-xs text-muted-foreground tabular-nums"
                        >
                            {{ formatWhen(event) }}
                        </p>
                    </div>
                    <p
                        v-if="event.change"
                        class="mt-0.5 flex flex-wrap items-center gap-x-1.5 text-[13px] text-muted-foreground"
                    >
                        <span class="line-through decoration-border">{{
                            event.change.from
                        }}</span>
                        <span aria-hidden="true">→</span>
                        <span class="sr-only">cambió a</span>
                        <span class="text-foreground">{{
                            event.change.to
                        }}</span>
                    </p>
                    <p
                        v-if="event.detail"
                        class="mt-0.5 text-[13px] text-muted-foreground"
                    >
                        {{ event.detail }}
                    </p>
                    <p v-if="event.by" class="mt-0.5 text-xs text-ink-3">
                        {{ event.by }}
                    </p>
                </div>
            </li>
        </ol>
        <Button
            v-if="hidden > 0"
            variant="ghost"
            class="mt-2 h-10 w-full text-muted-foreground"
            @click="expanded = true"
        >
            <ChevronDown stroke-width="1.75" />
            Ver {{ hidden }} más
        </Button>
    </div>
</template>
