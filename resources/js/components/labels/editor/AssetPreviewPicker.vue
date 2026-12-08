<script setup lang="ts">
import { Check, ChevronsUpDown, Loader2, Search } from '@lucide/vue';
import { ref, watch } from 'vue';
import { toast } from 'vue-sonner';
import { Button } from '@/components/ui/button';
import {
    Popover,
    PopoverContent,
    PopoverTrigger,
} from '@/components/ui/popover';
import { getJson } from '@/lib/http';
import type { LabelData } from '@/lib/labels/types';

/**
 * Elige con qué datos se previsualiza la etiqueta: un activo real (busca en
 * /activos/buscar) o los datos de ejemplo.
 */
const props = defineProps<{ sample: LabelData }>();
const emit = defineEmits<{
    change: [data: LabelData, logo: string | null, publicId: string | null];
}>();

type SearchItem = {
    public_id: string;
    internal_code: string;
    name: string;
    asset_type: string | null;
};

const open = ref(false);
const query = ref('');
const results = ref<SearchItem[]>([]);
const loading = ref(false);
const current = ref<{ id: string | null; label: string }>({
    id: null,
    label: 'Datos de ejemplo',
});

let timer: ReturnType<typeof setTimeout> | null = null;
let seq = 0;

async function search() {
    const id = ++seq;
    loading.value = true;

    try {
        const data = await getJson<SearchItem[]>('/activos/buscar', {
            q: query.value || undefined,
        });

        if (id === seq) {
            results.value = data;
        }
    } catch {
        results.value = [];
    } finally {
        if (id === seq) {
            loading.value = false;
        }
    }
}

watch(query, () => {
    if (timer) {
        clearTimeout(timer);
    }

    timer = setTimeout(search, 220);
});

watch(open, (value) => {
    if (value && results.value.length === 0) {
        search();
    }
});

async function choose(item: SearchItem | null) {
    open.value = false;

    if (!item) {
        current.value = { id: null, label: 'Datos de ejemplo' };
        emit('change', { ...props.sample }, null, null);

        return;
    }

    try {
        const response = await getJson<{
            data: LabelData;
            logo_empresa: string | null;
        }>('/etiquetas/plantillas/datos-activo', { activo: item.public_id });
        current.value = {
            id: item.public_id,
            label: `${item.internal_code} · ${item.name}`,
        };
        emit('change', response.data, response.logo_empresa, item.public_id);
    } catch {
        toast.error('No se pudieron cargar los datos del activo.');
    }
}
</script>

<template>
    <Popover v-model:open="open">
        <PopoverTrigger as-child>
            <Button
                variant="outline"
                size="sm"
                role="combobox"
                :aria-expanded="open"
                class="h-8 w-64 justify-between gap-2 font-normal"
            >
                <span class="flex min-w-0 items-center gap-1.5">
                    <span class="text-xs text-muted-foreground">Vista con</span>
                    <span class="truncate text-xs">{{ current.label }}</span>
                </span>
                <ChevronsUpDown class="size-3.5 shrink-0 opacity-50" />
            </Button>
        </PopoverTrigger>
        <PopoverContent class="w-80 p-0" align="end">
            <div class="flex items-center gap-2 border-b border-border px-3">
                <Search class="size-4 shrink-0 text-muted-foreground" />
                <input
                    v-model="query"
                    type="search"
                    placeholder="Buscar por código, nombre o serie…"
                    aria-label="Buscar activo para la vista previa"
                    class="h-10 w-full bg-transparent text-sm outline-none placeholder:text-muted-foreground"
                />
                <Loader2
                    v-if="loading"
                    class="size-4 shrink-0 animate-spin text-muted-foreground motion-reduce:animate-none"
                />
            </div>
            <ul
                class="max-h-72 overflow-y-auto p-1"
                role="listbox"
                aria-label="Activos"
            >
                <li>
                    <button
                        type="button"
                        class="flex w-full items-center gap-2 rounded-md px-2 py-1.5 text-left text-sm hover:bg-muted focus-visible:bg-muted focus-visible:outline-none"
                        @click="choose(null)"
                    >
                        <Check
                            class="size-4"
                            :class="
                                current.id === null
                                    ? 'opacity-100'
                                    : 'opacity-0'
                            "
                        />
                        Datos de ejemplo
                    </button>
                </li>
                <li v-for="item in results" :key="item.public_id">
                    <button
                        type="button"
                        class="flex w-full items-center gap-2 rounded-md px-2 py-1.5 text-left hover:bg-muted focus-visible:bg-muted focus-visible:outline-none"
                        @click="choose(item)"
                    >
                        <Check
                            class="size-4 shrink-0"
                            :class="
                                current.id === item.public_id
                                    ? 'opacity-100'
                                    : 'opacity-0'
                            "
                        />
                        <span class="min-w-0">
                            <span class="block truncate text-sm">{{
                                item.name
                            }}</span>
                            <span
                                class="block truncate font-mono text-[11px] text-muted-foreground"
                            >
                                {{ item.internal_code
                                }}<template v-if="item.asset_type">
                                    · {{ item.asset_type }}</template
                                >
                            </span>
                        </span>
                    </button>
                </li>
                <li
                    v-if="!loading && results.length === 0"
                    class="px-2 py-6 text-center text-xs text-muted-foreground"
                >
                    Sin resultados.
                </li>
            </ul>
        </PopoverContent>
    </Popover>
</template>
