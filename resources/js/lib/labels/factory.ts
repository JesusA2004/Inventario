import type { ElementType, LabelElement, Plantilla } from './types';

export function uid(prefix: string): string {
    return `${prefix}-${Math.random().toString(36).slice(2, 8)}`;
}

export const ELEMENT_LABELS: Record<ElementType, string> = {
    qr: 'Código QR',
    texto: 'Texto',
    logo: 'Logotipo',
    linea: 'Línea',
    rect: 'Rectángulo',
};

/** Elemento nuevo centrado en la etiqueta, con tamaños razonables. */
export function createElement(
    tipo: ElementType,
    labelW: number,
    labelH: number,
): LabelElement {
    const base = {
        id: uid(tipo),
        nombre: null,
        rotacion: 0 as const,
        visible: true,
        bloqueado: false,
    };

    const center = (w: number, h: number) => ({
        x: Math.round(((labelW - w) / 2) * 10) / 10,
        y: Math.round(((labelH - h) / 2) * 10) / 10,
        w,
        h,
    });

    switch (tipo) {
        case 'qr': {
            const size = Math.round(Math.min(labelW, labelH) * 0.6 * 10) / 10;

            return { ...base, tipo, ...center(size, size) };
        }

        case 'texto':
            return {
                ...base,
                tipo,
                ...center(Math.min(30, labelW - 4), 5),
                contenido: '{codigo}',
                tamano_pt: 9,
                peso: 600,
                alineacion: 'left',
                alineacion_v: 'middle',
                color: '#0f172a',
                fondo: null,
                mayusculas: false,
                interlineado: 1.1,
                espaciado: 0,
                familia: 'sans',
                max_lineas: 1,
                ajustar: true,
            };

        case 'logo':
            return {
                ...base,
                tipo,
                ...center(12, 8),
                fuente: 'empresa',
                src: null,
            };

        case 'linea':
            return {
                ...base,
                tipo,
                ...center(Math.min(30, labelW - 4), 0.6),
                color: '#cbd5e1',
                grosor_mm: 0.25,
            };

        case 'rect':
            return {
                ...base,
                tipo,
                ...center(20, 10),
                color: '#0f172a',
                grosor_mm: 0.3,
                relleno: null,
                radio_mm: 1,
            };
    }
}

export function clonePlantilla(p: Plantilla): Plantilla {
    return JSON.parse(JSON.stringify(p)) as Plantilla;
}
