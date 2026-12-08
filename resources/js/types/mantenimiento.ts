export type EnumOption = { value: string; label: string; color: string };

export type ProveedorOption = {
    id: number;
    nombre: string;
    rfc: string | null;
};

export type Mantenimiento = {
    id: number;
    tipo: EnumOption;
    estado: EnumOption;
    vencido: boolean;
    programado_para: string;
    realizado_en: string | null;
    siguiente_mantenimiento: string | null;
    proveedor_id: number | null;
    proveedor: string | null;
    tecnico: string | null;
    costo: number | null;
    descripcion: string | null;
    diagnostico: string | null;
    solucion: string | null;
    creator: string | null;
    completer: string | null;
    asset: {
        id: number;
        public_id: string;
        internal_code: string;
        name: string;
        company: string | null;
    } | null;
};

export type MantenimientoOptions = {
    tipos: EnumOption[];
    estados: EnumOption[];
    proveedores: ProveedorOption[];
};

export type CalendarioEvento = {
    id: string;
    mantenimiento_id: number | null;
    fecha: string;
    clase: 'mantenimiento' | 'garantia';
    titulo: string;
    detalle: string | null;
    color: string;
    estado: string | null;
    asset_public_id: string | null;
};

export type GarantiaResumen = {
    value: 'vigente' | 'por_vencer' | 'vencida' | 'sin_garantia';
    label: string;
    color: string;
    hasta: string | null;
    dias_restantes: number | null;
};
