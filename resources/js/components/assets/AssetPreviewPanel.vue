<script setup lang="ts">
import {
    ArrowUpRight,
    Check,
    ChevronDown,
    ChevronUp,
    Copy,
    Pencil,
    Printer,
    X,
} from '@lucide/vue';
import { useClipboard } from '@vueuse/core';
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import {
    assetTypeIcon,
    formatShortDate,
    personInitials,
} from '@/components/assets/assetList';
import StatusBadge from '@/components/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import type { AssetListItem } from '@/types/assets';

/**
 * Panel lateral de detalle (escritorio): resumen del activo sin salir del
 * listado. Pinta al instante con los datos de la fila y completa fotos,
 * garantía, préstamo y último movimiento con GET /activos/{id}/resumen.
 */
type Summary = {
    photos: { id: number; url: string }[];
    warranty: {
        value: string;
        label: string;
        color: string;
        hasta: string | null;
        dias_restantes: number | null;
    };
    active_loan: {
        assigned_to: string | null;
        loan_date: string;
        expected_return_date: string | null;
    } | null;
    last_movement: {
        type_label: string;
        user: string | null;
        created_at: string | null;
    } | null;
    notes: string | null;
};

const props = defineProps<{
    asset: AssetListItem;
    /** Posición (desde 1) dentro de la página y total, para "3 de 20". */
    position: number;
    total: number;
    canEdit: boolean;
}>();

const emit = defineEmits<{
    close: [];
    prev: [];
    next: [];
    visit: [asset: AssetListItem];
    edit: [asset: AssetListItem];
    label: [asset: AssetListItem];
}>();

// Resúmenes ya consultados en esta visita: volver a un activo es inmediato.
const cache = new Map<string, Summary>();
const summary = ref<Summary | null>(null);
const loading = ref(false);
const failed = ref(false);
const photoIndex = ref(0);
let controller: AbortController | null = null;

async function load(publicId: string) {
    controller?.abort();
    photoIndex.value = 0;
    failed.value = false;

    const cached = cache.get(publicId);

    if (cached) {
        summary.value = cached;
        loading.value = false;

        return;
    }

    summary.value = null;
    loading.value = true;
    controller = new AbortController();

    try {
        const response = await fetch(`/activos/${publicId}/resumen`, {
            credentials: 'same-origin',
            signal: controller.signal,
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
        });

        if (!response.ok) {
            throw new Error(String(response.status));
        }

        const data = (await response.json()) as Summary;
        cache.set(publicId, data);

        if (props.asset.public_id === publicId) {
            summary.value = data;
            loading.value = false;
        }
    } catch (error) {
        if ((error as Error).name === 'AbortError') {
            return;
        }

        if (props.asset.public_id === publicId) {
            failed.value = true;
            loading.value = false;
        }
    }
}

watch(() => props.asset.public_id, load, { immediate: true });
onBeforeUnmount(() => controller?.abort());

const photos = computed(() => {
    if (summary.value?.photos.length) {
        return summary.value.photos.map((photo) => photo.url);
    }

    return props.asset.photo_url ? [props.asset.photo_url] : [];
});
const currentPhoto = computed(
    () => photos.value[photoIndex.value] ?? photos.value[0] ?? null,
);
const typeIcon = computed(() => assetTypeIcon(props.asset.assetType?.name));

const subtitle = computed(() =>
    [props.asset.assetType?.name, props.asset.brand?.name, props.asset.model]
        .filter(Boolean)
        .join(' · '),
);

const { copy, copied } = useClipboard({ copiedDuring: 1500, legacy: true });

const warrantyText = computed(() => {
    const warranty = summary.value?.warranty;

    if (!warranty || !warranty.hasta) {
        return 'Sin garantía';
    }

    return `${warranty.label.replace('Garantía ', '')} · ${formatShortDate(warranty.hasta)}`;
});

const facts = computed(() => [
    { label: 'Tipo', value: props.asset.assetType?.name ?? '—' },
    { label: 'Marca', value: props.asset.brand?.name ?? '—' },
    { label: 'Modelo', value: props.asset.model ?? '—' },
    { label: 'Serie', value: props.asset.serial_number ?? '—', nums: true },
    { label: 'Adquirido', value: formatShortDate(props.asset.acquired_at) },
    {
        label: 'Última revisión',
        value: props.asset.last_reviewed_at
            ? formatShortDate(props.asset.last_reviewed_at)
            : 'Sin revisar',
    },
]);
</script>

<template>
    <aside
        aria-label="Detalle del activo"
        class="fixed top-16 right-0 bottom-0 z-30 flex w-[420px] max-w-full flex-col border-l border-border bg-card shadow-[var(--shadow-overlay)]"
    >
        <header
            class="flex h-12 shrink-0 items-center gap-1 border-b border-border pr-2 pl-4"
        >
            <p class="text-[13px] text-muted-foreground tabular-nums">
                {{ position }} de {{ total }}
            </p>
            <div class="ml-auto flex items-center gap-0.5">
                <Button
                    variant="ghost"
                    size="icon-sm"
                    aria-label="Activo anterior (flecha arriba)"
                    :disabled="position <= 1"
                    @click="emit('prev')"
                >
                    <ChevronUp class="size-4" stroke-width="1.75" />
                </Button>
                <Button
                    variant="ghost"
                    size="icon-sm"
                    aria-label="Activo siguiente (flecha abajo)"
                    :disabled="position >= total"
                    @click="emit('next')"
                >
                    <ChevronDown class="size-4" stroke-width="1.75" />
                </Button>
                <Button
                    variant="ghost"
                    size="icon-sm"
                    aria-label="Cerrar panel (Esc)"
                    @click="emit('close')"
                >
                    <X class="size-4" stroke-width="1.75" />
                </Button>
            </div>
        </header>

        <div class="flex-1 overflow-y-auto overscroll-contain">
            <div class="flex flex-col gap-5 p-4">
                <!-- Foto proporcionada; sin foto, el ícono de la categoría -->
                <div class="flex flex-col gap-2">
                    <div
                        class="grid w-full place-items-center overflow-hidden rounded-lg border border-border bg-muted text-ink-3"
                        :class="currentPhoto ? 'aspect-[16/10]' : 'h-28'"
                    >
                        <img
                            v-if="currentPhoto"
                            :key="currentPhoto"
                            :src="currentPhoto"
                            :alt="`Foto de ${asset.name}`"
                            class="size-full object-contain"
                        />
                        <component
                            :is="typeIcon"
                            v-else
                            class="size-7"
                            stroke-width="1.5"
                        />
                    </div>
                    <ul v-if="photos.length > 1" class="flex gap-1.5">
                        <li v-for="(photo, index) in photos" :key="photo">
                            <button
                                type="button"
                                class="block size-11 overflow-hidden rounded-md border bg-muted outline-none focus-visible:ring-2 focus-visible:ring-ring"
                                :class="
                                    index === photoIndex
                                        ? 'border-primary'
                                        : 'border-border opacity-70 hover:opacity-100'
                                "
                                :aria-label="`Ver foto ${index + 1}`"
                                :aria-pressed="index === photoIndex"
                                @click="photoIndex = index"
                            >
                                <img
                                    :src="photo"
                                    alt=""
                                    loading="lazy"
                                    class="size-full object-cover"
                                />
                            </button>
                        </li>
                    </ul>
                </div>

                <div class="flex flex-col gap-2">
                    <div>
                        <h2
                            class="text-[17px] leading-snug font-semibold tracking-tight text-foreground"
                        >
                            {{ asset.name }}
                        </h2>
                        <p
                            v-if="subtitle"
                            class="mt-0.5 text-[13px] text-muted-foreground"
                        >
                            {{ subtitle }}
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <button
                            type="button"
                            class="inline-flex h-6 items-center gap-1.5 rounded-md bg-muted px-2 text-xs font-medium text-foreground/85 tabular-nums outline-none hover:bg-accent focus-visible:ring-2 focus-visible:ring-ring"
                            :aria-label="`Copiar código ${asset.internal_code}`"
                            @click="copy(asset.internal_code)"
                        >
                            {{ asset.internal_code }}
                            <component
                                :is="copied ? Check : Copy"
                                class="size-3 text-muted-foreground"
                                stroke-width="1.75"
                            />
                        </button>
                        <StatusBadge
                            v-if="asset.status"
                            :label="asset.status.label"
                            :color="asset.status.color"
                        />
                        <StatusBadge
                            v-if="!asset.in_inventory"
                            label="Dado de baja"
                            color="red"
                        />
                    </div>
                </div>

                <section class="flex flex-col gap-2">
                    <h3 class="panel-label">Asignación</h3>
                    <div
                        class="flex items-center gap-3 rounded-lg border border-border px-3 py-2.5"
                    >
                        <template v-if="asset.currentResponsible">
                            <span
                                aria-hidden="true"
                                class="grid size-8 shrink-0 place-items-center rounded-full bg-muted text-xs font-semibold text-muted-foreground"
                                >{{
                                    personInitials(
                                        asset.currentResponsible.full_name,
                                    )
                                }}</span
                            >
                            <div class="min-w-0">
                                <p class="truncate text-sm font-medium">
                                    {{ asset.currentResponsible.full_name }}
                                </p>
                                <p class="text-xs text-muted-foreground">
                                    Responsable actual
                                </p>
                            </div>
                        </template>
                        <p v-else class="text-sm text-muted-foreground">
                            Sin responsable asignado
                        </p>
                    </div>
                    <p
                        v-if="summary?.active_loan"
                        class="flex items-start gap-2 rounded-lg border border-border px-3 py-2 text-[13px]"
                    >
                        <span
                            aria-hidden="true"
                            class="mt-1.5 size-1.5 shrink-0 rounded-full bg-warning"
                        />
                        <span>
                            En préstamo<template
                                v-if="summary.active_loan.assigned_to"
                            >
                                a
                                {{ summary.active_loan.assigned_to }}</template
                            ><template
                                v-if="summary.active_loan.expected_return_date"
                            >
                                · regresa
                                {{
                                    formatShortDate(
                                        summary.active_loan
                                            .expected_return_date,
                                    )
                                }}</template
                            >
                        </span>
                    </p>
                </section>

                <section class="flex flex-col gap-2">
                    <h3 class="panel-label">Ubicación</h3>
                    <dl class="panel-facts">
                        <div>
                            <dt>Empresa</dt>
                            <dd>{{ asset.company?.name ?? '—' }}</dd>
                        </div>
                        <div>
                            <dt>Sucursal</dt>
                            <dd>{{ asset.branch?.name ?? '—' }}</dd>
                        </div>
                        <div>
                            <dt>Área</dt>
                            <dd>{{ asset.department?.name ?? '—' }}</dd>
                        </div>
                    </dl>
                </section>

                <section class="flex flex-col gap-2">
                    <h3 class="panel-label">Datos</h3>
                    <dl class="panel-facts">
                        <div v-for="fact in facts" :key="fact.label">
                            <dt>{{ fact.label }}</dt>
                            <dd :class="fact.nums && 'tabular-nums'">
                                {{ fact.value }}
                            </dd>
                        </div>
                        <div>
                            <dt>Garantía</dt>
                            <dd>
                                <span
                                    v-if="loading"
                                    class="skeleton block h-4 w-28"
                                />
                                <template v-else-if="summary">{{
                                    warrantyText
                                }}</template>
                                <template v-else>—</template>
                            </dd>
                        </div>
                        <div>
                            <dt>Último movimiento</dt>
                            <dd>
                                <span
                                    v-if="loading"
                                    class="skeleton block h-4 w-36"
                                />
                                <template v-else-if="summary?.last_movement">
                                    {{ summary.last_movement.type_label }} ·
                                    {{
                                        formatShortDate(
                                            summary.last_movement.created_at,
                                        )
                                    }}
                                </template>
                                <template v-else>—</template>
                            </dd>
                        </div>
                    </dl>
                </section>

                <section v-if="summary?.notes" class="flex flex-col gap-2">
                    <h3 class="panel-label">Notas</h3>
                    <p
                        class="text-[13px] leading-relaxed text-muted-foreground"
                    >
                        {{ summary.notes }}
                    </p>
                </section>

                <p v-if="failed" class="text-xs text-muted-foreground">
                    No se pudo cargar el detalle completo.
                    <button
                        type="button"
                        class="font-medium text-primary hover:underline"
                        @click="load(asset.public_id)"
                    >
                        Reintentar
                    </button>
                </p>
            </div>
        </div>

        <footer
            class="flex shrink-0 items-center gap-2 border-t border-border p-3"
        >
            <Button class="flex-1" @click="emit('visit', asset)">
                <ArrowUpRight class="size-4" stroke-width="1.75" />
                Abrir ficha
            </Button>
            <Button
                v-if="canEdit"
                variant="outline"
                @click="emit('edit', asset)"
            >
                <Pencil class="size-4" stroke-width="1.75" />
                Editar
            </Button>
            <Button
                variant="outline"
                aria-label="Imprimir etiqueta"
                @click="emit('label', asset)"
            >
                <Printer class="size-4" stroke-width="1.75" />
                Etiqueta
            </Button>
        </footer>
    </aside>
</template>

<style scoped>
.panel-label {
    font-size: 0.75rem;
    font-weight: 500;
    color: var(--muted-foreground);
}
.panel-facts {
    display: flex;
    flex-direction: column;
    border: 1px solid var(--border);
    border-radius: var(--radius);
    font-size: 0.8125rem;
}
.panel-facts > div {
    display: flex;
    align-items: baseline;
    justify-content: space-between;
    gap: 1rem;
    padding: 0.5rem 0.75rem;
}
.panel-facts > div + div {
    border-top: 1px solid var(--border);
}
.panel-facts dt {
    flex-shrink: 0;
    color: var(--muted-foreground);
}
.panel-facts dd {
    min-width: 0;
    overflow-wrap: anywhere;
    text-align: right;
    color: var(--foreground);
}
</style>
