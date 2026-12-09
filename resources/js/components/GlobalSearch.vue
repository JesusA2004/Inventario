<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import {
    ArrowRight,
    Boxes,
    CornerDownLeft,
    Search,
    SearchX,
    UserRound,
} from '@lucide/vue';
import type { LucideIcon } from '@lucide/vue';
import {
    computed,
    nextTick,
    onBeforeUnmount,
    onMounted,
    ref,
    watch,
} from 'vue';
import {
    useAppNavigation,
    useCommandPalette,
} from '@/components/appNavigation';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogTitle,
} from '@/components/ui/dialog';
import { toUrl } from '@/lib/utils';
import { index as assetsIndex, show as showAsset } from '@/routes/assets';
import { index as searchIndex } from '@/routes/search';

/**
 * Paleta de comandos (Ctrl/⌘ + K). Sin texto: acciones rápidas e "Ir a…".
 * Con texto: activos y personas desde /buscar, más los módulos que coincidan.
 * Se monta una sola vez en el layout; se abre con `useCommandPalette()`.
 */
type AssetResult = {
    public_id: string;
    internal_code: string;
    name: string;
    subtitle: string;
};
type PersonResult = { id: number; full_name: string };

type Entry = {
    id: string;
    label: string;
    detail?: string;
    icon: LucideIcon;
    mono?: boolean;
    href: string;
};
type Section = { heading: string; entries: Entry[] };

const MIN_CHARS = 2;
const DEBOUNCE_MS = 220;

const { open, toggle } = useCommandPalette();
const { navGroups, actions } = useAppNavigation();

const query = ref('');
const assets = ref<AssetResult[]>([]);
const people = ref<PersonResult[]>([]);
const loading = ref(false);
const failed = ref(false);
const activeIndex = ref(0);
const listRef = ref<HTMLElement | null>(null);
const inputRef = ref<HTMLInputElement | null>(null);

let debounceTimer: ReturnType<typeof setTimeout> | undefined;
let controller: AbortController | null = null;

const term = computed(() => query.value.trim());
const searching = computed(() => term.value.length >= MIN_CHARS);

/** Compara sin acentos ni mayúsculas. */
function normalize(text: string): string {
    return text.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase();
}

function matches(text: string): boolean {
    return !term.value || normalize(text).includes(normalize(term.value));
}

const actionEntries = computed<Entry[]>(() =>
    actions.value
        .filter((item) => matches(item.title))
        .map((item) => ({
            id: `accion-${toUrl(item.href)}`,
            label: item.title,
            icon: item.icon ?? ArrowRight,
            href: toUrl(item.href),
        })),
);

const moduleEntries = computed<Entry[]>(() =>
    navGroups.value
        .flatMap((group) =>
            group.items.map((item) => ({ item, group: group.title })),
        )
        .filter(({ item }) => matches(item.title))
        .map(({ item, group }) => ({
            id: `ir-${toUrl(item.href)}`,
            label: item.title,
            detail: group,
            icon: item.icon ?? ArrowRight,
            href: toUrl(item.href),
        })),
);

const sections = computed<Section[]>(() => {
    const list: Section[] = [];

    if (searching.value) {
        list.push(
            {
                heading: 'Activos',
                entries: assets.value.map((asset) => ({
                    id: `activo-${asset.public_id}`,
                    label: asset.internal_code,
                    detail: [asset.name, asset.subtitle]
                        .filter(Boolean)
                        .join(' · '),
                    icon: Boxes,
                    mono: true,
                    href: showAsset.url(asset.public_id),
                })),
            },
            {
                heading: 'Personas',
                entries: people.value.map((person) => ({
                    id: `persona-${person.id}`,
                    label: person.full_name,
                    detail: 'Ver sus activos',
                    icon: UserRound,
                    href: assetsIndex.url({
                        query: { responsible_id: person.id },
                    }),
                })),
            },
        );
    }

    list.push(
        { heading: 'Acciones', entries: actionEntries.value },
        { heading: 'Ir a', entries: moduleEntries.value },
    );

    return list.filter((section) => section.entries.length > 0);
});

const flat = computed(() => sections.value.flatMap((s) => s.entries));
const indexOf = (entry: Entry) => flat.value.indexOf(entry);
const activeId = computed(() => {
    const entry = flat.value[activeIndex.value];

    return entry ? `cmd-${entry.id}` : undefined;
});

/* ── Búsqueda remota: espera, cancela la anterior y descarta lo viejo ── */
function cancelPending() {
    clearTimeout(debounceTimer);
    controller?.abort();
    controller = null;
}

async function search(value: string) {
    const current = new AbortController();
    controller = current;

    try {
        const response = await fetch(searchIndex.url({ query: { q: value } }), {
            credentials: 'same-origin',
            signal: current.signal,
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
        });

        if (!response.ok) {
            throw new Error(String(response.status));
        }

        const result = (await response.json()) as {
            assets: AssetResult[];
            responsiblePeople: PersonResult[];
        };

        if (controller !== current) {
            return;
        }

        assets.value = result.assets;
        people.value = result.responsiblePeople;
        failed.value = false;
    } catch (error) {
        if (controller !== current || current.signal.aborted) {
            return;
        }

        console.error(error);
        assets.value = [];
        people.value = [];
        failed.value = true;
    }

    loading.value = false;
    controller = null;
}

watch(term, (value) => {
    cancelPending();
    activeIndex.value = 0;
    failed.value = false;

    if (value.length < MIN_CHARS) {
        assets.value = [];
        people.value = [];
        loading.value = false;

        return;
    }

    loading.value = true;
    debounceTimer = setTimeout(() => search(value), DEBOUNCE_MS);
});

watch(flat, (entries) => {
    if (activeIndex.value >= entries.length) {
        activeIndex.value = Math.max(0, entries.length - 1);
    }
});

watch(open, (isOpen) => {
    if (isOpen) {
        nextTick(() => inputRef.value?.focus());

        return;
    }

    cancelPending();
    query.value = '';
    assets.value = [];
    people.value = [];
    loading.value = false;
    failed.value = false;
    activeIndex.value = 0;
});

/* ── Teclado ── */
function move(to: number) {
    const total = flat.value.length;

    if (!total) {
        return;
    }

    activeIndex.value = (to + total) % total;
    nextTick(() =>
        listRef.value
            ?.querySelector('[data-active="true"]')
            ?.scrollIntoView({ block: 'nearest' }),
    );
}

function run(entry: Entry | undefined) {
    if (!entry) {
        return;
    }

    open.value = false;
    router.visit(entry.href);
}

function onInputKeydown(event: KeyboardEvent) {
    if (event.isComposing) {
        return;
    }

    switch (event.key) {
        case 'ArrowDown':
            event.preventDefault();
            move(activeIndex.value + 1);
            break;
        case 'ArrowUp':
            event.preventDefault();
            move(activeIndex.value - 1);
            break;
        case 'Home':
            if (!query.value) {
                event.preventDefault();
                move(0);
            }

            break;
        case 'End':
            if (!query.value) {
                event.preventDefault();
                move(flat.value.length - 1);
            }

            break;
        case 'Enter':
            event.preventDefault();
            run(flat.value[activeIndex.value]);
            break;
    }
}

function onGlobalKeydown(event: KeyboardEvent) {
    if ((event.metaKey || event.ctrlKey) && event.key.toLowerCase() === 'k') {
        event.preventDefault();
        toggle();
    }
}

onMounted(() => window.addEventListener('keydown', onGlobalKeydown));
onBeforeUnmount(() => {
    window.removeEventListener('keydown', onGlobalKeydown);
    cancelPending();
});

const showSkeleton = computed(
    () => loading.value && !assets.value.length && !people.value.length,
);
const showEmpty = computed(
    () => searching.value && !loading.value && flat.value.length === 0,
);
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent
            :show-close-button="false"
            class="top-3 max-w-[calc(100%-1.5rem)] translate-y-0 gap-0 overflow-hidden rounded-xl border-0 bg-popover p-0 text-popover-foreground shadow-[var(--shadow-overlay)] sm:top-[14vh] sm:max-w-xl"
            @open-auto-focus.prevent="inputRef?.focus()"
        >
            <DialogTitle class="sr-only">Buscar y navegar</DialogTitle>
            <DialogDescription class="sr-only">
                Busca activos o personas, o salta a un módulo.
            </DialogDescription>

            <div
                class="flex h-13 items-center gap-3 border-b border-border px-4"
            >
                <Search
                    class="size-[18px] shrink-0 text-ink-3"
                    stroke-width="1.75"
                />
                <input
                    ref="inputRef"
                    v-model="query"
                    type="text"
                    inputmode="search"
                    enterkeyhint="go"
                    autocomplete="off"
                    autocapitalize="off"
                    spellcheck="false"
                    role="combobox"
                    aria-expanded="true"
                    aria-controls="cmd-list"
                    aria-autocomplete="list"
                    :aria-activedescendant="activeId"
                    aria-label="Buscar"
                    placeholder="Clave, serie, marca, persona o módulo"
                    class="h-full min-w-0 flex-1 bg-transparent text-[15px] outline-none placeholder:text-ink-3"
                    @keydown="onInputKeydown"
                />
                <kbd class="cmd-kbd hidden sm:inline-flex">Esc</kbd>
                <button
                    type="button"
                    class="-mr-2 h-11 rounded-md px-2 text-sm text-muted-foreground sm:hidden"
                    @click="open = false"
                >
                    Cerrar
                </button>
            </div>

            <div
                id="cmd-list"
                ref="listRef"
                role="listbox"
                aria-label="Resultados"
                :aria-busy="loading"
                class="max-h-[min(60svh,26rem)] scroll-py-2 overflow-y-auto overscroll-contain p-2"
            >
                <!-- Esqueleto mientras llega la primera respuesta -->
                <div v-if="showSkeleton" aria-hidden="true" class="pb-1">
                    <p class="cmd-heading">Activos</p>
                    <div
                        v-for="n in 3"
                        :key="n"
                        class="flex h-12 items-center gap-3 px-2"
                    >
                        <span class="skeleton size-5 shrink-0" />
                        <span class="flex flex-1 flex-col gap-1.5">
                            <span class="skeleton h-3 w-24" />
                            <span
                                class="skeleton h-2.5"
                                :class="n === 2 ? 'w-2/5' : 'w-3/5'"
                            />
                        </span>
                    </div>
                </div>

                <section
                    v-for="section in sections"
                    :key="section.heading"
                    role="group"
                    :aria-label="section.heading"
                >
                    <p class="cmd-heading">{{ section.heading }}</p>
                    <div
                        v-for="entry in section.entries"
                        :id="`cmd-${entry.id}`"
                        :key="entry.id"
                        role="option"
                        :aria-selected="indexOf(entry) === activeIndex"
                        :data-active="indexOf(entry) === activeIndex"
                        class="cmd-item"
                        @pointermove="activeIndex = indexOf(entry)"
                        @click="run(entry)"
                    >
                        <component
                            :is="entry.icon"
                            class="cmd-icon size-[18px] shrink-0"
                            stroke-width="1.75"
                        />
                        <span class="flex min-w-0 flex-1 flex-col">
                            <span
                                class="truncate"
                                :class="
                                    entry.mono
                                        ? 'font-mono text-[13px]'
                                        : 'text-sm'
                                "
                            >
                                {{ entry.label }}
                            </span>
                            <span
                                v-if="entry.detail && (entry.mono || searching)"
                                class="truncate text-xs text-muted-foreground"
                            >
                                {{ entry.detail }}
                            </span>
                        </span>
                        <CornerDownLeft
                            class="cmd-enter hidden size-3.5 shrink-0 text-ink-3 sm:block"
                            stroke-width="1.75"
                        />
                    </div>
                </section>

                <p
                    v-if="failed"
                    role="status"
                    class="px-2 py-3 text-sm text-muted-foreground"
                >
                    No se pudo buscar. Revisa tu conexión e intenta de nuevo.
                </p>

                <div
                    v-else-if="showEmpty"
                    role="status"
                    class="flex flex-col items-center gap-2 px-4 py-10 text-center"
                >
                    <SearchX class="size-5 text-ink-3" stroke-width="1.75" />
                    <p class="text-sm font-medium">Sin resultados</p>
                    <p class="text-[13px] text-muted-foreground">
                        Prueba con la clave, la serie o el nombre de la persona.
                    </p>
                </div>
            </div>

            <footer
                class="hidden items-center gap-4 border-t border-border px-4 py-2 text-xs text-ink-3 sm:flex"
            >
                <span class="flex items-center gap-1.5">
                    <kbd class="cmd-kbd">↑</kbd><kbd class="cmd-kbd">↓</kbd>
                    Moverse
                </span>
                <span class="flex items-center gap-1.5">
                    <kbd class="cmd-kbd">↵</kbd> Abrir
                </span>
            </footer>
        </DialogContent>
    </Dialog>
</template>

<style scoped>
.cmd-heading {
    padding: 8px 8px 4px;
    color: var(--ink-3);
    font-size: 12px;
    font-weight: 500;
}
.cmd-item {
    display: flex;
    min-height: 44px;
    cursor: default;
    align-items: center;
    gap: 12px;
    padding: 6px 8px;
    border-radius: calc(var(--radius) - 2px);
    -webkit-tap-highlight-color: transparent;
    user-select: none;
}
.cmd-icon {
    color: var(--ink-3);
}
.cmd-enter {
    opacity: 0;
}
.cmd-item[data-active='true'] {
    background: var(--accent);
}
.cmd-item[data-active='true'] .cmd-icon {
    color: var(--primary);
}
.cmd-item[data-active='true'] .cmd-enter {
    opacity: 1;
}
.cmd-kbd {
    display: inline-flex;
    min-width: 20px;
    height: 20px;
    align-items: center;
    justify-content: center;
    padding: 0 5px;
    border: 1px solid var(--border);
    border-radius: 5px;
    background: var(--muted);
    color: var(--muted-foreground);
    font-family: inherit;
    font-size: 11px;
    font-weight: 500;
}
</style>
