export type EnumValue = { value: string; label: string; color: string };

export type RondaTotales = {
    esperados: number;
    escaneados: number;
    no_localizados: number;
    fuera_de_ruta: number;
    pendientes: number;
    porcentaje: number;
};

export type RondaResumen = {
    id: number;
    folio: string;
    nombre: string;
    estado: EnumValue;
    company: string | null;
    branch: string | null;
    department: string | null;
    responsable: { id: number; name: string } | null;
    programada_para: string;
    hora_inicio_programada: string | null;
    fecha_limite: string | null;
    iniciada_en: string | null;
    completada_en: string | null;
    cancelada_en: string | null;
    motivo_cancelacion: string | null;
    recurrencia: { value: string; label: string };
    fuera_de_plazo: boolean;
    totales: RondaTotales;
};

export type RondaDetalle = RondaResumen & {
    notas: string | null;
    creador: string | null;
    creada_en: string | null;
    duracion_min: number | null;
    alcance_tipos: string[];
};

export type RondaActivoAsset = {
    public_id: string;
    internal_code: string;
    name: string;
    tipo: string | null;
    area: string | null;
    sucursal: string | null;
    responsable: string | null;
};

export type RondaActivo = {
    id: number;
    esperado: boolean;
    estado: EnumValue;
    condicion: EnumValue | null;
    comentario: string | null;
    escaneado_en: string | null;
    escaneado_por: string | null;
    lat: number | null;
    lng: number | null;
    precision_m: number | null;
    maps_url: string | null;
    asset: RondaActivoAsset | null;
};

export type RondaEscaneo = {
    id: number;
    created_at: string | null;
    usuario: string | null;
    resultado: EnumValue;
    origen: 'camara' | 'manual' | string;
    valor_leido: string | null;
    asset: { public_id: string; internal_code: string; name: string } | null;
    maps_url: string | null;
    precision_m: number | null;
};

export type ResultadoEscaneoValor =
    | 'verificado'
    | 'duplicado'
    | 'fuera_de_ruta'
    | 'no_reconocido'
    | 'ronda_cerrada';

export type ResultadoEscaneo = {
    resultado: ResultadoEscaneoValor;
    etiqueta: string;
    mensaje: string;
    activo: RondaActivo | null;
    escaneo: RondaEscaneo;
    ronda: { estado: EnumValue; totales: RondaTotales };
};

export type RespuestaActivo = {
    activo: RondaActivo;
    totales: RondaTotales;
};

export type Opcion = { id: number; name: string; company_id?: number | null };
