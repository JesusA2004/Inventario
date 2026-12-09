<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    CalendarDays,
    CircleCheck,
    CircleSlash,
    ClipboardCheck,
    Layers,
    MapPin,
    Plus,
    Timer,
} from '@lucide/vue';
import { ref } from 'vue';
import EmptyState from '@/components/EmptyState.vue';
import IconTile from '@/components/IconTile.vue';
import PageHeader from '@/components/PageHeader.vue';
import Pager from '@/components/Pager.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';
import type { Paginated } from '@/types/assets';

type Audit = {
    id: number;
    name: string;
    status: string;
    started_at: string;
    finished_at: string | null;
    company: { name: string } | null;
    branch: { name: string } | null;
    department: { name: string } | null;
    items_count: number;
    found_count: number;
    pending_count: number;
};

const props = defineProps<{
    audits: Paginated<Audit>;
    filters: { status?: string };
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'Auditorías', href: '/auditorias' }] },
});

const status = ref(props.filters.status ?? 'all');

function applyFilters() {
    router.get(
        '/auditorias',
        { status: status.value !== 'all' ? status.value : undefined },
        { preserveState: true, replace: true },
    );
}

const statusOptions = [
    { value: 'all', label: 'Todas', icon: Layers },
    { value: 'en_progreso', label: 'En progreso', icon: Timer },
    { value: 'finalizada', label: 'Finalizada', icon: CircleCheck },
    { value: 'cancelada', label: 'Cancelada', icon: CircleSlash },
];

function selectStatus(value: string) {
    if (status.value === value) {
        return;
    }

    status.value = value;
    applyFilters();
}

function percent(audit: Audit): number {
    return audit.items_count > 0
        ? Math.round((audit.found_count / audit.items_count) * 100)
        : 0;
}

const statusLabels: Record<string, { label: string; color: string }> = {
    en_progreso: { label: 'En progreso', color: 'blue' },
    finalizada: { label: 'Finalizada', color: 'green' },
    cancelada: { label: 'Cancelada', color: 'slate' },
};

function formatDate(value: string): string {
    return new Intl.DateTimeFormat('es-MX', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    }).format(new Date(value));
}
</script>

<template>
    <Head title="Auditorías" />

    <div class="flex w-full flex-col gap-6">
        <PageHeader
            title="Auditorías"
            description="Levantamientos físicos"
            help-text="Crea una auditoría por sucursal y usa Escanear QR para marcar cada activo como encontrado o reportar una diferencia. Solo se puede escanear dentro de una auditoría 'En progreso'."
            :count="audits.total"
        >
            <template #actions>
                <Button as-child class="h-11 rounded-xl px-5">
                    <Link href="/auditorias/crear">
                        <Plus />
                        Nueva auditoría
                    </Link>
                </Button>
            </template>
        </PageHeader>

        <div
            class="-mx-1 flex gap-2 overflow-x-auto px-1 pb-1"
            role="radiogroup"
            aria-label="Estatus"
        >
            <button
                v-for="option in statusOptions"
                :key="option.value"
                type="button"
                role="radio"
                :aria-checked="status === option.value"
                :class="
                    cn(
                        'inline-flex h-10 shrink-0 items-center gap-2 rounded-full border px-4 text-sm transition-colors',
                        status === option.value
                            ? 'border-transparent bg-p-aqua font-medium text-p-aqua-ink'
                            : 'border-border bg-card text-muted-foreground hover:text-foreground',
                    )
                "
                @click="selectStatus(option.value)"
            >
                <component :is="option.icon" class="size-4" />
                {{ option.label }}
            </button>
        </div>

        <EmptyState
            v-if="audits.data.length === 0"
            :icon="ClipboardCheck"
            title="Aún no hay auditorías"
            description="Inicia una para levantar una sucursal."
        >
            <template #action>
                <Button as-child class="h-11 rounded-xl">
                    <Link href="/auditorias/crear">
                        <Plus />
                        Nueva auditoría
                    </Link>
                </Button>
            </template>
        </EmptyState>

        <template v-else>
            <ul
                class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4"
            >
                <li v-for="audit in audits.data" :key="audit.id">
                    <Link
                        :href="`/auditorias/${audit.id}`"
                        class="lift flex h-full flex-col gap-4 rounded-2xl border border-border bg-card p-4 shadow-[var(--shadow-soft)] focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none sm:p-5"
                    >
                        <div class="flex items-start gap-3">
                            <IconTile :icon="ClipboardCheck" tone="aqua" />
                            <div class="min-w-0 flex-1">
                                <p class="truncate font-semibold">
                                    {{ audit.name }}
                                </p>
                                <p
                                    class="flex items-center gap-1 truncate text-sm text-muted-foreground"
                                >
                                    <MapPin class="size-3.5 shrink-0" />
                                    <span class="truncate"
                                        >{{ audit.branch?.name
                                        }}<span v-if="audit.department">
                                            ·
                                            {{ audit.department.name }}</span
                                        ></span
                                    >
                                </p>
                            </div>
                        </div>
                        <div class="mt-auto space-y-2">
                            <div
                                class="flex items-baseline justify-between text-sm"
                            >
                                <span class="text-muted-foreground"
                                    >Encontrados</span
                                >
                                <span class="font-semibold tabular-nums"
                                    >{{ audit.found_count
                                    }}<span
                                        class="font-normal text-muted-foreground"
                                        >/{{ audit.items_count }}</span
                                    ></span
                                >
                            </div>
                            <div
                                class="h-2 overflow-hidden rounded-full bg-p-slate"
                                role="progressbar"
                                :aria-valuenow="audit.found_count"
                                :aria-valuemin="0"
                                :aria-valuemax="audit.items_count"
                                :aria-label="`${audit.found_count} de ${audit.items_count} encontrados`"
                            >
                                <div
                                    class="h-full rounded-full bg-p-aqua-ink transition-[width] duration-500"
                                    :style="{ width: `${percent(audit)}%` }"
                                />
                            </div>
                        </div>
                        <div
                            class="flex items-center justify-between gap-2 text-xs text-muted-foreground"
                        >
                            <span class="inline-flex items-center gap-1">
                                <CalendarDays class="size-3.5" />
                                {{ formatDate(audit.started_at) }}
                            </span>
                            <StatusBadge
                                :label="
                                    statusLabels[audit.status]?.label ??
                                    audit.status
                                "
                                :color="
                                    statusLabels[audit.status]?.color ?? 'gray'
                                "
                            />
                        </div>
                    </Link>
                </li>
            </ul>
            <Pager :links="audits.links" />
        </template>
    </div>
</template>
