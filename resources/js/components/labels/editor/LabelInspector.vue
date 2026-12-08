<script setup lang="ts">
import { computed } from 'vue';
import { Switch } from '@/components/ui/switch';
import { useDesigner } from '@/lib/labels/designer';
import ColorField from './ColorField.vue';
import FieldRow from './FieldRow.vue';
import MmField from './MmField.vue';
import PanelSection from './PanelSection.vue';

/**
 * Propiedades de la etiqueta cuando no hay un elemento seleccionado.
 */
const d = useDesigner();
const s = d.state;

const ancho = computed({
    get: () => s.ancho_mm as number | null,
    set: (value: number | null) =>
        d.resizeLabel(value ?? s.ancho_mm, s.alto_mm),
});
const alto = computed({
    get: () => s.alto_mm as number | null,
    set: (value: number | null) =>
        d.resizeLabel(s.ancho_mm, value ?? s.alto_mm),
});
const fondo = computed({
    get: () => s.diseno.fondo as string | null,
    set: (value: string | null) => (s.diseno.fondo = value ?? '#ffffff'),
});
const bordeColor = computed({
    get: () => s.diseno.borde.color as string | null,
    set: (value: string | null) => (s.diseno.borde.color = value ?? '#0f172a'),
});
const descripcion = computed({
    get: () => s.descripcion ?? '',
    set: (value: string) => (s.descripcion = value || null),
});
</script>

<template>
    <div>
        <div class="border-b border-border px-3 py-2.5">
            <p class="text-xs font-semibold text-foreground">Etiqueta</p>
            <p class="text-[11px] text-muted-foreground">
                Selecciona un elemento en el lienzo o en la lista de capas para
                editarlo.
            </p>
        </div>

        <PanelSection title="Tamaño">
            <div class="grid grid-cols-2 gap-1.5">
                <MmField
                    v-model="ancho"
                    label="An"
                    aria-label="Ancho de la etiqueta"
                    :min="d.minLabel"
                    :max="d.maxLabel"
                    @commit="d.commit()"
                />
                <MmField
                    v-model="alto"
                    label="Al"
                    aria-label="Alto de la etiqueta"
                    :min="d.minLabel"
                    :max="d.maxLabel"
                    @commit="d.commit()"
                />
            </div>
            <FieldRow label="Esquinas">
                <MmField
                    v-model="s.radio_mm"
                    label="R"
                    aria-label="Radio de las esquinas del troquel"
                    :min="0"
                    :max="Math.min(s.ancho_mm, s.alto_mm) / 2"
                    @commit="d.commit()"
                />
            </FieldRow>
            <p class="text-[11px] text-muted-foreground">
                También puedes arrastrar el borde derecho, el inferior o la
                esquina de la etiqueta en el lienzo.
            </p>
        </PanelSection>

        <PanelSection title="Apariencia">
            <FieldRow label="Fondo">
                <ColorField v-model="fondo" label="Color de fondo" />
            </FieldRow>
            <label
                class="flex items-center justify-between gap-2 text-xs text-foreground"
            >
                Borde impreso
                <Switch
                    v-model="s.diseno.borde.visible"
                    aria-label="Borde impreso"
                />
            </label>
            <template v-if="s.diseno.borde.visible">
                <FieldRow label="Color">
                    <ColorField v-model="bordeColor" label="Color del borde" />
                </FieldRow>
                <FieldRow label="Grosor">
                    <MmField
                        v-model="s.diseno.borde.grosor_mm"
                        label="Gr"
                        aria-label="Grosor del borde"
                        :min="0.1"
                        :max="2"
                        @commit="d.commit()"
                    />
                </FieldRow>
            </template>
        </PanelSection>

        <PanelSection title="Plantilla">
            <textarea
                v-model="descripcion"
                rows="3"
                maxlength="500"
                placeholder="Descripción: para qué equipos sirve, hoja que usa…"
                aria-label="Descripción de la plantilla"
                class="w-full resize-y rounded-md border border-transparent bg-muted/70 px-2 py-1.5 text-xs leading-relaxed text-foreground outline-none placeholder:text-muted-foreground hover:border-border focus-visible:border-ring focus-visible:bg-background"
            />
            <label
                class="flex items-center justify-between gap-2 text-xs text-foreground"
            >
                <span>
                    Disponible para imprimir
                    <span class="block text-[11px] text-muted-foreground"
                        >Si la desactivas, no aparece en el centro de
                        impresión.</span
                    >
                </span>
                <Switch
                    v-model="s.activo"
                    aria-label="Disponible para imprimir"
                />
            </label>
        </PanelSection>
    </div>
</template>
