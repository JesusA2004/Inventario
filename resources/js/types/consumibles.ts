export type EnumOption = { value: string; label: string; color: string };

export type ExistenciaAlmacen = {
    almacen_id: number;
    almacen: string | null;
    clave: string | null;
    cantidad: number;
    activo?: boolean;
};

export type ConsumibleResumen = {
    id: number;
    public_id: string;
    sku: string;
    nombre: string;
    categoria: string | null;
    unidad: string;
    unidad_label: string;
    marca: string | null;
    activo: boolean;
    stock_total: number;
    stock_minimo: number;
    stock_maximo: number | null;
    costo_promedio: number;
    valor_total: number;
    bajo_stock: boolean;
    company: { id: number; name: string } | null;
    existencias: ExistenciaAlmacen[];
};

export type ConsumibleDetalle = ConsumibleResumen & {
    descripcion: string | null;
    needs_label: boolean;
    created_at: string | null;
};

export type MovimientoConsumible = {
    id: number;
    tipo: EnumOption;
    signo: 1 | -1;
    cantidad: number;
    costo_unitario: number | null;
    saldo_resultante: number;
    referencia: string | null;
    motivo: string | null;
    transferencia_uuid: string | null;
    almacen: { id: number; nombre: string; clave: string } | null;
    responsable: string | null;
    department: string | null;
    user: string | null;
    created_at: string | null;
    consumible?: {
        public_id: string;
        sku: string;
        nombre: string;
        unidad_label: string;
    } | null;
};

export type AlmacenOption = {
    id: number;
    nombre: string;
    clave: string;
    company_id: number;
};

export type ConsumibleFormData = {
    company_id: number | string;
    sku: string;
    nombre: string;
    descripcion: string;
    categoria: string;
    unidad: string;
    marca: string;
    stock_minimo: number | string;
    stock_maximo: number | string;
    activo: boolean;
    needs_label: boolean;
    existencia_inicial?: number | string;
    almacen_inicial_id?: number | string;
    costo_inicial?: number | string;
};

export type ConsumibleFormOptions = {
    companies: { id: number; name: string; code: string }[];
    almacenes: AlmacenOption[];
    unidades: { value: string; label: string }[];
    categorias: string[];
};

export type TipoOperacion = 'entrada' | 'salida' | 'ajuste' | 'transferencia';
