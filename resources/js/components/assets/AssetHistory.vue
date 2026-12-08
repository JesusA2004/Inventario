<script setup lang="ts">
import {
    ArrowRightLeft,
    ClipboardCheck,
    History,
    UsersRound,
} from '@lucide/vue';
import type { Component } from 'vue';
import { computed } from 'vue';
import StatusBadge from '@/components/StatusBadge.vue';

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

const props = defineProps<{
    movements: Movement[];
    reviews: Review[];
    loans: Loan[];
}>();

type Event = {
    key: string;
    at: number;
    dateOnly: boolean;
    icon: Component;
    tone: string;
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
            icon: ArrowRightLeft,
            tone: 'bg-primary/10 text-primary',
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
            icon: ClipboardCheck,
            tone: issues.length
                ? 'bg-[#C98306]/12 text-[#C98306]'
                : 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400',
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
            icon: UsersRound,
            tone: 'bg-muted text-muted-foreground',
            title: `Préstamo a ${loan.assigned_to ?? 'sin asignar'}`,
            detail: loan.reason,
            chip: loan.status,
        });
    }

    return list.sort((a, b) => b.at - a.at);
});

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
    <div
        v-if="events.length === 0"
        class="flex flex-col items-center gap-3 rounded-[20px] border border-dashed border-border px-6 py-12 text-center"
    >
        <History class="size-7 text-muted-foreground" />
        <p class="text-sm text-muted-foreground">Sin movimientos todavía.</p>
    </div>

    <ol v-else class="relative">
        <li
            v-for="(event, i) in events"
            :key="event.key"
            class="relative flex gap-4 pb-6 last:pb-0"
        >
            <span
                v-if="i < events.length - 1"
                class="absolute top-10 bottom-0 left-[19px] w-px bg-border"
                aria-hidden="true"
            />
            <span
                class="relative flex size-10 shrink-0 items-center justify-center rounded-xl"
                :class="event.tone"
            >
                <component :is="event.icon" class="size-[18px]" />
            </span>
            <div class="min-w-0 flex-1 pt-0.5">
                <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                    <p class="font-medium text-foreground">{{ event.title }}</p>
                    <StatusBadge
                        v-if="event.chip"
                        :label="event.chip.label"
                        :color="event.chip.color"
                        class="rounded-full"
                    />
                </div>
                <p
                    v-if="event.change"
                    class="mt-0.5 flex flex-wrap items-center gap-x-1.5 text-sm text-muted-foreground"
                >
                    <span class="line-through decoration-border">{{
                        event.change.from
                    }}</span>
                    <span aria-hidden="true">→</span>
                    <span class="sr-only">cambió a</span>
                    <span class="text-foreground">{{ event.change.to }}</span>
                </p>
                <p
                    v-if="event.detail"
                    class="mt-0.5 text-sm text-muted-foreground"
                >
                    {{ event.detail }}
                </p>
                <p class="mt-1 text-xs text-muted-foreground tabular-nums">
                    {{ formatWhen(event) }}
                    <template v-if="event.by"> · {{ event.by }}</template>
                </p>
            </div>
        </li>
    </ol>
</template>
