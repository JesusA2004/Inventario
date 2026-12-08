<script setup lang="ts">
import { nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';

/**
 * Texto que se reduce (de 0.25 pt en 0.25 pt) hasta caber en su caja y en
 * su número máximo de líneas: el mismo algoritmo del script de impresión
 * (resources/views/labels/sheet.blade.php).
 */
const props = defineProps<{
    text: string;
    maxPt: number;
    scale: number;
    lines: number;
    fit: boolean;
    family: string;
    weight: number;
    color: string;
    align: 'left' | 'center' | 'right';
    lineHeight: number;
    letterSpacing: number;
}>();

const el = ref<HTMLElement | null>(null);
const pt = ref(props.maxPt);

const PT_TO_MM = 25.4 / 72;

function px(value: number): string {
    return `${value * PT_TO_MM * props.scale}px`;
}

function run() {
    const node = el.value;
    const box = node?.parentElement;

    if (!node || !box) {
        return;
    }

    let size = props.maxPt;
    node.style.fontSize = px(size);

    if (!props.fit) {
        pt.value = size;

        return;
    }

    node.style.webkitLineClamp = 'unset';
    node.style.display = 'block';

    for (let i = 0; i < 240 && size > 3; i++) {
        const lh = parseFloat(getComputedStyle(node).lineHeight) || 1;
        const tooTall = node.scrollHeight > box.clientHeight + 0.5;
        const tooWide = node.scrollWidth > node.clientWidth + 0.5;
        const tooMany = Math.round(node.scrollHeight / lh) > props.lines;

        if (!tooTall && !tooWide && !tooMany) {
            break;
        }

        size -= 0.25;
        node.style.fontSize = px(size);
    }

    node.style.display = '';
    node.style.webkitLineClamp = String(props.lines);
    pt.value = size;
}

let observer: ResizeObserver | null = null;

onMounted(() => {
    run();

    if (el.value?.parentElement && typeof ResizeObserver !== 'undefined') {
        observer = new ResizeObserver(() => run());
        observer.observe(el.value.parentElement);
    }

    document.fonts?.ready.then(() => run());
});

onBeforeUnmount(() => observer?.disconnect());

watch(
    () => [
        props.text,
        props.maxPt,
        props.scale,
        props.lines,
        props.fit,
        props.family,
        props.weight,
        props.lineHeight,
        props.letterSpacing,
    ],
    () => nextTick(run),
);

defineExpose({ pt });
</script>

<template>
    <div
        ref="el"
        class="w-full overflow-hidden break-words"
        :class="lines === 1 ? 'whitespace-nowrap' : ''"
        :style="{
            fontFamily: family,
            fontWeight: weight,
            fontSize: px(pt),
            lineHeight: lineHeight,
            letterSpacing: `${letterSpacing}em`,
            color,
            textAlign: align,
            maxHeight: '100%',
            display: lines === 1 ? 'block' : '-webkit-box',
            WebkitBoxOrient: 'vertical',
            WebkitLineClamp: lines,
        }"
    >
        {{ text }}
    </div>
</template>
