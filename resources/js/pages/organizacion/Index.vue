<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import type { LucideIcon } from '@lucide/vue';
import {
    Building2,
    ChevronRight,
    FileText,
    Laptop,
    Layers,
    MapPin,
    RefreshCw,
    Search,
    Store,
    Users,
    X,
} from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import Pager from '@/components/Pager.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetHeader,
    SheetTitle,
} from '@/components/ui/sheet';
import { Skeleton } from '@/components/ui/skeleton';
import { getJson } from '@/lib/http';
import { cn } from '@/lib/utils';
import type { Paginated } from '@/types/assets';

type Tab = 'empresas' | 'sucursales' | 'areas' | 'personas';

type CompanyRow = {
    id: number;
    name: string;
    code: string | null;
    color: string | null;
    logo_url: string | null;
    active: boolean;
    branches_count: number;
    assets_count: number;
};
type BranchRow = {
    id: number;
    name: string;
    city: string | null;
    company: string | null;
    active: boolean;
    assets_count: number;
};
type DepartmentRow = {
    id: number;
    name: string;
    company: string | null;
    active: boolean;
    people_count: number;
};
type PersonRow = {
    id: number;
    name: string;
    employee_number: string | null;
    position: string | null;
    company: string | null;
    branch: string | null;
    department: string | null;
    active: boolean;
    assets_count: number;
};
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
    items: Paginated<CompanyRow | BranchRow | DepartmentRow | PersonRow>;
    lastSync: string | null;
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Organización', href: '/organizacion' }],
    },
});

const tabs: { key: Tab; label: string; icon: LucideIcon }[] = [
    { key: 'empresas', label: 'Empresas', icon: Building2 },
    { key: 'sucursales', label: 'Sucursales', icon: Store },
    { key: 'areas', label: 'Áreas', icon: Layers },
    { key: 'personas', label: 'Personas', icon: Users },
];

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
        : 'Aún no hay datos. Llegan con la siguiente sincronización.',
);
</script>

<template>
    <Head title="Organización" />

    <div class="mx-auto flex w-full max-w-6xl flex-col gap-5 p-4 md:p-6">
        <div class="flex flex-wrap items-end justify-between gap-x-6 gap-y-1">
            <h1
                class="text-2xl font-semibold tracking-[-0.03em] text-foreground md:text-[1.75rem]"
            >
                Organización
            </h1>
            <p
                class="flex items-center gap-1.5 text-sm text-muted-foreground"
                :title="syncedAt"
            >
                <RefreshCw class="size-3.5" aria-hidden="true" />
                <span>
                    Se actualiza desde People<template v-if="syncedAgo"
                        >, {{ syncedAgo }}</template
                    >
                </span>
            </p>
        </div>

        <!-- Los totales son también el selector de pestaña. -->
        <div
            role="tablist"
            aria-label="Organización"
            class="grid grid-cols-2 gap-2 sm:grid-cols-4 sm:gap-3"
        >
            <button
                v-for="item in tabs"
                :key="item.key"
                type="button"
                role="tab"
                :aria-selected="tab === item.key"
                :class="
                    cn(
                        'group relative flex min-h-[76px] flex-col justify-between gap-2 rounded-2xl border p-3.5 text-left transition-[background-color,border-color,box-shadow] duration-200 outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50 sm:min-h-[96px] sm:p-4',
                        tab === item.key
                            ? 'border-primary bg-primary/[0.06] shadow-[inset_0_0_0_1px_var(--color-primary)] dark:bg-primary/10'
                            : 'border-border bg-card hover:border-primary/40 hover:bg-accent/40',
                    )
                "
                @click="selectTab(item.key)"
            >
                <span
                    :class="
                        cn(
                            'flex items-center gap-1.5 text-sm font-medium',
                            tab === item.key
                                ? 'text-primary'
                                : 'text-muted-foreground',
                        )
                    "
                >
                    <component
                        :is="item.icon"
                        class="size-4"
                        aria-hidden="true"
                    />
                    {{ item.label }}
                </span>
                <span
                    class="text-[1.75rem] leading-none font-semibold tracking-[-0.03em] text-foreground tabular-nums sm:text-[2.125rem]"
                >
                    {{ nf.format(counts[item.key]) }}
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
                class="h-11 w-full rounded-xl border border-input bg-card pr-10 pl-10 text-[15px] text-foreground outline-none placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 [&::-webkit-search-cancel-button]:hidden"
            />
            <button
                v-if="search"
                type="button"
                class="absolute top-1/2 right-1.5 flex size-8 -translate-y-1/2 items-center justify-center rounded-lg text-muted-foreground hover:bg-accent hover:text-foreground"
                aria-label="Limpiar búsqueda"
                @click="search = ''"
            >
                <X class="size-4" />
            </button>
        </label>

        <section
            class="overflow-hidden rounded-2xl border border-border bg-card"
            :aria-label="tabs.find((t) => t.key === tab)?.label"
        >
            <p
                v-if="items.data.length === 0"
                class="px-6 py-14 text-center text-sm text-muted-foreground"
            >
                {{ emptyText }}
            </p>

            <!-- Empresas -->
            <ul v-else-if="tab === 'empresas'" class="divide-y divide-border">
                <li
                    v-for="company in companies"
                    :key="company.id"
                    :class="
                        cn(
                            'flex items-center gap-3 px-4 py-3 sm:gap-4 sm:px-5',
                            !company.active && 'opacity-60',
                        )
                    "
                >
                    <span
                        class="flex size-11 shrink-0 items-center justify-center overflow-hidden rounded-xl border border-border bg-muted text-sm font-semibold text-foreground"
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
                            class="size-full object-contain p-1"
                        />
                        <template v-else>{{ initials(company.name) }}</template>
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate font-medium text-foreground">
                            {{ company.name }}
                        </p>
                        <p
                            class="truncate text-sm text-muted-foreground tabular-nums"
                        >
                            {{ company.code
                            }}<template v-if="!company.active">
                                (inactiva)</template
                            >
                        </p>
                    </div>
                    <div class="flex shrink-0 items-center gap-4 sm:gap-8">
                        <span
                            class="flex items-center gap-1.5 text-sm text-muted-foreground"
                            :title="`${company.branches_count} sucursales`"
                        >
                            <Store class="size-4" aria-hidden="true" />
                            <span
                                class="font-medium text-foreground tabular-nums"
                                >{{ nf.format(company.branches_count) }}</span
                            >
                            <span class="hidden md:inline">sucursales</span>
                        </span>
                        <span
                            class="flex items-center gap-1.5 text-sm text-muted-foreground"
                            :title="`${company.assets_count} activos`"
                        >
                            <Laptop class="size-4" aria-hidden="true" />
                            <span
                                class="font-medium text-foreground tabular-nums"
                                >{{ nf.format(company.assets_count) }}</span
                            >
                            <span class="hidden md:inline">activos</span>
                        </span>
                    </div>
                </li>
            </ul>

            <!-- Sucursales -->
            <ul v-else-if="tab === 'sucursales'" class="divide-y divide-border">
                <li
                    v-for="branch in branches"
                    :key="branch.id"
                    :class="
                        cn(
                            'flex items-center gap-3 px-4 py-3 sm:gap-4 sm:px-5',
                            !branch.active && 'opacity-60',
                        )
                    "
                >
                    <span
                        class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-sky-50 text-sky-700 dark:bg-sky-500/10 dark:text-sky-300"
                    >
                        <MapPin class="size-5" aria-hidden="true" />
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate font-medium text-foreground">
                            {{ branch.name }}
                        </p>
                        <p class="truncate text-sm text-muted-foreground">
                            {{ place(branch.company, branch.city)
                            }}<template v-if="!branch.active">
                                (inactiva)</template
                            >
                        </p>
                    </div>
                    <span
                        class="flex shrink-0 items-center gap-1.5 text-sm text-muted-foreground"
                        :title="`${branch.assets_count} activos`"
                    >
                        <Laptop class="size-4" aria-hidden="true" />
                        <span
                            class="font-medium text-foreground tabular-nums"
                            >{{ nf.format(branch.assets_count) }}</span
                        >
                        <span class="hidden md:inline">activos</span>
                    </span>
                </li>
            </ul>

            <!-- Áreas -->
            <ul v-else-if="tab === 'areas'" class="divide-y divide-border">
                <li
                    v-for="department in departments"
                    :key="department.id"
                    :class="
                        cn(
                            'flex items-center gap-3 px-4 py-3 sm:gap-4 sm:px-5',
                            !department.active && 'opacity-60',
                        )
                    "
                >
                    <span
                        class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-600 dark:bg-slate-500/15 dark:text-slate-300"
                    >
                        <Layers class="size-5" aria-hidden="true" />
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate font-medium text-foreground">
                            {{ department.name }}
                        </p>
                        <p class="truncate text-sm text-muted-foreground">
                            {{ department.company }}
                        </p>
                    </div>
                    <span
                        class="flex shrink-0 items-center gap-1.5 text-sm text-muted-foreground"
                        :title="`${department.people_count} personas`"
                    >
                        <Users class="size-4" aria-hidden="true" />
                        <span
                            class="font-medium text-foreground tabular-nums"
                            >{{ nf.format(department.people_count) }}</span
                        >
                        <span class="hidden md:inline">personas</span>
                    </span>
                </li>
            </ul>

            <!-- Personas -->
            <template v-else>
                <div
                    class="hidden grid-cols-[minmax(0,1.3fr)_minmax(0,1fr)_88px_72px_20px] gap-4 border-b border-border px-5 py-2.5 text-xs font-medium text-muted-foreground md:grid"
                    aria-hidden="true"
                >
                    <span>Persona</span>
                    <span>Empresa, sucursal y área</span>
                    <span class="text-right">Activos</span>
                    <span>Estatus</span>
                    <span />
                </div>
                <ul class="divide-y divide-border">
                    <li v-for="person in people" :key="person.id">
                        <button
                            type="button"
                            class="grid w-full grid-cols-[44px_minmax(0,1fr)_auto] items-center gap-3 px-4 py-3 text-left transition-colors outline-none hover:bg-accent/50 focus-visible:bg-accent/60 focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:ring-inset md:grid-cols-[minmax(0,1.3fr)_minmax(0,1fr)_88px_72px_20px] md:gap-4 md:px-5"
                            @click="openPerson(person)"
                        >
                            <span
                                class="flex min-w-0 items-center gap-3 max-md:contents"
                            >
                                <span
                                    :class="
                                        cn(
                                            'flex size-11 shrink-0 items-center justify-center rounded-full text-sm font-semibold',
                                            person.active
                                                ? 'bg-primary/10 text-primary'
                                                : 'bg-muted text-muted-foreground',
                                        )
                                    "
                                    aria-hidden="true"
                                >
                                    {{ initials(person.name) }}
                                </span>
                                <span class="min-w-0">
                                    <span
                                        :class="
                                            cn(
                                                'block truncate font-medium',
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
                                        <span
                                            v-if="person.employee_number"
                                            class="mr-2 text-muted-foreground/80 tabular-nums"
                                            >{{ person.employee_number }}</span
                                        >
                                        {{ person.position }}
                                    </span>
                                    <span
                                        class="block truncate text-sm text-muted-foreground md:hidden"
                                    >
                                        {{
                                            place(
                                                person.branch ?? person.company,
                                                person.department,
                                            )
                                        }}
                                    </span>
                                </span>
                            </span>
                            <span class="hidden min-w-0 md:block">
                                <span
                                    class="block truncate text-sm text-foreground"
                                >
                                    {{ place(person.company, person.branch) }}
                                </span>
                                <span
                                    class="block truncate text-sm text-muted-foreground"
                                >
                                    {{ person.department }}
                                </span>
                            </span>
                            <span
                                class="flex flex-col items-end gap-1 md:contents"
                            >
                                <span
                                    :class="
                                        cn(
                                            'flex items-center justify-end gap-1.5 text-sm tabular-nums',
                                            person.assets_count > 0
                                                ? 'font-medium text-foreground'
                                                : 'text-muted-foreground',
                                        )
                                    "
                                    :aria-label="`${person.assets_count} activos asignados`"
                                >
                                    <Laptop
                                        class="size-4 text-muted-foreground"
                                        aria-hidden="true"
                                    />
                                    {{ nf.format(person.assets_count) }}
                                </span>
                                <!-- En celular sólo se marca la baja. -->
                                <span :class="person.active && 'max-md:hidden'">
                                    <StatusBadge
                                        :label="
                                            person.active ? 'Activo' : 'Baja'
                                        "
                                        :color="
                                            person.active ? 'green' : 'gray'
                                        "
                                        class="rounded-full"
                                    />
                                </span>
                            </span>
                            <ChevronRight
                                class="hidden size-4 text-muted-foreground md:block"
                                aria-hidden="true"
                            />
                        </button>
                    </li>
                </ul>
            </template>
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

    <Sheet v-model:open="sheetOpen">
        <SheetContent side="right" class="w-full gap-0 p-0 sm:max-w-md">
            <template v-if="selected">
                <SheetHeader class="gap-3 border-b border-border p-5 pr-12">
                    <div class="flex items-center gap-3">
                        <span
                            class="flex size-12 shrink-0 items-center justify-center rounded-full bg-primary/10 font-semibold text-primary"
                            aria-hidden="true"
                        >
                            {{ initials(selected.name) }}
                        </span>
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
                        class="flex items-baseline justify-between px-5 pt-4 pb-2 text-sm font-medium text-foreground"
                    >
                        Activos asignados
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
                            No se pudieron cargar los activos. Cierra y vuelve a
                            abrir.
                        </p>

                        <p
                            v-else-if="personAssets.length === 0"
                            class="px-2 py-10 text-center text-sm text-muted-foreground"
                        >
                            Sin activos asignados
                        </p>

                        <ul v-else class="space-y-1">
                            <li
                                v-for="asset in personAssets"
                                :key="asset.public_id"
                            >
                                <Link
                                    :href="`/activos/${asset.public_id}`"
                                    class="flex items-center gap-3 rounded-xl p-2 transition-colors outline-none hover:bg-accent focus-visible:ring-[3px] focus-visible:ring-ring/50"
                                >
                                    <span
                                        class="flex size-12 shrink-0 items-center justify-center overflow-hidden rounded-xl border border-border bg-muted"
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
                                            class="size-5 text-muted-foreground"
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
