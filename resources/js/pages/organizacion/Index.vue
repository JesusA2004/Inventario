<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import type { LucideIcon } from '@lucide/vue';
import {
    Building2,
    FileText,
    Laptop,
    Layers,
    MapPin,
    Plus,
    RefreshCw,
    Search,
    Store,
    Users,
    X,
} from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import { toast } from 'vue-sonner';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import EmptyState from '@/components/EmptyState.vue';
import IconTile from '@/components/IconTile.vue';
import OrganizationFormDialog from '@/components/organizacion/OrganizationFormDialog.vue';
import OrgRowMenu from '@/components/organizacion/OrgRowMenu.vue';
import PageHeader from '@/components/PageHeader.vue';
import Pager from '@/components/Pager.vue';
import PersonAvatar from '@/components/PersonAvatar.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetHeader,
    SheetTitle,
} from '@/components/ui/sheet';
import { Skeleton } from '@/components/ui/skeleton';
import { getJson } from '@/lib/http';
import { toneInk } from '@/lib/tones';
import type { Tone } from '@/lib/tones';
import { cn } from '@/lib/utils';
import type { Paginated } from '@/types/assets';
import type {
    BranchRow,
    CompanyRow,
    DepartmentRow,
    OrgOptions,
    OrgRow,
    OrgTab as Tab,
    PersonRow,
} from '@/types/organization';

type PersonAsset = {
    public_id: string;
    code: string;
    name: string;
    type: string | null;
    status: { label: string; color: string };
    photo_url: string | null;
};

const props = defineProps<{
    tab: Tab;
    filters: { q: string };
    counts: Record<Tab, number>;
    items: Paginated<OrgRow>;
    lastSync: string | null;
    /** Puede crear, editar y eliminar registros propios. */
    canManage: boolean;
    options: OrgOptions | null;
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Organización', href: '/organizacion' }],
    },
});

const tabs: { key: Tab; label: string; icon: LucideIcon; tone: Tone }[] = [
    { key: 'empresas', label: 'Empresas', icon: Building2, tone: 'slate' },
    { key: 'sucursales', label: 'Sucursales', icon: Store, tone: 'slate' },
    { key: 'areas', label: 'Áreas', icon: Layers, tone: 'slate' },
    { key: 'personas', label: 'Personas', icon: Users, tone: 'slate' },
];

const currentTab = computed(
    () => tabs.find((item) => item.key === props.tab) ?? tabs[0],
);

const placeholders: Record<Tab, string> = {
    empresas: 'Buscar empresa',
    sucursales: 'Buscar sucursal, ciudad o empresa',
    areas: 'Buscar área o empresa',
    personas: 'Buscar nombre, número o puesto',
};

const nf = new Intl.NumberFormat('es-MX');

// Las filas llegan con la forma de la pestaña activa.
const companies = computed(() => props.items.data as CompanyRow[]);
const branches = computed(() => props.items.data as BranchRow[]);
const departments = computed(() => props.items.data as DepartmentRow[]);
const people = computed(() => props.items.data as PersonRow[]);

const syncedAgo = computed(() => {
    if (!props.lastSync) {
        return null;
    }

    const minutes = Math.round(
        (new Date(props.lastSync).getTime() - Date.now()) / 60000,
    );
    const rtf = new Intl.RelativeTimeFormat('es-MX', { numeric: 'auto' });

    if (Math.abs(minutes) < 60) {
        return rtf.format(minutes, 'minute');
    }

    if (Math.abs(minutes) < 60 * 24) {
        return rtf.format(Math.round(minutes / 60), 'hour');
    }

    return rtf.format(Math.round(minutes / 1440), 'day');
});

const syncedAt = computed(() =>
    props.lastSync
        ? new Date(props.lastSync).toLocaleString('es-MX', {
              dateStyle: 'medium',
              timeStyle: 'short',
          })
        : undefined,
);

function visit(tab: Tab, q: string) {
    router.get(
        '/organizacion',
        { tab, ...(q ? { q } : {}) },
        { preserveState: true, preserveScroll: true, replace: true },
    );
}

function selectTab(tab: Tab) {
    if (tab === props.tab) {
        return;
    }

    search.value = '';
    visit(tab, '');
}

// Búsqueda en el servidor, con una pausa corta mientras se escribe.
const search = ref(props.filters.q ?? '');
let timer: ReturnType<typeof setTimeout> | undefined;

watch(search, (value) => {
    clearTimeout(timer);

    if (value.trim() === (props.filters.q ?? '')) {
        return;
    }

    timer = setTimeout(() => visit(props.tab, value.trim()), 300);
});

function initials(name: string): string {
    return name
        .split(/\s+/)
        .filter(Boolean)
        .slice(0, 2)
        .map((part) => part[0])
        .join('')
        .toUpperCase();
}

function place(...parts: (string | null)[]): string {
    return parts.filter(Boolean).join(' / ');
}

// Panel con los activos a cargo de una persona.
const selected = ref<PersonRow | null>(null);
const sheetOpen = ref(false);
const personAssets = ref<PersonAsset[]>([]);
const loadingAssets = ref(false);
const assetsError = ref(false);

async function openPerson(person: PersonRow) {
    selected.value = person;
    sheetOpen.value = true;
    personAssets.value = [];
    assetsError.value = false;
    loadingAssets.value = true;

    try {
        const response = await getJson<{ assets: PersonAsset[] }>(
            `/organizacion/personas/${person.id}/activos`,
        );

        if (selected.value?.id === person.id) {
            personAssets.value = response.assets;
        }
    } catch {
        assetsError.value = true;
    } finally {
        loadingAssets.value = false;
    }
}

const emptyText = computed(() =>
    props.filters.q
        ? `Nada coincide con “${props.filters.q}”`
        : props.canManage
          ? 'Llegan con la siguiente sincronización, o crea uno propio.'
          : 'Llegan con la siguiente sincronización.',
);

// Alta, edición y baja de registros propios. Lo que viene de People no
// muestra acciones y el servidor lo rechaza de todos modos.
const entity: Record<Tab, { create: string; url: string; deleted: string }> = {
    empresas: {
        create: 'Nueva empresa',
        url: '/organizacion/empresas',
        deleted: 'esta empresa',
    },
    sucursales: {
        create: 'Nueva sucursal',
        url: '/organizacion/sucursales',
        deleted: 'esta sucursal',
    },
    areas: {
        create: 'Nueva área',
        url: '/organizacion/areas',
        deleted: 'esta área',
    },
    personas: {
        create: 'Nueva persona',
        url: '/organizacion/personas',
        deleted: 'esta persona',
    },
};

const formOpen = ref(false);
const editing = ref<OrgRow | null>(null);

function openCreate() {
    editing.value = null;
    formOpen.value = true;
}

function openEdit(row: OrgRow) {
    editing.value = row;
    formOpen.value = true;
}

const toDelete = ref<OrgRow | null>(null);
const deleting = ref(false);

function destroy() {
    const row = toDelete.value;

    if (!row) {
        return;
    }

    deleting.value = true;
    router.delete(`${entity[props.tab].url}/${row.id}`, {
        preserveScroll: true,
        // Si está en uso, el servidor explica qué lo ocupa.
        onError: (errors) => {
            toast.error('No se pudo eliminar', {
                description:
                    errors.registro ??
                    Object.values(errors)[0] ??
                    'Inténtalo de nuevo.',
                duration: 9000,
            });
        },
        onFinish: () => {
            deleting.value = false;
            toDelete.value = null;
        },
    });
}
</script>

<template>
    <Head title="Organización" />

    <div class="flex w-full flex-col gap-4 lg:gap-5">
        <PageHeader title="Organización">
            <template #actions>
                <span
                    class="inline-flex h-9 items-center gap-1.5 rounded-full bg-card px-3 text-sm text-muted-foreground shadow-[var(--shadow-soft)]"
                    :title="syncedAt"
                >
                    <RefreshCw class="size-3.5" aria-hidden="true" />
                    People<template v-if="syncedAgo">
                        · {{ syncedAgo }}</template
                    >
                </span>
                <Button
                    v-if="canManage"
                    class="pointer-coarse:h-11"
                    @click="openCreate"
                >
                    <Plus class="size-4" aria-hidden="true" />
                    {{ entity[tab].create }}
                </Button>
            </template>
        </PageHeader>

        <!-- Los totales son también el selector de pestaña. -->
        <div
            role="tablist"
            aria-label="Organización"
            class="grid grid-cols-2 gap-3 lg:grid-cols-4"
        >
            <button
                v-for="item in tabs"
                :key="item.key"
                type="button"
                role="tab"
                :aria-selected="tab === item.key"
                :class="
                    cn(
                        'lift flex min-h-16 items-center gap-3 rounded-xl border bg-card p-3 text-left shadow-[var(--shadow-soft)] outline-none focus-visible:ring-[3px] focus-visible:ring-ring/25 sm:p-4',
                        tab === item.key
                            ? 'border-primary bg-primary-soft'
                            : 'border-border',
                    )
                "
                @click="selectTab(item.key)"
            >
                <IconTile :icon="item.icon" :tone="item.tone" size="lg" />
                <span class="min-w-0">
                    <span
                        class="block text-xl leading-none font-semibold tracking-tight tabular-nums"
                        :class="toneInk[item.tone]"
                    >
                        {{ nf.format(counts[item.key]) }}
                    </span>
                    <span
                        class="mt-1 block truncate text-sm font-medium"
                        :class="
                            tab === item.key
                                ? 'text-foreground'
                                : 'text-muted-foreground'
                        "
                    >
                        {{ item.label }}
                    </span>
                </span>
            </button>
        </div>

        <label class="relative block">
            <span class="sr-only">Buscar</span>
            <Search
                class="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-muted-foreground"
                aria-hidden="true"
            />
            <input
                v-model="search"
                type="search"
                :placeholder="placeholders[tab]"
                class="h-10 w-full rounded-lg border border-input bg-card pr-12 pl-10 text-base text-foreground outline-none placeholder:text-ink-3 focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/20 md:text-sm pointer-coarse:h-11 [&::-webkit-search-cancel-button]:hidden"
            />
            <button
                v-if="search"
                type="button"
                class="absolute top-1/2 right-0.5 flex size-9 -translate-y-1/2 items-center justify-center rounded-md text-ink-3 hover:bg-accent hover:text-foreground"
                aria-label="Limpiar búsqueda"
                @click="search = ''"
            >
                <X class="size-4" />
            </button>
        </label>

        <section :aria-label="currentTab.label">
            <EmptyState
                v-if="items.data.length === 0"
                :title="filters.q ? 'Sin resultados' : 'Aún no hay datos'"
                :description="emptyText"
                :icon="currentTab.icon"
                :tone="currentTab.tone"
            />

            <!-- Empresas -->
            <ul
                v-else-if="tab === 'empresas'"
                class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4"
            >
                <li
                    v-for="company in companies"
                    :key="company.id"
                    :class="
                        cn(
                            'lift flex flex-col overflow-hidden rounded-xl border border-border bg-card shadow-[var(--shadow-soft)]',
                            !company.active && 'opacity-60',
                        )
                    "
                >
                    <div class="flex flex-col gap-4 p-4">
                        <div class="flex items-center gap-3">
                            <span
                                class="icon-tile flex size-12 shrink-0 items-center justify-center overflow-hidden rounded-xl border border-border bg-muted text-sm font-semibold text-muted-foreground"
                                :style="
                                    !company.logo_url && company.color
                                        ? {
                                              backgroundColor: company.color,
                                              color: '#fff',
                                          }
                                        : undefined
                                "
                            >
                                <img
                                    v-if="company.logo_url"
                                    :src="company.logo_url"
                                    alt=""
                                    class="size-full bg-white object-contain p-1"
                                />
                                <template v-else>{{
                                    initials(company.name)
                                }}</template>
                            </span>
                            <div class="min-w-0 flex-1">
                                <p
                                    class="truncate font-semibold text-foreground"
                                >
                                    {{ company.name }}
                                </p>
                                <p
                                    class="truncate text-sm text-muted-foreground tabular-nums"
                                >
                                    {{ company.code
                                    }}<template v-if="!company.active">
                                        · inactiva</template
                                    >
                                </p>
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <span
                                class="flex items-center gap-2 rounded-lg bg-muted px-3 py-2 text-muted-foreground"
                                :title="`${company.branches_count} sucursales`"
                            >
                                <Store class="size-4" aria-hidden="true" />
                                <span class="font-semibold tabular-nums">{{
                                    nf.format(company.branches_count)
                                }}</span>
                                <span class="truncate text-xs">sucursales</span>
                            </span>
                            <span
                                class="flex items-center gap-2 rounded-xl bg-muted px-3 py-2 text-muted-foreground"
                                :title="`${company.assets_count} activos`"
                            >
                                <Laptop class="size-4" aria-hidden="true" />
                                <span class="font-semibold tabular-nums">{{
                                    nf.format(company.assets_count)
                                }}</span>
                                <span class="truncate text-xs">activos</span>
                            </span>
                        </div>
                    </div>
                    <OrgRowMenu
                        :from-people="company.from_people"
                        :can-manage="canManage"
                        :name="company.name"
                        @edit="openEdit(company)"
                        @delete="toDelete = company"
                    />
                </li>
            </ul>

            <!-- Sucursales -->
            <ul
                v-else-if="tab === 'sucursales'"
                class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4"
            >
                <li
                    v-for="branch in branches"
                    :key="branch.id"
                    :class="
                        cn(
                            'lift flex flex-col overflow-hidden rounded-xl border border-border bg-card shadow-[var(--shadow-soft)]',
                            !branch.active && 'opacity-60',
                        )
                    "
                >
                    <div class="flex items-center gap-3 p-4">
                        <IconTile :icon="MapPin" size="lg" />
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-semibold text-foreground">
                                {{ branch.name }}
                            </p>
                            <p class="truncate text-sm text-muted-foreground">
                                {{ place(branch.company, branch.city)
                                }}<template v-if="!branch.active">
                                    · inactiva</template
                                >
                            </p>
                        </div>
                        <span
                            class="flex shrink-0 items-center gap-1.5 rounded-full bg-muted px-2.5 py-1 text-sm font-semibold text-muted-foreground tabular-nums"
                            :title="`${branch.assets_count} activos`"
                        >
                            <Laptop class="size-3.5" aria-hidden="true" />
                            {{ nf.format(branch.assets_count) }}
                        </span>
                    </div>
                    <OrgRowMenu
                        :from-people="branch.from_people"
                        :can-manage="canManage"
                        :name="branch.name"
                        @edit="openEdit(branch)"
                        @delete="toDelete = branch"
                    />
                </li>
            </ul>

            <!-- Áreas -->
            <ul
                v-else-if="tab === 'areas'"
                class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4"
            >
                <li
                    v-for="department in departments"
                    :key="department.id"
                    :class="
                        cn(
                            'lift flex flex-col overflow-hidden rounded-xl border border-border bg-card shadow-[var(--shadow-soft)]',
                            !department.active && 'opacity-60',
                        )
                    "
                >
                    <div class="flex items-center gap-3 p-4">
                        <IconTile :icon="Layers" size="lg" />
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-semibold text-foreground">
                                {{ department.name }}
                            </p>
                            <p class="truncate text-sm text-muted-foreground">
                                {{ department.company || 'Todas las empresas'
                                }}<template v-if="!department.active">
                                    · inactiva</template
                                >
                            </p>
                        </div>
                        <span
                            class="flex shrink-0 items-center gap-1.5 rounded-full bg-muted px-2.5 py-1 text-sm font-medium text-muted-foreground tabular-nums"
                            :title="`${department.people_count} personas`"
                        >
                            <Users class="size-3.5" aria-hidden="true" />
                            {{ nf.format(department.people_count) }}
                        </span>
                    </div>
                    <OrgRowMenu
                        :from-people="department.from_people"
                        :can-manage="canManage"
                        :name="department.name"
                        @edit="openEdit(department)"
                        @delete="toDelete = department"
                    />
                </li>
            </ul>

            <!-- Personas -->
            <ul
                v-else
                class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4"
            >
                <li
                    v-for="person in people"
                    :key="person.id"
                    class="lift flex flex-col overflow-hidden rounded-xl border border-border bg-card shadow-[var(--shadow-soft)]"
                >
                    <button
                        type="button"
                        class="flex min-h-11 min-w-0 flex-1 items-center gap-3 p-4 text-left outline-none hover:bg-accent/50 focus-visible:ring-[3px] focus-visible:ring-ring/25 focus-visible:ring-inset"
                        @click="openPerson(person)"
                    >
                        <PersonAvatar
                            :name="person.name"
                            :muted="!person.active"
                            size="lg"
                        />
                        <span class="min-w-0 flex-1">
                            <span
                                :class="
                                    cn(
                                        'block truncate font-semibold',
                                        person.active
                                            ? 'text-foreground'
                                            : 'text-muted-foreground',
                                    )
                                "
                            >
                                {{ person.name }}
                            </span>
                            <span
                                class="block truncate text-sm text-muted-foreground"
                            >
                                {{ person.position || 'Sin puesto' }}
                            </span>
                            <span
                                class="mt-1 flex items-center gap-1 truncate text-xs text-ink-3"
                            >
                                <MapPin
                                    class="size-3 shrink-0"
                                    aria-hidden="true"
                                />
                                <span class="truncate">{{
                                    place(
                                        person.branch ?? person.company,
                                        person.department,
                                    ) || '—'
                                }}</span>
                            </span>
                        </span>
                        <span class="flex shrink-0 flex-col items-end gap-1.5">
                            <span
                                :class="
                                    cn(
                                        'flex items-center gap-1 rounded-full px-2 py-0.5 text-sm font-semibold tabular-nums',
                                        person.assets_count > 0
                                            ? 'bg-primary-soft text-primary'
                                            : 'bg-muted text-muted-foreground',
                                    )
                                "
                                :aria-label="`${person.assets_count} activos asignados`"
                            >
                                <Laptop class="size-3.5" aria-hidden="true" />
                                {{ nf.format(person.assets_count) }}
                            </span>
                            <StatusBadge
                                v-if="!person.active"
                                label="Baja"
                                color="gray"
                            />
                        </span>
                    </button>
                    <OrgRowMenu
                        :from-people="person.from_people"
                        :can-manage="canManage"
                        :name="person.name"
                        @edit="openEdit(person)"
                        @delete="toDelete = person"
                    />
                </li>
            </ul>
        </section>

        <div
            v-if="items.last_page > 1"
            class="flex flex-col items-center gap-2"
        >
            <Pager :links="items.links" />
            <p class="text-xs text-muted-foreground tabular-nums">
                {{ items.from }}–{{ items.to }} de {{ nf.format(items.total) }}
            </p>
        </div>
    </div>

    <OrganizationFormDialog
        v-if="canManage && options"
        v-model:open="formOpen"
        :entity="tab"
        :record="editing"
        :options="options"
    />

    <ConfirmDialog
        :open="toDelete !== null"
        :title="`¿Eliminar ${toDelete?.name ?? ''}?`"
        :description="`Se eliminará ${entity[tab].deleted} de Inventario. Si tiene activos u otros registros a su nombre no se borra y te diremos por qué.`"
        confirm-text="Eliminar"
        destructive
        :loading="deleting"
        @update:open="(value) => !value && !deleting && (toDelete = null)"
        @confirm="destroy"
    />

    <Sheet v-model:open="sheetOpen">
        <SheetContent side="right" class="w-full gap-0 p-0 sm:max-w-md">
            <template v-if="selected">
                <SheetHeader class="gap-3 border-b border-border p-5 pr-12">
                    <div class="flex items-center gap-3">
                        <PersonAvatar :name="selected.name" size="lg" />
                        <div class="min-w-0">
                            <SheetTitle
                                class="text-lg leading-tight tracking-[-0.02em]"
                            >
                                {{ selected.name }}
                            </SheetTitle>
                            <SheetDescription class="truncate">
                                {{ selected.position || 'Sin puesto' }}
                            </SheetDescription>
                        </div>
                    </div>
                    <dl
                        class="grid grid-cols-[auto_minmax(0,1fr)] gap-x-4 gap-y-1 text-sm"
                    >
                        <template v-if="selected.employee_number">
                            <dt class="text-muted-foreground">Número</dt>
                            <dd class="text-foreground tabular-nums">
                                {{ selected.employee_number }}
                            </dd>
                        </template>
                        <dt class="text-muted-foreground">Lugar</dt>
                        <dd class="text-foreground">
                            {{
                                place(
                                    selected.company,
                                    selected.branch,
                                    selected.department,
                                ) || '—'
                            }}
                        </dd>
                        <dt class="text-muted-foreground">Estatus</dt>
                        <dd>
                            <StatusBadge
                                :label="selected.active ? 'Activo' : 'Baja'"
                                :color="selected.active ? 'green' : 'gray'"
                                class="rounded-full"
                            />
                        </dd>
                    </dl>
                </SheetHeader>

                <div class="flex min-h-0 flex-1 flex-col">
                    <p
                        class="flex items-center gap-2 px-5 pt-4 pb-2 text-sm font-semibold text-foreground"
                    >
                        <IconTile :icon="Laptop" size="sm" />
                        <span class="flex-1">Activos asignados</span>
                        <span class="text-muted-foreground tabular-nums">{{
                            loadingAssets
                                ? selected.assets_count
                                : personAssets.length
                        }}</span>
                    </p>

                    <div class="min-h-0 flex-1 overflow-y-auto px-3 pb-4">
                        <ul v-if="loadingAssets" class="space-y-1">
                            <li
                                v-for="n in Math.min(
                                    Math.max(selected.assets_count, 1),
                                    4,
                                )"
                                :key="n"
                                class="flex items-center gap-3 p-2"
                            >
                                <Skeleton class="size-12 rounded-xl" />
                                <div class="flex-1 space-y-2">
                                    <Skeleton class="h-4 w-3/5" />
                                    <Skeleton class="h-3 w-2/5" />
                                </div>
                            </li>
                        </ul>

                        <p
                            v-else-if="assetsError"
                            class="px-2 py-10 text-center text-sm text-muted-foreground"
                        >
                            No se pudieron cargar. Vuelve a abrir.
                        </p>

                        <EmptyState
                            v-else-if="personAssets.length === 0"
                            title="Sin activos asignados"
                            :icon="Laptop"
                            tone="sky"
                            class="border-0 bg-transparent py-8"
                        />

                        <ul v-else class="space-y-1">
                            <li
                                v-for="asset in personAssets"
                                :key="asset.public_id"
                            >
                                <Link
                                    :href="`/activos/${asset.public_id}`"
                                    class="flex items-center gap-3 rounded-xl p-2 transition-colors outline-none hover:bg-accent focus-visible:ring-[3px] focus-visible:ring-ring/25"
                                >
                                    <span
                                        class="flex size-12 shrink-0 items-center justify-center overflow-hidden rounded-lg bg-muted text-muted-foreground"
                                    >
                                        <img
                                            v-if="asset.photo_url"
                                            :src="asset.photo_url"
                                            alt=""
                                            loading="lazy"
                                            class="size-full object-cover"
                                        />
                                        <Laptop
                                            v-else
                                            class="size-5"
                                            aria-hidden="true"
                                        />
                                    </span>
                                    <span class="min-w-0 flex-1">
                                        <span
                                            class="block truncate text-sm font-medium text-foreground"
                                        >
                                            {{ asset.name }}
                                        </span>
                                        <span
                                            class="block truncate text-xs text-muted-foreground tabular-nums"
                                        >
                                            {{ asset.code
                                            }}<template v-if="asset.type">
                                                / {{ asset.type }}</template
                                            >
                                        </span>
                                    </span>
                                    <StatusBadge
                                        :label="asset.status.label"
                                        :color="asset.status.color"
                                        class="shrink-0 rounded-full"
                                    />
                                </Link>
                            </li>
                        </ul>
                    </div>

                    <div class="border-t border-border p-3">
                        <Link
                            :href="`/responsables/${selected.id}`"
                            class="flex h-11 items-center justify-center gap-2 rounded-xl text-sm font-medium text-foreground transition-colors hover:bg-accent"
                        >
                            <FileText class="size-4" aria-hidden="true" />
                            Ver responsivas
                        </Link>
                    </div>
                </div>
            </template>
        </SheetContent>
    </Sheet>
</template>
