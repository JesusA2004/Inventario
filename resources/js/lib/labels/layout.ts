import type { Hoja } from './types';

export type SheetLayout = {
    paperW: number;
    paperH: number;
    columns: number;
    rows: number;
    perPage: number;
    fitColumns: number;
    fitRows: number;
    fits: boolean;
    clamped: boolean;
    usedW: number;
    usedH: number;
    slots: { x: number; y: number }[];
};

/**
 * Misma fórmula que LabelTemplateService::layout() en el servidor:
 * columnas = ⌊(ancho útil + separación) / (ancho etiqueta + separación)⌋.
 */
export function sheetLayout(hoja: Hoja, w: number, h: number): SheetLayout {
    const availW = hoja.ancho_mm - hoja.margen_izquierdo - hoja.margen_derecho;
    const availH = hoja.alto_mm - hoja.margen_superior - hoja.margen_inferior;
    const eps = 0.01;
    const fitColumns =
        availW + eps >= w
            ? Math.floor(
                  (availW + hoja.separacion_x + eps) / (w + hoja.separacion_x),
              )
            : 0;
    const fitRows =
        availH + eps >= h
            ? Math.floor(
                  (availH + hoja.separacion_y + eps) / (h + hoja.separacion_y),
              )
            : 0;
    const columns = hoja.columnas
        ? Math.min(hoja.columnas, fitColumns)
        : fitColumns;
    const rows = hoja.filas ? Math.min(hoja.filas, fitRows) : fitRows;
    const clamped =
        (!!hoja.columnas && hoja.columnas > fitColumns) ||
        (!!hoja.filas && hoja.filas > fitRows);

    const slots: { x: number; y: number }[] = [];

    for (let r = 0; r < rows; r++) {
        for (let c = 0; c < columns; c++) {
            slots.push({
                x:
                    hoja.margen_izquierdo +
                    c * (w + hoja.separacion_x) +
                    hoja.desfase_x,
                y:
                    hoja.margen_superior +
                    r * (h + hoja.separacion_y) +
                    hoja.desfase_y,
            });
        }
    }

    return {
        paperW: hoja.ancho_mm,
        paperH: hoja.alto_mm,
        columns,
        rows,
        perPage: columns * rows,
        fitColumns,
        fitRows,
        fits: columns > 0 && rows > 0,
        clamped,
        usedW:
            columns > 0 ? columns * w + (columns - 1) * hoja.separacion_x : 0,
        usedH: rows > 0 ? rows * h + (rows - 1) * hoja.separacion_y : 0,
        slots,
    };
}

/** Redondea a 0.1 mm (precisión de todo el sistema). */
export function mm(value: number): number {
    return Math.round(value * 10) / 10;
}

export function clamp(value: number, min: number, max: number): number {
    return Math.min(max, Math.max(min, value));
}

export function formatMm(value: number): string {
    return `${Number.isInteger(mm(value)) ? mm(value) : mm(value).toFixed(1)}`;
}

/**
 * Captura el puntero para seguir el arrastre fuera del elemento. Algunos
 * navegadores lanzan excepción si el puntero ya no está activo.
 */
export function capturePointer(event: PointerEvent): void {
    try {
        (event.currentTarget as Element | null)?.setPointerCapture(
            event.pointerId,
        );
    } catch {
        // Sin captura el arrastre sigue funcionando mientras el puntero esté encima.
    }
}
