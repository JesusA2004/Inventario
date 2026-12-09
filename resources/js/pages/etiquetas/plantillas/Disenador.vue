<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    ArrowLeft,
    Copy,
    Eye,
    FileText,
    LayoutTemplate,
    MoreHorizontal,
    Palette,
    QrCode,
    Redo2,
    Save,
    Star,
    Trash2,
    Undo2,
} from '@lucide/vue';
import { computed, onBeforeUnmount, onMounted, provide, ref, watch } from 'vue';
import { toast } from 'vue-sonner';
import IconTile from '@/components/IconTile.vue';
import AssetPreviewPicker from '@/components/labels/editor/AssetPreviewPicker.vue';
import DesignerCanvas from '@/components/labels/editor/DesignerCanvas.vue';
import ElementInspector from '@/components/labels/editor/ElementInspector.vue';
import LabelInspector from '@/components/labels/editor/LabelInspector.vue';
import LayersPanel from '@/components/labels/editor/LayersPanel.vue';
import QrStylePanel from '@/components/labels/editor/QrStylePanel.vue';
import SheetSetupPanel from '@/components/labels/editor/SheetSetupPanel.vue';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Spinner } from '@/components/ui/spinner';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { createDesigner, DesignerKey } from '@/lib/labels/designer';
import { formatMm, sheetLayout } from '@/lib/labels/layout';
import type { EditorConfig, LabelData, Plantilla } from '@/lib/labels/types';

const props = defineProps<{
    plantilla: Plantilla;
    bases: {
        index: number;
        nombre: string;
        ancho_mm: number;
        alto_mm: number;
    }[];
    config: EditorConfig;
    puedeImprimir: boolean;
    esNueva: boolean;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Etiquetas QR', href: '/etiquetas' },
            { title: 'Plantillas', href: '/etiquetas/plantillas' },
            { title: 'Diseñador', href: '#' },
        ],
    },
});

const d = createDesigner(props.plantilla, props.config);
provide(DesignerKey, d);

const tab = ref<'diseno' | 'qr' | 'hoja'>('diseno');
const saving = ref(false);
const previewAssetId = ref<string | null>(null);
const inspector = ref<InstanceType<typeof ElementInspector> | null>(null);
const canvas = ref<InstanceType<typeof DesignerCanvas> | null>(null);

const layout = computed(() =>
    sheetLayout(d.state.hoja, d.state.ancho_mm, d.state.alto_mm),
);

// Al seleccionar un elemento se muestra su pestaña de propiedades.
watch(d.selectedId, (id) => {
    if (id) {
        tab.value = 'diseno';
    }
});

function onPreviewData(
    data: LabelData,
    logo: string | null,
    publicId: string | null,
) {
    d.previewData.value = data;
    d.companyLogo.value = logo;
    previewAssetId.value = publicId;
}

function save() {
    if (saving.value) {
        return;
    }

    if (!d.state.nombre.trim()) {
        toast.error('Escribe un nombre para la plantilla.');

        return;
    }

    d.commit();
    saving.value = true;
    const data = d.payload();
    const body = {
        nombre: data.nombre,
        descripcion: data.descripcion,
        ancho_mm: data.ancho_mm,
        alto_mm: data.alto_mm,
        radio_mm: data.radio_mm,
        diseno: data.diseno,
        hoja: data.hoja,
        activo: data.activo,
    };
    const options = {
        preserveScroll: true,
        onSuccess: () => d.markSaved(),
        onError: (errors: Record<string, string>) => {
            toast.error(
                Object.values(errors)[0] ?? 'No se pudo guardar la plantilla.',
            );
        },
        onFinish: () => (saving.value = false),
    };

    if (data.id) {
        router.put(`/etiquetas/plantillas/${data.id}`, body, options);
    } else {
        router.post('/etiquetas/plantillas', body, options);
    }
}

function submitForm(action: string, fields: Record<string, string>) {
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = action;
    form.target = '_blank';
    const token =
        document
            .querySelector('meta[name="csrf-token"]')
            ?.getAttribute('content') ?? '';

    for (const [name, value] of Object.entries({ _token: token, ...fields })) {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = name;
        input.value = value;
        form.appendChild(input);
    }

    document.body.appendChild(form);
    form.submit();
    form.remove();
}

function printPreview() {
    d.commit();
    submitForm('/etiquetas/plantillas/vista-previa', {
        plantilla: JSON.stringify(d.payload()),
        activo: previewAssetId.value ?? '',
        modo: layout.value.perPage <= 1 ? 'etiqueta' : 'hoja',
    });
}

function duplicate() {
    if (props.plantilla.id) {
        router.post(`/etiquetas/plantillas/${props.plantilla.id}/duplicar`);
    }
}

function makeDefault() {
    if (props.plantilla.id) {
        router.post(
            `/etiquetas/plantillas/${props.plantilla.id}/predeterminada`,
            {},
            { preserveScroll: true },
        );
    }
}

function destroy() {
    if (
        props.plantilla.id &&
        window.confirm(
            `¿Eliminar la plantilla «${props.plantilla.nombre}»? Las impresiones anteriores conservan su copia.`,
        )
    ) {
        d.markSaved();
        router.delete(`/etiquetas/plantillas/${props.plantilla.id}`);
    }
}

function onKey(event: KeyboardEvent) {
    if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 's') {
        event.preventDefault();
        save();
    }
}

function beforeUnload(event: BeforeUnloadEvent) {
    if (d.dirty.value) {
        event.preventDefault();
    }
}

let removeRouterGuard: (() => void) | null = null;

onMounted(() => {
    window.addEventListener('keydown', onKey);
    window.addEventListener('beforeunload', beforeUnload);
    removeRouterGuard = router.on('before', (event) => {
        const visit = event.detail.visit;

        if (
            d.dirty.value &&
            !saving.value &&
            visit.method === 'get' &&
            !window.confirm(
                'Tienes cambios sin guardar. ¿Salir del diseñador de todos modos?',
            )
        ) {
            return false;
        }
    });
});

onBeforeUnmount(() => {
    window.removeEventListener('keydown', onKey);
    window.removeEventListener('beforeunload', beforeUnload);
    removeRouterGuard?.();
});
</script>

<template>
    <Head :title="`Diseñador · ${d.state.nombre}`" />

    <div
        class="-mx-4 -mt-4 flex h-[calc(100svh-4rem)] min-h-[560px] flex-col overflow-hidden bg-background sm:-mx-6 sm:-mt-6 md:-mb-8 lg:-mx-8"
    >
        <!-- Barra superior -->
        <header
            class="flex h-14 shrink-0 items-center gap-2 border-b border-border bg-card px-2 sm:px-3"
        >
            <Button
                variant="ghost"
                size="icon"
                class="size-10 rounded-xl"
                as-child
                aria-label="Volver a plantillas"
            >
                <Link href="/etiquetas/plantillas"
                    ><ArrowLeft class="size-4"
                /></Link>
            </Button>
            <div class="flex min-w-0 items-center gap-2">
                <IconTile
                    :icon="LayoutTemplate"
                    tone="rose"
                    size="sm"
                    class="hidden md:grid"
                />
                <input
                    v-model="d.state.nombre"
                    type="text"
                    maxlength="120"
                    aria-label="Nombre de la plantilla"
                    class="h-9 w-56 min-w-0 truncate rounded-lg border border-transparent bg-transparent px-2 text-sm font-semibold text-foreground transition-colors outline-none hover:border-border focus-visible:border-ring"
                />
                <span
                    class="hidden shrink-0 rounded-full bg-p-rose px-2 py-0.5 font-mono text-[11px] text-p-rose-ink tabular-nums md:inline"
                    >{{ formatMm(d.state.ancho_mm) }} ×
                    {{ formatMm(d.state.alto_mm) }} mm</span
                >
                <span
                    class="hidden shrink-0 rounded-full px-2 py-0.5 text-[11px] lg:inline"
                    :class="
                        layout.fits
                            ? 'bg-muted text-muted-foreground'
                            : 'bg-p-peach text-p-peach-ink'
                    "
                    >{{
                        layout.fits
                            ? `${layout.perPage} por hoja`
                            : 'No cabe en la hoja'
                    }}</span
                >
                <label
                    v-if="esNueva"
                    class="hidden items-center gap-1.5 text-[11px] text-muted-foreground lg:flex"
                >
                    Partir de
                    <select
                        class="h-8 rounded-lg border border-border bg-background px-1.5 text-xs text-foreground outline-none focus-visible:border-ring"
                        aria-label="Plantilla base"
                        @change="
                            router.get('/etiquetas/plantillas/crear', {
                                base: ($event.target as HTMLSelectElement)
                                    .value,
                            })
                        "
                    >
                        <option
                            v-for="b in bases"
                            :key="b.index"
                            :value="b.index"
                            :selected="
                                b.ancho_mm === plantilla.ancho_mm &&
                                b.alto_mm === plantilla.alto_mm
                            "
                        >
                            {{ b.nombre }}
                        </option>
                    </select>
                </label>
                <span
                    v-if="d.state.es_predeterminada"
                    class="hidden shrink-0 items-center gap-1 rounded-full bg-p-lemon px-2 py-0.5 text-[11px] text-p-lemon-ink lg:inline-flex"
                    ><Star class="size-3 fill-current" /> Predeterminada</span
                >
            </div>

            <div class="ml-auto flex items-center gap-1.5">
                <span
                    v-if="d.dirty.value"
                    class="mr-1 hidden items-center gap-1.5 rounded-full bg-p-peach px-2 py-0.5 text-[11px] text-p-peach-ink sm:inline-flex"
                    aria-live="polite"
                    ><span class="size-1.5 rounded-full bg-current" /> Sin
                    guardar</span
                >
                <Button
                    variant="ghost"
                    size="icon"
                    class="size-9 rounded-lg"
                    :disabled="!d.canUndo.value"
                    aria-label="Deshacer (Ctrl+Z)"
                    title="Deshacer (Ctrl+Z)"
                    @click="d.undo()"
                >
                    <Undo2 class="size-4" />
                </Button>
                <Button
                    variant="ghost"
                    size="icon"
                    class="size-9 rounded-lg"
                    :disabled="!d.canRedo.value"
                    aria-label="Rehacer (Ctrl+Y)"
                    title="Rehacer (Ctrl+Y)"
                    @click="d.redo()"
                >
                    <Redo2 class="size-4" />
                </Button>
                <span class="mx-1 h-5 w-px bg-border" />
                <AssetPreviewPicker
                    :sample="config.sample"
                    @change="onPreviewData"
                />
                <Button
                    variant="outline"
                    size="sm"
                    class="h-9 rounded-xl"
                    @click="printPreview"
                >
                    <Eye class="size-4" />
                    <span class="hidden xl:inline"
                        >Vista previa de impresión</span
                    >
                    <span class="xl:hidden">Vista previa</span>
                </Button>
                <DropdownMenu v-if="plantilla.id">
                    <DropdownMenuTrigger as-child>
                        <Button
                            variant="ghost"
                            size="icon"
                            class="size-9 rounded-lg"
                            aria-label="Más acciones"
                        >
                            <MoreHorizontal class="size-4" />
                        </Button>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent align="end" class="w-56">
                        <DropdownMenuItem @select="duplicate">
                            <Copy class="size-4" /> Duplicar plantilla
                        </DropdownMenuItem>
                        <DropdownMenuItem
                            :disabled="plantilla.es_predeterminada"
                            @select="makeDefault"
                        >
                            <Star class="size-4" /> Usar como predeterminada
                        </DropdownMenuItem>
                        <DropdownMenuSeparator />
                        <DropdownMenuItem
                            :disabled="plantilla.es_predeterminada"
                            class="text-destructive focus:text-destructive"
                            @select="destroy"
                        >
                            <Trash2 class="size-4" /> Eliminar plantilla
                        </DropdownMenuItem>
                    </DropdownMenuContent>
                </DropdownMenu>
                <Button
                    size="sm"
                    class="h-9 rounded-xl px-4"
                    :disabled="saving"
                    title="Guardar (Ctrl+S)"
                    @click="save"
                >
                    <Spinner v-if="saving" />
                    <Save v-else class="size-4" />
                    {{
                        saving
                            ? 'Guardando…'
                            : esNueva
                              ? 'Guardar plantilla'
                              : 'Guardar'
                    }}
                </Button>
            </div>
        </header>

        <div
            class="grid min-h-0 flex-1 grid-cols-[220px_minmax(0,1fr)_296px] xl:grid-cols-[236px_minmax(0,1fr)_312px]"
        >
            <aside
                class="min-h-0 border-r border-border bg-background"
                aria-label="Elementos y capas"
            >
                <LayersPanel />
            </aside>

            <main class="min-h-0 min-w-0" aria-label="Lienzo de la etiqueta">
                <DesignerCanvas
                    ref="canvas"
                    @edit-text="inspector?.focusContent()"
                />
            </main>

            <aside
                class="flex min-h-0 flex-col border-l border-border bg-background"
                aria-label="Propiedades"
            >
                <Tabs v-model="tab" class="flex min-h-0 flex-1 flex-col gap-0">
                    <div class="border-b border-border p-2">
                        <TabsList
                            class="grid h-9 w-full grid-cols-3 rounded-xl"
                        >
                            <TabsTrigger value="diseno" class="text-xs"
                                ><Palette class="size-3.5" />
                                Diseño</TabsTrigger
                            >
                            <TabsTrigger value="qr" class="text-xs"
                                ><QrCode class="size-3.5" /> QR</TabsTrigger
                            >
                            <TabsTrigger value="hoja" class="text-xs"
                                ><FileText class="size-3.5" /> Hoja</TabsTrigger
                            >
                        </TabsList>
                    </div>
                    <TabsContent
                        value="diseno"
                        class="mt-0 min-h-0 flex-1 overflow-y-auto"
                    >
                        <ElementInspector
                            v-if="d.selected.value"
                            ref="inspector"
                            :key="d.selectedId.value ?? ''"
                        />
                        <LabelInspector v-else />
                    </TabsContent>
                    <TabsContent
                        value="qr"
                        class="mt-0 min-h-0 flex-1 overflow-y-auto"
                    >
                        <QrStylePanel />
                    </TabsContent>
                    <TabsContent
                        value="hoja"
                        class="mt-0 min-h-0 flex-1 overflow-y-auto"
                    >
                        <SheetSetupPanel />
                    </TabsContent>
                </Tabs>
            </aside>
        </div>
    </div>
</template>
