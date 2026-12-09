<script setup lang="ts">
import { Head, Link, router, setLayoutProps, useForm } from '@inertiajs/vue3';
import {
    Boxes,
    CircleCheck,
    CircleDashed,
    CircleX,
    ClipboardCheck,
    Flag,
    MapPin,
    PenLine,
    QrCode,
    TriangleAlert,
    UserRound,
} from '@lucide/vue';
import type { LucideIcon } from '@lucide/vue';
import { computed, ref } from 'vue';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import EmptyState from '@/components/EmptyState.vue';
import InputError from '@/components/InputError.vue';
import PageHeader from '@/components/PageHeader.vue';
import ProgressRing from '@/components/rondas/ProgressRing.vue';
import StatCard from '@/components/StatCard.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import { statusColorClass } from '@/lib/statusColors';
import { cn } from '@/lib/utils';

type AuditItem = {
    id: number;
    status: { value: string; label: string; color: string };
    comment: string | null;
    checked_by: string | null;
    asset: {
        id: number;
        public_id: string;
        internal_code: string;
        name: string;
        expected_branch: string | null;
        expected_department: string | null;
        expected_responsible: string | null;
    };
    found_branch: string | null;
    found_department: string | null;
    found_responsible: string | null;
};

const props = defineProps<{
    audit: {
        id: number;
        name: string;
        status: { value: string; label: string; color: string };
        started_at: string;
        finished_at: string | null;
        company: string | null;
        branch: string | null;
        department: string | null;
    };
    items: AuditItem[];
    stats: {
        total: number;
        found: number;
        pending: number;
        missing: number;
        differences: number;
        percent: number;
    };
    itemStatusOptions: { value: string; label: string; color: string }[];
}>();

setLayoutProps({
    breadcrumbs: [
        { title: 'Auditorías', href: '/auditorias' },
        { title: props.audit.name, href: `/auditorias/${props.audit.id}` },
    ],
});

type Filter =
    'all' | 'pendiente' | 'encontrado' | 'no_encontrado' | 'diferencias';

const filter = ref<Filter>('all');

const isDifference = (i: AuditItem) =>
    !['pendiente', 'encontrado'].includes(i.status.value);

const filterOptions = computed<
    Array<{ value: Filter; label: string; count: number }>
>(() => {
    const count = (fn: (i: AuditItem) => boolean) =>
        props.items.filter(fn).length;

    return [
        { value: 'all', label: 'Todos', count: props.items.length },
        {
            value: 'pendiente',
            label: 'Pendientes',
            count: count((i) => i.status.value === 'pendiente'),
        },
        {
            value: 'encontrado',
            label: 'Encontrados',
            count: count((i) => i.status.value === 'encontrado'),
        },
        {
            value: 'no_encontrado',
            label: 'No encontrados',
            count: count((i) => i.status.value === 'no_encontrado'),
        },
        {
            value: 'diferencias',
            label: 'Con diferencias',
            count: count(isDifference),
        },
    ];
});

const itemIcons: Record<string, LucideIcon> = {
    pendiente: CircleDashed,
    encontrado: CircleCheck,
    no_encontrado: CircleX,
};

const filteredItems = computed(() => {
    if (filter.value === 'all') {
        return props.items;
    }

    if (filter.value === 'diferencias') {
        return props.items.filter(isDifference);
    }

    return props.items.filter((i) => i.status.value === filter.value);
});

const markDialogItem = ref<AuditItem | null>(null);
const markForm = useForm({
    asset_public_id: '',
    status: 'encontrado',
    comment: '',
});

function openMark(item: AuditItem) {
    markDialogItem.value = item;
    markForm.asset_public_id = item.asset.public_id;
    markForm.status =
        item.status.value === 'pendiente' ? 'encontrado' : item.status.value;
    markForm.comment = item.comment ?? '';
}

function submitMark() {
    markForm.post(`/auditorias/${props.audit.id}/marcar`, {
        preserveScroll: true,
        onSuccess: () => (markDialogItem.value = null),
    });
}

const finishConfirmOpen = ref(false);
const finishing = ref(false);

function finishAudit() {
    finishing.value = true;
    router.post(
        `/auditorias/${props.audit.id}/finalizar`,
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                finishing.value = false;
                finishConfirmOpen.value = false;
            },
        },
    );
}
</script>

<template>
    <Head :title="audit.name" />

    <div class="flex w-full flex-col gap-6">
        <PageHeader :title="audit.name">
            <template v-if="audit.status.value === 'en_progreso'" #actions>
                <div class="flex items-center gap-2">
                    <Button
                        as-child
                        class="h-11 flex-1 rounded-xl px-5 sm:flex-none"
                    >
                        <Link :href="`/escanear?audit_id=${audit.id}`">
                            <QrCode />
                            Escanear
                        </Link>
                    </Button>
                    <Button
                        variant="outline"
                        class="h-11 rounded-xl"
                        @click="finishConfirmOpen = true"
                    >
                        <Flag />
                        Finalizar
                    </Button>
                </div>
            </template>
        </PageHeader>

        <section
            class="relative flex flex-col items-center gap-5 overflow-hidden rounded-2xl border border-border bg-card p-4 shadow-[var(--shadow-soft)] sm:flex-row sm:p-6"
        >
            <span
                aria-hidden="true"
                class="pointer-events-none absolute -top-16 -left-16 size-48 rounded-full bg-p-aqua opacity-70 blur-3xl"
            />
            <ProgressRing
                :value="stats.total - stats.pending"
                :max="stats.total"
                :size="120"
                class="relative"
            />
            <div class="relative flex min-w-0 flex-1 flex-col gap-3">
                <div class="flex flex-wrap items-center gap-2">
                    <StatusBadge
                        :label="audit.status.label"
                        :color="audit.status.color"
                    />
                    <span
                        class="inline-flex min-w-0 items-center gap-1 text-sm text-muted-foreground"
                    >
                        <MapPin class="size-4 shrink-0" />
                        <span class="truncate"
                            >{{ audit.company }} · {{ audit.branch
                            }}<span v-if="audit.department">
                                · {{ audit.department }}</span
                            ></span
                        >
                    </span>
                </div>
                <div class="grid w-full grid-cols-2 gap-3 lg:grid-cols-4">
                    <StatCard
                        title="Esperados"
                        :value="stats.total"
                        :icon="Boxes"
                        tone="sky"
                    />
                    <StatCard
                        title="Encontrados"
                        :value="stats.found"
                        :icon="CircleCheck"
                        tone="mint"
                    />
                    <StatCard
                        title="Faltantes"
                        :value="stats.missing"
                        :icon="CircleX"
                        tone="rose"
                    />
                    <StatCard
                        title="Diferencias"
                        :value="stats.differences"
                        :icon="TriangleAlert"
                        tone="lemon"
                    />
                </div>
            </div>
        </section>

        <div
            class="-mx-1 flex gap-2 overflow-x-auto px-1 pb-1"
            role="radiogroup"
            aria-label="Filtrar activos"
        >
            <button
                v-for="option in filterOptions"
                :key="option.value"
                type="button"
                role="radio"
                :aria-checked="filter === option.value"
                :class="
                    cn(
                        'inline-flex h-10 shrink-0 items-center gap-2 rounded-full border px-4 text-sm transition-colors',
                        filter === option.value
                            ? 'border-transparent bg-p-aqua font-medium text-p-aqua-ink'
                            : 'border-border bg-card text-muted-foreground hover:text-foreground',
                    )
                "
                @click="filter = option.value"
            >
                {{ option.label }}
                <span class="font-semibold tabular-nums">{{
                    option.count
                }}</span>
            </button>
        </div>

        <ul
            v-if="filteredItems.length > 0"
            class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4"
        >
            <li
                v-for="item in filteredItems"
                :key="item.id"
                class="lift flex items-center gap-3 rounded-2xl border border-border bg-card p-3 shadow-[var(--shadow-soft)]"
            >
                <span
                    :class="
                        cn(
                            'icon-tile grid size-10 shrink-0 place-items-center rounded-xl',
                            statusColorClass(item.status.color),
                        )
                    "
                    aria-hidden="true"
                >
                    <component
                        :is="itemIcons[item.status.value] ?? TriangleAlert"
                        class="size-5"
                    />
                </span>
                <div class="min-w-0 flex-1">
                    <p class="truncate font-medium text-foreground">
                        {{ item.asset.name }}
                    </p>
                    <p
                        class="flex items-center gap-2 truncate text-xs text-muted-foreground"
                    >
                        <span class="font-mono">{{
                            item.asset.internal_code
                        }}</span>
                        <span>· {{ item.status.label }}</span>
                    </p>
                </div>
                <Button
                    variant="ghost"
                    class="h-11 shrink-0 rounded-xl px-3"
                    @click="openMark(item)"
                >
                    <PenLine />
                    Marcar
                </Button>
            </li>
        </ul>
        <EmptyState v-else :icon="ClipboardCheck" title="Nada en este filtro" />
    </div>

    <Dialog
        :open="!!markDialogItem"
        @update:open="(value) => !value && (markDialogItem = null)"
    >
        <DialogContent class="sm:max-w-sm">
            <DialogHeader>
                <DialogTitle>{{ markDialogItem?.asset.name }}</DialogTitle>
            </DialogHeader>
            <form class="space-y-4" @submit.prevent="submitMark">
                <div
                    v-if="markDialogItem"
                    class="space-y-1.5 rounded-xl bg-p-aqua/60 p-3 text-xs"
                >
                    <p class="flex items-center gap-2">
                        <MapPin class="size-3.5 shrink-0 text-p-aqua-ink" />
                        {{ markDialogItem.asset.expected_branch }} ·
                        {{
                            markDialogItem.asset.expected_department ??
                            'sin área'
                        }}
                    </p>
                    <p class="flex items-center gap-2">
                        <UserRound class="size-3.5 shrink-0 text-p-aqua-ink" />
                        {{
                            markDialogItem.asset.expected_responsible ??
                            'sin asignar'
                        }}
                    </p>
                </div>
                <div class="grid gap-2">
                    <Label>Resultado</Label>
                    <Select v-model="markForm.status">
                        <SelectTrigger class="w-full"
                            ><SelectValue
                        /></SelectTrigger>
                        <SelectContent>
                            <SelectItem
                                v-for="option in itemStatusOptions.filter(
                                    (o) => o.value !== 'pendiente',
                                )"
                                :key="option.value"
                                :value="option.value"
                            >
                                {{ option.label }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    <InputError :message="markForm.errors.status" />
                </div>
                <div class="grid gap-2">
                    <Label for="mark-comment">Comentario</Label>
                    <Textarea
                        id="mark-comment"
                        v-model="markForm.comment"
                        rows="2"
                    />
                    <InputError :message="markForm.errors.comment" />
                </div>
                <DialogFooter>
                    <Button
                        type="submit"
                        class="h-11 rounded-xl"
                        :disabled="markForm.processing"
                    >
                        <Spinner v-if="markForm.processing" class="mr-1" />
                        Guardar
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>

    <ConfirmDialog
        :open="finishConfirmOpen"
        title="¿Finalizar esta auditoría?"
        description="Los activos pendientes se marcarán automáticamente como no encontrados."
        confirm-text="Finalizar"
        :loading="finishing"
        @update:open="(value) => (finishConfirmOpen = value)"
        @confirm="finishAudit"
    />
</template>
