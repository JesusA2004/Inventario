import type { InjectionKey } from 'vue';
import { computed, inject, reactive, ref, watch } from 'vue';
import { clonePlantilla, createElement, uid } from './factory';
import { clamp, mm } from './layout';
import type {
    EditorConfig,
    ElementType,
    LabelData,
    LabelElement,
    Plantilla,
} from './types';

export type Designer = ReturnType<typeof createDesigner>;

export const DesignerKey: InjectionKey<Designer> = Symbol('label-designer');

export function useDesigner(): Designer {
    const designer = inject(DesignerKey);

    if (!designer) {
        throw new Error('useDesigner() debe usarse dentro del diseñador.');
    }

    return designer;
}

/**
 * Estado del diseñador: la plantilla en edición, la selección, los datos de
 * vista previa y el historial (deshacer/rehacer).
 *
 * El historial guarda «fotos» JSON: cualquier cambio se consolida tras
 * 350 ms sin actividad, o de inmediato al soltar un arrastre (commit()).
 */
export function createDesigner(initial: Plantilla, config: EditorConfig) {
    const state = reactive<Plantilla>(clonePlantilla(initial));
    const selectedId = ref<string | null>(null);
    const previewData = ref<LabelData>({ ...config.sample });
    const companyLogo = ref<string | null>(null);
    const interacting = ref(false);

    const minLabel = config.limits.min_label_mm;
    const maxLabel = config.limits.max_label_mm;

    // ---- historial -------------------------------------------------------
    const past = ref<string[]>([]);
    const future = ref<string[]>([]);
    let committed = JSON.stringify(state);
    let restoring = false;
    let timer: ReturnType<typeof setTimeout> | null = null;
    const savedSnapshot = ref(committed);

    function commit() {
        if (timer) {
            clearTimeout(timer);
            timer = null;
        }

        const now = JSON.stringify(state);

        if (now !== committed) {
            past.value.push(committed);

            if (past.value.length > 150) {
                past.value.shift();
            }

            committed = now;
            future.value = [];
        }
    }

    watch(
        state,
        () => {
            if (restoring || interacting.value) {
                return;
            }

            if (timer) {
                clearTimeout(timer);
            }

            timer = setTimeout(commit, 350);
        },
        { deep: true },
    );

    function restore(json: string) {
        restoring = true;
        const data = JSON.parse(json) as Plantilla;
        Object.assign(state, data);
        committed = json;

        if (
            selectedId.value &&
            !state.diseno.elements.some((e) => e.id === selectedId.value)
        ) {
            selectedId.value = null;
        }

        queueMicrotask(() => (restoring = false));
    }

    function undo() {
        commit();
        const previous = past.value.pop();

        if (previous === undefined) {
            return;
        }

        future.value.push(committed);
        restore(previous);
    }

    function redo() {
        commit();
        const next = future.value.pop();

        if (next === undefined) {
            return;
        }

        past.value.push(committed);
        restore(next);
    }

    const canUndo = computed(() => past.value.length > 0);
    const canRedo = computed(() => future.value.length > 0);
    const dirty = computed(() => {
        // Se recalcula al cambiar el estado o al guardar.
        void past.value.length;
        void future.value.length;

        return JSON.stringify(state) !== savedSnapshot.value;
    });

    function markSaved() {
        commit();
        savedSnapshot.value = JSON.stringify(state);
    }

    // ---- selección y elementos ------------------------------------------
    const selected = computed<LabelElement | null>(
        () =>
            state.diseno.elements.find((e) => e.id === selectedId.value) ??
            null,
    );

    function select(id: string | null) {
        selectedId.value = id;
    }

    function add(tipo: ElementType) {
        if (state.diseno.elements.length >= config.limits.max_elements) {
            return null;
        }

        const element = createElement(tipo, state.ancho_mm, state.alto_mm);
        state.diseno.elements.push(element);
        selectedId.value = element.id;
        commit();

        return element;
    }

    function remove(id = selectedId.value) {
        const index = state.diseno.elements.findIndex((e) => e.id === id);

        if (index < 0) {
            return;
        }

        state.diseno.elements.splice(index, 1);
        selectedId.value = null;
        commit();
    }

    function duplicate(id = selectedId.value) {
        const index = state.diseno.elements.findIndex((e) => e.id === id);

        if (
            index < 0 ||
            state.diseno.elements.length >= config.limits.max_elements
        ) {
            return;
        }

        const source = state.diseno.elements[index];
        const copy = {
            ...JSON.parse(JSON.stringify(source)),
            id: uid(source.tipo),
            x: mm(Math.min(source.x + 1, state.ancho_mm - 1)),
            y: mm(Math.min(source.y + 1, state.alto_mm - 1)),
            bloqueado: false,
        } as LabelElement;
        state.diseno.elements.splice(index + 1, 0, copy);
        selectedId.value = copy.id;
        commit();
    }

    /** Mueve una capa: +1 = hacia el frente, -1 = hacia el fondo. */
    function reorder(id: string, toIndex: number) {
        const list = state.diseno.elements;
        const from = list.findIndex((e) => e.id === id);

        if (from < 0) {
            return;
        }

        const target = clamp(toIndex, 0, list.length - 1);
        const [item] = list.splice(from, 1);
        list.splice(target, 0, item);
        commit();
    }

    function nudge(dx: number, dy: number) {
        const el = selected.value;

        if (!el || el.bloqueado) {
            return;
        }

        el.x = mm(clamp(el.x + dx, -el.w + 1, state.ancho_mm - 0.5));
        el.y = mm(clamp(el.y + dy, -el.h + 0.1, state.alto_mm - 0.1));
    }

    function resizeLabel(w: number, h: number) {
        state.ancho_mm = mm(clamp(w, minLabel, maxLabel));
        state.alto_mm = mm(clamp(h, minLabel, maxLabel));
        state.radio_mm = mm(
            Math.min(
                state.radio_mm,
                Math.min(state.ancho_mm, state.alto_mm) / 2,
            ),
        );
    }

    /** Alinea el elemento seleccionado respecto a la etiqueta. */
    function align(
        where: 'left' | 'hcenter' | 'right' | 'top' | 'vcenter' | 'bottom',
    ) {
        const el = selected.value;

        if (!el || el.bloqueado) {
            return;
        }

        if (where === 'left') {
            el.x = 0;
        }

        if (where === 'hcenter') {
            el.x = mm((state.ancho_mm - el.w) / 2);
        }

        if (where === 'right') {
            el.x = mm(state.ancho_mm - el.w);
        }

        if (where === 'top') {
            el.y = 0;
        }

        if (where === 'vcenter') {
            el.y = mm((state.alto_mm - el.h) / 2);
        }

        if (where === 'bottom') {
            el.y = mm(state.alto_mm - el.h);
        }

        commit();
    }

    function payload() {
        return JSON.parse(JSON.stringify(state)) as Plantilla;
    }

    return {
        state,
        config,
        selectedId,
        selected,
        previewData,
        companyLogo,
        interacting,
        select,
        add,
        remove,
        duplicate,
        reorder,
        nudge,
        resizeLabel,
        align,
        undo,
        redo,
        commit,
        canUndo,
        canRedo,
        dirty,
        markSaved,
        payload,
        minLabel,
        maxLabel,
    };
}
