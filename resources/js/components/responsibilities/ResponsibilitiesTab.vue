<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Check, ChevronRight, Download, FileSignature } from '@lucide/vue';
import EmptyState from '@/components/EmptyState.vue';
import StatusBadge from '@/components/StatusBadge.vue';

export type ResponsibilitySummary = {
    id: number;
    public_id: string;
    document_number: string | null;
    status: { value: string; label: string; color: string };
    receiver_name: string;
    grantor_name: string;
    issued_at: string | null;
    has_signed_pdf: boolean;
    has_physical_copy: boolean;
    asset?: { public_id: string; internal_code: string; name: string } | null;
};

withDefaults(
    defineProps<{
        responsibilities: ResponsibilitySummary[];
        context?: 'asset' | 'responsible';
        emptyMessage?: string;
    }>(),
    {
        context: 'asset',
        emptyMessage: 'Todavía no hay responsivas registradas.',
    },
);

function formatDate(value: string | null): string {
    if (!value) {
        return '—';
    }

    return new Intl.DateTimeFormat('es-MX', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    }).format(new Date(`${value}T00:00:00`));
}
</script>

<template>
    <EmptyState
        v-if="responsibilities.length === 0"
        :icon="FileSignature"
        :title="emptyMessage"
    />

    <ul
        v-else
        class="divide-y divide-border overflow-hidden rounded-xl border border-border bg-card shadow-[var(--shadow-soft)]"
    >
        <li
            v-for="responsibility in responsibilities"
            :key="responsibility.id"
            class="flex items-stretch"
        >
            <Link
                :href="`/responsivas/${responsibility.public_id}`"
                class="flex min-h-14 min-w-0 flex-1 items-center gap-3 py-2.5 pr-2 pl-4 transition-colors duration-[var(--dur-micro)] outline-none hover:bg-accent focus-visible:bg-accent"
            >
                <span class="min-w-0 flex-1">
                    <span
                        class="flex flex-wrap items-center gap-x-2 gap-y-1 text-sm font-medium text-foreground"
                    >
                        <span class="truncate">{{
                            context === 'asset'
                                ? responsibility.receiver_name
                                : (responsibility.asset?.name ?? '—')
                        }}</span>
                        <StatusBadge
                            :label="responsibility.status.label"
                            :color="responsibility.status.color"
                        />
                    </span>
                    <span
                        class="mt-0.5 block truncate text-[13px] text-muted-foreground tabular-nums"
                    >
                        {{ formatDate(responsibility.issued_at) }}
                        <template
                            v-if="
                                context === 'responsible' &&
                                responsibility.asset
                            "
                        >
                            ·
                            <span class="font-mono text-xs">{{
                                responsibility.asset.internal_code
                            }}</span></template
                        >
                        <template v-if="responsibility.document_number">
                            · {{ responsibility.document_number }}</template
                        >
                        · Otorgó {{ responsibility.grantor_name }}
                    </span>
                    <span
                        v-if="
                            responsibility.has_signed_pdf ||
                            responsibility.has_physical_copy
                        "
                        class="mt-1 flex flex-wrap gap-x-3 gap-y-0.5 text-xs text-muted-foreground"
                    >
                        <span
                            v-if="responsibility.has_signed_pdf"
                            class="inline-flex items-center gap-1"
                        >
                            <Check
                                class="size-3.5 text-success"
                                stroke-width="2"
                            />
                            Firma digital
                        </span>
                        <span
                            v-if="responsibility.has_physical_copy"
                            class="inline-flex items-center gap-1"
                        >
                            <Check
                                class="size-3.5 text-success"
                                stroke-width="2"
                            />
                            Copia física
                        </span>
                    </span>
                </span>
                <ChevronRight
                    class="size-4 shrink-0 text-ink-3"
                    stroke-width="1.75"
                    aria-hidden="true"
                />
            </Link>
            <a
                :href="`/responsivas/${responsibility.public_id}/pdf`"
                target="_blank"
                rel="noopener"
                class="grid w-12 shrink-0 place-items-center border-l border-border text-muted-foreground transition-colors duration-[var(--dur-micro)] outline-none hover:bg-accent hover:text-foreground focus-visible:bg-accent"
                :aria-label="`Descargar PDF de la responsiva de ${responsibility.receiver_name}`"
                title="Descargar PDF"
            >
                <Download class="size-4" stroke-width="1.75" />
            </a>
        </li>
    </ul>
</template>
