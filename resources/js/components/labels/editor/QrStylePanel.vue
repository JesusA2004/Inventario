<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue';
import { Switch } from '@/components/ui/switch';
import { useDesigner } from '@/lib/labels/designer';
import { fetchQrSvg, svgDataUri } from '@/lib/labels/qrPreview';
import type { QrStyle } from '@/lib/labels/types';
import ColorField from './ColorField.vue';
import FieldRow from './FieldRow.vue';
import MiniSelect from './MiniSelect.vue';
import MmField from './MmField.vue';
import PanelSection from './PanelSection.vue';

/**
 * Estilo del QR con muestras visuales de cada forma (renderizadas por el
 * mismo motor que imprime) y advertencia de contraste.
 */
const d = useDesigner();
const qr = computed(() => d.state.diseno.qr);

const MODULE_LABELS: Record<string, string> = {
    square: 'Cuadrados',
    rounded: 'Redondeados',
    dots: 'Puntos',
    diamond: 'Rombos',
    fluid: 'Fluido',
    bars: 'Barras',
};
const FRAME_LABELS: Record<string, string> = {
    square: 'Cuadrado',
    rounded: 'Redondeado',
    circle: 'Circular',
    leaf: 'Hoja',
};
const BALL_LABELS: Record<string, string> = {
    square: 'Cuadrado',
    rounded: 'Redondeado',
    circle: 'Círculo',
    diamond: 'Rombo',
    leaf: 'Hoja',
};

type Group = {
    key: 'module' | 'eye_frame' | 'eye_ball';
    title: string;
    values: string[];
    labels: Record<string, string>;
};

const groups = computed<Group[]>(() => [
    {
        key: 'module',
        title: 'Módulos',
        values: d.config.qr.modules,
        labels: MODULE_LABELS,
    },
    {
        key: 'eye_frame',
        title: 'Marco de los ojos',
        values: d.config.qr.eye_frames,
        labels: FRAME_LABELS,
    },
    {
        key: 'eye_ball',
        title: 'Centro de los ojos',
        values: d.config.qr.eye_balls,
        labels: BALL_LABELS,
    },
]);

// Muestras: sólo cambia la forma; colores neutros para no pedir 15 SVG
// nuevos cada vez que se mueve el selector de color.
const swatches = ref<Record<string, string>>({});
const SWATCH_DATA = 'https://qr.local/m';

async function loadSwatches() {
    const base: Partial<QrStyle> = {
        module: qr.value.module,
        eye_frame: qr.value.eye_frame,
        eye_ball: qr.value.eye_ball,
        quiet_zone: 0,
    };

    for (const group of groups.value) {
        for (const value of group.values) {
            const style = { ...base, [group.key]: value };
            const key = `${group.key}:${value}`;
            fetchQrSvg(style, SWATCH_DATA)
                .then(
                    (svg) =>
                        (swatches.value = {
                            ...swatches.value,
                            [key]: svgDataUri(svg),
                        }),
                )
                .catch(() => undefined);
        }
    }
}

let timer: ReturnType<typeof setTimeout> | null = null;

watch(
    () => [qr.value.module, qr.value.eye_frame, qr.value.eye_ball],
    () => {
        if (timer) {
            clearTimeout(timer);
        }

        timer = setTimeout(loadSwatches, 250);
    },
);

onMounted(loadSwatches);

function choose(key: Group['key'], value: string) {
    qr.value[key] = value;
    d.commit();
}

// Contraste WCAG entre módulos y fondo: por debajo de ~4:1 los lectores
// fallan con frecuencia.
function luminance(hex: string): number {
    const h = hex.replace('#', '');
    const full =
        h.length === 3
            ? h
                  .split('')
                  .map((c) => c + c)
                  .join('')
            : h.slice(0, 6);
    const [r, g, b] = [0, 2, 4].map((i) => {
        const c = parseInt(full.slice(i, i + 2), 16) / 255;

        return c <= 0.03928 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4;
    });

    return 0.2126 * r + 0.7152 * g + 0.0722 * b;
}

const contrast = computed(() => {
    const bg =
        qr.value.background === 'transparent'
            ? d.state.diseno.fondo
            : qr.value.background;
    const colors = [
        qr.value.foreground,
        qr.value.eye_color,
        qr.value.eye_ball_color,
    ].filter((c): c is string => !!c);
    const lb = luminance(bg);

    return Math.min(
        ...colors.map((c) => {
            const lc = luminance(c);

            return (Math.max(lb, lc) + 0.05) / (Math.min(lb, lc) + 0.05);
        }),
    );
});

const inverted = computed(() => {
    const bg =
        qr.value.background === 'transparent'
            ? d.state.diseno.fondo
            : qr.value.background;

    return luminance(qr.value.foreground) > luminance(bg);
});

const transparentBg = computed({
    get: () => qr.value.background === 'transparent',
    set: (value: boolean) => {
        qr.value.background = value ? 'transparent' : '#ffffff';
    },
});

const backgroundColor = computed({
    get: () =>
        qr.value.background === 'transparent' ? null : qr.value.background,
    set: (value: string | null) => {
        qr.value.background = value ?? '#ffffff';
    },
});

const foreground = computed({
    get: () => qr.value.foreground as string | null,
    set: (value: string | null) => {
        qr.value.foreground = value ?? '#0f172a';
    },
});

const logoSize = computed({
    get: () => Math.round(qr.value.logo_size * 100),
    set: (value: number | null) => {
        qr.value.logo_size = (value ?? 22) / 100;
    },
});

const quietZone = computed({
    get: () => qr.value.quiet_zone as number | null,
    set: (value: number | null) => {
        qr.value.quiet_zone = value ?? 2;
    },
});
</script>

<template>
    <div>
        <PanelSection
            v-for="group in groups"
            :key="group.key"
            :title="group.title"
        >
            <div
                class="grid gap-1.5"
                :class="
                    group.values.length > 5
                        ? 'grid-cols-6'
                        : group.values.length === 5
                          ? 'grid-cols-5'
                          : 'grid-cols-4'
                "
                role="radiogroup"
                :aria-label="group.title"
            >
                <button
                    v-for="value in group.values"
                    :key="value"
                    type="button"
                    role="radio"
                    :aria-checked="qr[group.key] === value"
                    :aria-label="group.labels[value] ?? value"
                    :title="group.labels[value] ?? value"
                    class="group flex aspect-square items-center justify-center rounded-md border bg-white p-1 transition-colors focus-visible:ring-[3px] focus-visible:ring-ring/25 focus-visible:outline-none"
                    :class="
                        qr[group.key] === value
                            ? 'border-primary ring-1 ring-primary'
                            : 'border-border hover:border-foreground/30'
                    "
                    @click="choose(group.key, value)"
                >
                    <img
                        v-if="swatches[`${group.key}:${value}`]"
                        :src="swatches[`${group.key}:${value}`]"
                        alt=""
                        class="size-full"
                    />
                    <span
                        v-else
                        class="size-full animate-pulse rounded-sm bg-slate-100 motion-reduce:animate-none"
                    />
                </button>
            </div>
        </PanelSection>

        <PanelSection title="Color">
            <FieldRow label="Módulos">
                <ColorField v-model="foreground" label="Color de los módulos" />
            </FieldRow>
            <FieldRow label="Ojos">
                <ColorField
                    v-model="qr.eye_color"
                    label="Color del marco de los ojos"
                    nullable
                />
            </FieldRow>
            <FieldRow label="Centro ojos">
                <ColorField
                    v-model="qr.eye_ball_color"
                    label="Color del centro de los ojos"
                    nullable
                />
            </FieldRow>
            <FieldRow label="Fondo">
                <ColorField
                    v-if="!transparentBg"
                    v-model="backgroundColor"
                    label="Fondo del QR"
                />
                <p v-else class="text-[11px] text-muted-foreground">
                    Usa el fondo de la etiqueta
                </p>
            </FieldRow>
            <label
                class="flex items-center justify-between gap-2 text-xs text-foreground"
            >
                Fondo transparente
                <Switch
                    v-model="transparentBg"
                    aria-label="Fondo transparente"
                />
            </label>
            <p
                v-if="contrast < 4 || inverted"
                class="rounded-md bg-amber-500/10 px-2 py-1.5 text-[11px] leading-relaxed text-amber-700 dark:text-amber-400"
                role="status"
            >
                <template v-if="inverted"
                    >Los módulos son más claros que el fondo: muchos lectores no
                    leen QR invertidos.</template
                >
                <template v-else
                    >Contraste bajo ({{ contrast.toFixed(1) }}:1). Usa un color
                    más oscuro para que se lea a la primera.</template
                >
            </p>
        </PanelSection>

        <PanelSection title="Márgenes y logotipo">
            <FieldRow label="Zona libre">
                <MmField
                    v-model="quietZone"
                    label="M"
                    aria-label="Zona silenciosa en módulos"
                    unit="mód."
                    :min="0"
                    :max="6"
                    :step="1"
                    :decimals="0"
                />
            </FieldRow>
            <p class="text-[11px] text-muted-foreground">
                Margen blanco alrededor del QR. Si la etiqueta ya deja espacio
                libre puedes reducirlo a 1.
            </p>
            <FieldRow label="Logo central">
                <MiniSelect
                    v-model="qr.logo_fuente"
                    :options="[
                        { value: 'ninguno', label: 'Sin logotipo' },
                        { value: 'empresa', label: 'Logotipo de la empresa' },
                        { value: 'sistema', label: 'Logotipo del sistema' },
                    ]"
                    aria-label="Logotipo al centro del QR"
                />
            </FieldRow>
            <FieldRow v-if="qr.logo_fuente !== 'ninguno'" label="Tamaño logo">
                <MmField
                    v-model="logoSize"
                    label="%"
                    aria-label="Tamaño del logotipo"
                    unit="%"
                    :min="12"
                    :max="26"
                    :step="1"
                    :decimals="0"
                />
            </FieldRow>
        </PanelSection>
    </div>
</template>
