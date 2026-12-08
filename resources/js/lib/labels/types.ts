/**
 * Contrato JSON de las plantillas de etiqueta. Debe coincidir con
 * App\Services\Labels\LabelTemplateService::normalizeDiseno()/normalizeHoja().
 * Todas las medidas están en milímetros.
 */

export type ElementType = 'qr' | 'texto' | 'logo' | 'linea' | 'rect';
export type Rotation = 0 | 90 | 180 | 270;

type BaseElement = {
    id: string;
    tipo: ElementType;
    nombre?: string | null;
    x: number;
    y: number;
    w: number;
    h: number;
    rotacion: Rotation;
    visible: boolean;
    bloqueado: boolean;
};

export type TextElement = BaseElement & {
    tipo: 'texto';
    contenido: string;
    tamano_pt: number;
    peso: 400 | 500 | 600 | 700 | 800;
    alineacion: 'left' | 'center' | 'right';
    alineacion_v: 'top' | 'middle' | 'bottom';
    color: string;
    fondo: string | null;
    mayusculas: boolean;
    interlineado: number;
    espaciado: number;
    familia: string;
    max_lineas: number;
    ajustar: boolean;
};

export type QrElement = BaseElement & { tipo: 'qr' };

export type LogoElement = BaseElement & {
    tipo: 'logo';
    fuente: 'empresa' | 'sistema' | 'personalizado';
    src: string | null;
};

export type RectElement = BaseElement & {
    tipo: 'rect';
    color: string;
    grosor_mm: number;
    relleno: string | null;
    radio_mm: number;
};

export type LineElement = BaseElement & {
    tipo: 'linea';
    color: string;
    grosor_mm: number;
};

export type LabelElement =
    TextElement | QrElement | LogoElement | RectElement | LineElement;

export type QrStyle = {
    module: string;
    eye_frame: string;
    eye_ball: string;
    foreground: string;
    background: string;
    eye_color: string | null;
    eye_ball_color: string | null;
    quiet_zone: number;
    logo_fuente: 'ninguno' | 'empresa' | 'sistema';
    logo_size: number;
};

export type Diseno = {
    fondo: string;
    borde: { visible: boolean; color: string; grosor_mm: number };
    qr: QrStyle;
    elements: LabelElement[];
};

export type PaperKey = 'letter' | 'a4' | 'oficio' | 'custom';

export type Hoja = {
    papel: PaperKey;
    ancho_mm: number;
    alto_mm: number;
    margen_superior: number;
    margen_derecho: number;
    margen_inferior: number;
    margen_izquierdo: number;
    separacion_x: number;
    separacion_y: number;
    columnas: number | null;
    filas: number | null;
    mostrar_guias: boolean;
    desfase_x: number;
    desfase_y: number;
};

export type Plantilla = {
    id: number | null;
    nombre: string;
    descripcion: string | null;
    ancho_mm: number;
    alto_mm: number;
    radio_mm: number;
    diseno: Diseno;
    hoja: Hoja;
    es_predeterminada: boolean;
    activo: boolean;
    updated_at?: string | null;
    editado_por?: string | null;
    layout?: { columns: number; rows: number; per_page: number };
};

export type LabelData = Record<string, string>;

export type FontOption = { value: string; label: string; stack: string };
export type PaperOption = {
    value: PaperKey;
    label: string;
    ancho_mm: number;
    alto_mm: number;
};

export type EditorConfig = {
    fonts: FontOption[];
    papers: PaperOption[];
    placeholders: { key: string; label: string }[];
    sample: LabelData;
    limits: {
        min_label_mm: number;
        max_label_mm: number;
        max_elements: number;
    };
    qr: { modules: string[]; eye_frames: string[]; eye_balls: string[] };
};
