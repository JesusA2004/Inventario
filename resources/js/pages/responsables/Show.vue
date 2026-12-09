<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Boxes, FileSignature, Laptop, Mail, MapPin, Phone } from '@lucide/vue';
import { computed } from 'vue';
import EmptyState from '@/components/EmptyState.vue';
import IconTile from '@/components/IconTile.vue';
import PersonAvatar from '@/components/PersonAvatar.vue';
import ResponsibilitiesTab from '@/components/responsibilities/ResponsibilitiesTab.vue';
import type { ResponsibilitySummary } from '@/components/responsibilities/ResponsibilitiesTab.vue';
import StatusBadge from '@/components/StatusBadge.vue';

type ResponsibleDetail = {
    id: number;
    full_name: string;
    position: string | null;
    email: string | null;
    phone: string | null;
    active: boolean;
    company: { id: number; name: string } | null;
    branch: { id: number; name: string } | null;
    department: { id: number; name: string } | null;
};

type AssetInCharge = {
    public_id: string;
    internal_code: string;
    name: string;
    asset_type: string | null;
    brand: string | null;
    status: { value: string; label: string; color: string };
};

const props = defineProps<{
    responsible: ResponsibleDetail;
    assets: AssetInCharge[];
    responsibilities: ResponsibilitySummary[];
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'Responsables', href: '/responsables' }] },
});

const place = computed(() =>
    [
        props.responsible.company?.name,
        props.responsible.branch?.name,
        props.responsible.department?.name,
    ]
        .filter(Boolean)
        .join(' · '),
);
</script>

<template>
    <Head :title="responsible.full_name" />

    <div class="flex w-full flex-col gap-5 md:gap-6">
        <header
            class="flex flex-col gap-4 rounded-2xl border border-border bg-card p-5 shadow-[var(--shadow-soft)] sm:flex-row sm:items-center sm:p-6"
        >
            <PersonAvatar
                :name="responsible.full_name"
                :muted="!responsible.active"
                size="lg"
                class="tile-pop size-16 text-lg"
            />
            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-2">
                    <h1
                        class="text-[1.6rem] leading-tight font-semibold tracking-tight text-foreground"
                    >
                        {{ responsible.full_name }}
                    </h1>
                    <StatusBadge
                        :label="responsible.active ? 'Activo' : 'Inactivo'"
                        :color="responsible.active ? 'green' : 'gray'"
                    />
                </div>
                <p
                    v-if="responsible.position"
                    class="truncate text-sm text-muted-foreground"
                >
                    {{ responsible.position }}
                </p>
                <p
                    v-if="place"
                    class="mt-1 flex items-center gap-1.5 text-sm text-ink-3"
                >
                    <MapPin class="size-3.5 shrink-0" aria-hidden="true" />
                    <span class="truncate">{{ place }}</span>
                </p>
            </div>
            <div class="flex flex-wrap gap-2 sm:justify-end">
                <component
                    :is="responsible.email ? 'a' : 'span'"
                    :href="
                        responsible.email
                            ? `mailto:${responsible.email}`
                            : undefined
                    "
                    class="inline-flex min-h-11 max-w-full items-center gap-2 rounded-xl bg-p-sky px-3 text-sm text-p-sky-ink"
                    :title="responsible.email ?? 'Sin correo'"
                >
                    <Mail class="size-4 shrink-0" aria-hidden="true" />
                    <span class="truncate">{{
                        responsible.email ?? 'Sin correo'
                    }}</span>
                </component>
                <component
                    :is="responsible.phone ? 'a' : 'span'"
                    :href="
                        responsible.phone
                            ? `tel:${responsible.phone}`
                            : undefined
                    "
                    class="inline-flex min-h-11 items-center gap-2 rounded-xl bg-p-mint px-3 text-sm text-p-mint-ink"
                >
                    <Phone class="size-4 shrink-0" aria-hidden="true" />
                    {{ responsible.phone ?? 'Sin teléfono' }}
                </component>
            </div>
        </header>

        <section class="flex flex-col gap-3" aria-labelledby="equipos">
            <h2
                id="equipos"
                class="flex items-center gap-2.5 text-lg font-semibold text-foreground"
            >
                <IconTile :icon="Boxes" tone="sky" size="sm" />
                Equipos actuales
                <span
                    class="rounded-full bg-card px-2.5 py-0.5 text-sm font-semibold text-muted-foreground tabular-nums shadow-[var(--shadow-soft)]"
                    >{{ assets.length }}</span
                >
            </h2>
            <EmptyState
                v-if="assets.length === 0"
                title="Sin equipos asignados"
                :icon="Boxes"
                tone="sky"
            />
            <div
                v-else
                class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4"
            >
                <Link
                    v-for="asset in assets"
                    :key="asset.public_id"
                    :href="`/activos/${asset.public_id}`"
                    class="lift flex items-center gap-3 rounded-2xl border border-border bg-card p-4 shadow-[var(--shadow-soft)] outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50"
                >
                    <IconTile :icon="Laptop" tone="sky" size="lg" />
                    <span class="min-w-0 flex-1">
                        <span
                            class="block truncate font-semibold text-foreground"
                        >
                            {{ asset.name }}
                        </span>
                        <span
                            class="block truncate font-mono text-xs text-muted-foreground"
                        >
                            {{ asset.internal_code }}
                        </span>
                        <span class="block truncate text-xs text-ink-3">
                            {{
                                [asset.asset_type, asset.brand]
                                    .filter(Boolean)
                                    .join(' · ')
                            }}
                        </span>
                    </span>
                    <StatusBadge
                        :label="asset.status.label"
                        :color="asset.status.color"
                        class="shrink-0 self-start"
                    />
                </Link>
            </div>
        </section>

        <section class="flex flex-col gap-3" aria-labelledby="responsivas">
            <h2
                id="responsivas"
                class="flex items-center gap-2.5 text-lg font-semibold text-foreground"
            >
                <IconTile :icon="FileSignature" tone="aqua" size="sm" />
                Responsivas
            </h2>
            <ResponsibilitiesTab
                :responsibilities="responsibilities"
                context="responsible"
                empty-message="Sin responsivas registradas."
            />
        </section>
    </div>
</template>
