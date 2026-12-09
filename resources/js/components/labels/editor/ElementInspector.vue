<script setup lang="ts">
import {
    AlignCenter,
    AlignEndHorizontal,
    AlignHorizontalJustifyCenter,
    AlignLeft,
    AlignRight,
    AlignStartHorizontal,
    AlignStartVertical,
    AlignEndVertical,
    AlignCenterHorizontal,
    AlignCenterVertical,
    Braces,
    Copy,
    Trash2,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import { toast } from 'vue-sonner';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Switch } from '@/components/ui/switch';
import { useDesigner } from '@/lib/labels/designer';
import { ELEMENT_LABELS } from '@/lib/labels/factory';
import type { LabelElement, Rotation } from '@/lib/labels/types';
import ColorField from './ColorField.vue';
import FieldRow from './FieldRow.vue';
import MiniSelect from './MiniSelect.vue';
import MmField from './MmField.vue';
import PanelSection from './PanelSection.vue';
import Segmented from './Segmented.vue';

/**
 * Propiedades del elemento seleccionado: posición y tamaño en mm, rotación,
 * alineación respecto a la etiqueta y las propiedades propias de cada tipo.
 */
const d = useDesigner();
const el = computed(() => d.selected.value as LabelElement);

const ROTATIONS: { value: Rotation; label: string }[] = [
    { value: 0, label: '0°' },
    { value: 90, label: '90°' },
    { value: 180, label: '180°' },
    { value: 270, label: '270°' },
];

const WEIGHTS = [
    { value: 400 as const, label: 'Regular' },
    { value: 500 as const, label: 'Media' },
    { value: 600 as const, label: 'Seminegrita' },
    { value: 700 as const, label: 'Negrita' },
    { value: 800 as const, label: 'Extra negrita' },
];

const LOGO_SOURCES = [
    { value: 'empresa' as const, label: 'Logotipo de la empresa' },
    { value: 'sistema' as const, label: 'Logotipo del sistema' },
    { value: 'personalizado' as const, label: 'Imagen propia' },
];

const fonts = computed(() =>
    d.config.fonts.map((f) => ({ value: f.value, label: f.label })),
);

const contentRef = ref<HTMLTextAreaElement | null>(null);

function token(key: string): string {
    return '{' + key + '}';
}

function insertPlaceholder(key: string) {
    if (el.value.tipo !== 'texto') {
        return;
    }

    const token = `{${key}}`;
    const area = contentRef.value;
    const text = el.value.contenido;

    if (area) {
        const start = area.selectionStart ?? text.length;
        const end = area.selectionEnd ?? text.length;
        el.value.contenido = text.slice(0, start) + token + text.slice(end);
        requestAnimationFrame(() => {
            area.focus();
            area.setSelectionRange(start + token.length, start + token.length);
        });
    } else {
        el.value.contenido = text + token;
    }

    d.commit();
}

function onLogoFile(event: Event) {
    const file = (event.target as HTMLInputElement).files?.[0];

    if (!file || el.value.tipo !== 'logo') {
        return;
    }

    if (file.size > 250 * 1024) {
        toast.error(
            'La imagen pesa más de 250 KB. Usa una versión más ligera (PNG o SVG).',
        );

        return;
    }

    const reader = new FileReader();
    const target = el.value;
    reader.onload = () => {
        if (target.tipo === 'logo') {
            target.src = String(reader.result);
            target.fuente = 'personalizado';
            d.commit();
        }
    };
    reader.readAsDataURL(file);
}

function focusContent() {
    contentRef.value?.focus();
    contentRef.value?.select();
}

const qrSize = computed({
    get: () => el.value.w,
    set: (value: number | null) => {
        el.value.w = value ?? el.value.w;
        el.value.h = el.value.w;
    },
});

defineExpose({ focusContent });
</script>

<template>
    <div v-if="el">
        <div
            class="flex items-center justify-between gap-2 border-b border-border px-3 py-2.5"
        >
            <div class="min-w-0">
                <p class="text-xs font-semibold text-foreground">
                    {{ ELEMENT_LABELS[el.tipo] }}
                </p>
                <input
                    v-model="el.nombre"
                    type="text"
                    maxlength="60"
                    placeholder="Nombre de la capa (opcional)"
                    aria-label="Nombre de la capa"
                    class="w-full bg-transparent text-[11px] text-muted-foreground outline-none placeholder:text-muted-foreground/70 focus:text-foreground"
                />
            </div>
            <div class="flex shrink-0 items-center gap-0.5">
                <Button
                    variant="ghost"
                    size="icon-sm"
                    aria-label="Duplicar elemento (Ctrl+D)"
                    title="Duplicar (Ctrl+D)"
                    @click="d.duplicate()"
                >
                    <Copy class="size-3.5" />
                </Button>
                <Button
                    variant="ghost"
                    size="icon-sm"
                    aria-label="Eliminar elemento (Supr)"
                    title="Eliminar (Supr)"
                    class="hover:text-destructive"
                    @click="d.remove()"
                >
                    <Trash2 class="size-3.5" />
                </Button>
            </div>
        </div>

        <PanelSection title="Posición y tamaño">
            <div class="grid grid-cols-2 gap-1.5">
                <MmField
                    v-model="el.x"
                    label="X"
                    aria-label="Posición horizontal"
                    :disabled="el.bloqueado"
                    @commit="d.commit()"
                />
                <MmField
                    v-model="el.y"
                    label="Y"
                    aria-label="Posición vertical"
                    :disabled="el.bloqueado"
                    @commit="d.commit()"
                />
                <template v-if="el.tipo === 'qr'">
                    <MmField
                        v-model="qrSize"
                        label="L"
                        aria-label="Lado del QR"
                        :min="5"
                        :max="d.maxLabel"
                        :disabled="el.bloqueado"
                        @commit="d.commit()"
                    />
                    <p class="self-center text-[11px] text-muted-foreground">
                        Siempre cuadrado
                    </p>
                </template>
                <template v-else>
                    <MmField
                        v-model="el.w"
                        label="An"
                        aria-label="Ancho"
                        :min="el.tipo === 'linea' ? 0.2 : 1"
                        :max="d.maxLabel"
                        :disabled="el.bloqueado"
                        @commit="d.commit()"
                    />
                    <MmField
                        v-model="el.h"
                        label="Al"
                        aria-label="Alto"
                        :min="el.tipo === 'linea' ? 0.2 : 1"
                        :max="d.maxLabel"
                        :disabled="el.bloqueado"
                        @commit="d.commit()"
                    />
                </template>
            </div>
            <div
                class="grid grid-cols-6 gap-0.5 rounded-md bg-muted/70 p-0.5"
                role="toolbar"
                aria-label="Alinear en la etiqueta"
            >
                <button
                    v-for="a in [
                        {
                            k: 'left',
                            icon: AlignStartVertical,
                            label: 'Alinear a la izquierda',
                        },
                        {
                            k: 'hcenter',
                            icon: AlignCenterVertical,
                            label: 'Centrar horizontalmente',
                        },
                        {
                            k: 'right',
                            icon: AlignEndVertical,
                            label: 'Alinear a la derecha',
                        },
                        {
                            k: 'top',
                            icon: AlignStartHorizontal,
                            label: 'Alinear arriba',
                        },
                        {
                            k: 'vcenter',
                            icon: AlignCenterHorizontal,
                            label: 'Centrar verticalmente',
                        },
                        {
                            k: 'bottom',
                            icon: AlignEndHorizontal,
                            label: 'Alinear abajo',
                        },
                    ] as const"
                    :key="a.k"
                    type="button"
                    class="flex h-6 items-center justify-center rounded-[5px] text-muted-foreground hover:bg-background hover:text-foreground focus-visible:ring-[3px] focus-visible:ring-ring/25 focus-visible:outline-none disabled:opacity-40"
                    :aria-label="a.label"
                    :title="a.label"
                    :disabled="el.bloqueado"
                    @click="d.align(a.k)"
                >
                    <component :is="a.icon" class="size-3.5" />
                </button>
            </div>
            <FieldRow v-if="el.tipo !== 'qr'" label="Rotación">
                <Segmented
                    v-model="el.rotacion"
                    :options="ROTATIONS"
                    aria-label="Rotación"
                />
            </FieldRow>
        </PanelSection>

        <!-- Texto -->
        <template v-if="el.tipo === 'texto'">
            <PanelSection title="Contenido">
                <template #actions>
                    <DropdownMenu>
                        <DropdownMenuTrigger as-child>
                            <Button
                                variant="ghost"
                                size="xs"
                                class="h-6 text-[11px]"
                            >
                                <Braces class="size-3" />
                                Insertar dato
                            </Button>
                        </DropdownMenuTrigger>
                        <DropdownMenuContent align="end" class="w-60">
                            <DropdownMenuLabel class="text-xs"
                                >Datos del activo</DropdownMenuLabel
                            >
                            <DropdownMenuSeparator />
                            <DropdownMenuItem
                                v-for="p in d.config.placeholders"
                                :key="p.key"
                                class="flex items-center justify-between gap-3 text-xs"
                                @select="insertPlaceholder(p.key)"
                            >
                                <span>{{ p.label }}</span>
                                <span
                                    class="font-mono text-[10px] text-muted-foreground"
                                    >{{ token(p.key) }}</span
                                >
                            </DropdownMenuItem>
                        </DropdownMenuContent>
                    </DropdownMenu>
                </template>
                <textarea
                    id="el-contenido"
                    ref="contentRef"
                    v-model="el.contenido"
                    rows="2"
                    maxlength="300"
                    aria-label="Contenido del texto"
                    class="w-full resize-y rounded-md border border-transparent bg-muted/70 px-2 py-1.5 font-mono text-xs leading-relaxed text-foreground outline-none hover:border-border focus-visible:border-ring focus-visible:bg-background"
                />
                <p class="text-[11px] text-muted-foreground">
                    Los datos entre llaves se reemplazan por los de cada activo.
                    Si el dato está vacío, el texto se omite.
                </p>
            </PanelSection>

            <PanelSection title="Tipografía">
                <MiniSelect
                    v-model="el.familia"
                    :options="fonts"
                    aria-label="Familia tipográfica"
                />
                <div class="grid grid-cols-2 gap-1.5">
                    <MmField
                        v-model="el.tamano_pt"
                        label="pt"
                        aria-label="Tamaño máximo en puntos"
                        unit=""
                        :min="3"
                        :max="72"
                        :step="0.5"
                        @commit="d.commit()"
                    />
                    <MiniSelect
                        v-model="el.peso"
                        :options="WEIGHTS"
                        aria-label="Grosor"
                    />
                </div>
                <div class="grid grid-cols-2 gap-1.5">
                    <Segmented
                        v-model="el.alineacion"
                        :options="[
                            {
                                value: 'left',
                                label: 'Izquierda',
                                icon: AlignLeft,
                            },
                            {
                                value: 'center',
                                label: 'Centro',
                                icon: AlignCenter,
                            },
                            {
                                value: 'right',
                                label: 'Derecha',
                                icon: AlignRight,
                            },
                        ]"
                        aria-label="Alineación horizontal"
                        icon-only
                    />
                    <Segmented
                        v-model="el.alineacion_v"
                        :options="[
                            {
                                value: 'top',
                                label: 'Arriba',
                                icon: AlignStartHorizontal,
                            },
                            {
                                value: 'middle',
                                label: 'En medio',
                                icon: AlignHorizontalJustifyCenter,
                            },
                            {
                                value: 'bottom',
                                label: 'Abajo',
                                icon: AlignEndHorizontal,
                            },
                        ]"
                        aria-label="Alineación vertical"
                        icon-only
                    />
                </div>
                <ColorField
                    v-model="el.color as string | null"
                    label="Color del texto"
                />
                <FieldRow label="Fondo">
                    <ColorField
                        v-model="el.fondo"
                        label="Fondo del texto"
                        nullable
                    />
                </FieldRow>
                <div class="grid grid-cols-3 gap-1.5">
                    <MmField
                        v-model="el.max_lineas"
                        label="Lín"
                        aria-label="Máximo de líneas"
                        unit=""
                        :min="1"
                        :max="6"
                        :step="1"
                        :decimals="0"
                        @commit="d.commit()"
                    />
                    <MmField
                        v-model="el.interlineado"
                        label="↕"
                        aria-label="Interlineado"
                        unit=""
                        :min="0.8"
                        :max="2"
                        :step="0.05"
                        :decimals="2"
                        @commit="d.commit()"
                    />
                    <MmField
                        v-model="el.espaciado"
                        label="↔"
                        aria-label="Espaciado entre letras"
                        unit="em"
                        :min="-0.05"
                        :max="0.4"
                        :step="0.01"
                        :decimals="2"
                        @commit="d.commit()"
                    />
                </div>
                <label
                    class="flex items-center justify-between gap-2 text-xs text-foreground"
                >
                    Mayúsculas
                    <Switch v-model="el.mayusculas" aria-label="Mayúsculas" />
                </label>
                <label
                    class="flex items-center justify-between gap-2 text-xs text-foreground"
                >
                    <span>
                        Reducir para que quepa
                        <span class="block text-[11px] text-muted-foreground"
                            >El tamaño en pt es el máximo.</span
                        >
                    </span>
                    <Switch
                        v-model="el.ajustar"
                        aria-label="Reducir el texto para que quepa"
                    />
                </label>
            </PanelSection>
        </template>

        <!-- Logo -->
        <PanelSection v-else-if="el.tipo === 'logo'" title="Imagen">
            <MiniSelect
                v-model="el.fuente"
                :options="LOGO_SOURCES"
                aria-label="Origen del logotipo"
            />
            <p
                v-if="el.fuente === 'empresa'"
                class="text-[11px] text-muted-foreground"
            >
                Se usa el logotipo configurado en cada empresa; si no tiene, el
                del sistema.
            </p>
            <template v-if="el.fuente === 'personalizado'">
                <label
                    class="flex h-8 cursor-pointer items-center justify-center rounded-md border border-dashed border-border text-xs text-muted-foreground focus-within:ring-2 focus-within:ring-ring hover:border-primary/50 hover:text-foreground"
                >
                    {{
                        el.src
                            ? 'Cambiar imagen'
                            : 'Elegir imagen (PNG, JPG o SVG, máx. 250 KB)'
                    }}
                    <input
                        type="file"
                        accept="image/png,image/jpeg,image/svg+xml,image/webp"
                        class="sr-only"
                        @change="onLogoFile"
                    />
                </label>
            </template>
        </PanelSection>

        <!-- Rectángulo -->
        <PanelSection v-else-if="el.tipo === 'rect'" title="Relleno y borde">
            <FieldRow label="Relleno">
                <ColorField v-model="el.relleno" label="Relleno" nullable />
            </FieldRow>
            <FieldRow label="Borde">
                <ColorField
                    v-model="el.color as string | null"
                    label="Color del borde"
                />
            </FieldRow>
            <div class="grid grid-cols-2 gap-1.5">
                <MmField
                    v-model="el.grosor_mm"
                    label="Gr"
                    aria-label="Grosor del borde"
                    :min="0"
                    :max="5"
                    @commit="d.commit()"
                />
                <MmField
                    v-model="el.radio_mm"
                    label="R"
                    aria-label="Radio de las esquinas"
                    :min="0"
                    :max="30"
                    @commit="d.commit()"
                />
            </div>
        </PanelSection>

        <!-- Línea -->
        <PanelSection v-else-if="el.tipo === 'linea'" title="Trazo">
            <ColorField
                v-model="el.color as string | null"
                label="Color de la línea"
            />
            <MmField
                v-model="el.grosor_mm"
                label="Gr"
                aria-label="Grosor de la línea"
                :min="0.1"
                :max="5"
                @commit="d.commit()"
            />
            <p class="text-[11px] text-muted-foreground">
                Horizontal si es más ancha que alta; vertical en caso contrario.
            </p>
        </PanelSection>

        <PanelSection v-else-if="el.tipo === 'qr'" title="Código QR">
            <p class="text-[11px] leading-relaxed text-muted-foreground">
                Codifica la URL pública permanente del activo. Formas, colores y
                logotipo central se configuran en la pestaña «QR». Para que se
                lea bien, procura que mida al menos 15 mm.
            </p>
            <p
                v-if="el.w < 15"
                class="rounded-md bg-amber-500/10 px-2 py-1.5 text-[11px] text-amber-700 dark:text-amber-400"
            >
                Con {{ el.w }} mm el QR puede costar trabajo leerlo con
                celulares antiguos.
            </p>
        </PanelSection>
    </div>
</template>
