import type { AssetFormData, AssetFormOptions } from '@/types/assets';
import type {
    GarantiaResumen,
    Mantenimiento,
    MantenimientoOptions,
    ProveedorOption,
} from '@/types/mantenimiento';

/** Campos financieros y de garantía que se agregan al formulario de activos. */
export type AssetFinancialFields = {
    valor_adquisicion: number | string;
    moneda: string;
    proveedor_id: number | string | null;
    numero_factura: string;
    garantia_hasta: string | null;
    vida_util_meses: number | string;
    valor_residual: number | string;
    metodo_depreciacion: string;
};

export type AssetFormDataWithFinancials = AssetFormData & AssetFinancialFields;

export type AssetFormOptionsWithFinancials = Omit<
    AssetFormOptions,
    'assetTypes'
> & {
    assetTypes: {
        id: number;
        name: string;
        code: string;
        vida_util_meses?: number | null;
    }[];
    proveedores: ProveedorOption[];
    monedas: string[];
};

export type Depreciacion = {
    calculable: boolean;
    motivo: string | null;
    metodo: string;
    moneda: string;
    valor_adquisicion: number | null;
    valor_residual: number;
    vida_util_meses: number | null;
    vida_util_heredada: boolean;
    fecha_inicio: string | null;
    fecha_fin: string | null;
    depreciacion_mensual: number | null;
    meses_transcurridos: number | null;
    meses_restantes: number | null;
    depreciacion_acumulada: number | null;
    valor_en_libros: number | null;
    porcentaje_depreciado: number | null;
    serie: { fecha: string; valor: number }[];
};

export type FinancieroResumen = {
    valor_adquisicion: number | null;
    valor_residual: number | null;
    moneda: string;
    numero_factura: string | null;
    vida_util_meses: number | null;
    proveedor: {
        id: number;
        nombre: string;
        rfc: string | null;
        contacto: string | null;
        telefono: string | null;
        correo: string | null;
    } | null;
    garantia: GarantiaResumen;
    depreciacion: Depreciacion;
};

export type AssetMaintenanceProps = {
    financiero: FinancieroResumen;
    mantenimientos: Mantenimiento[] | null;
    mantenimientoOptions: MantenimientoOptions | null;
};

export function financialDefaults(
    source?: Partial<Record<keyof AssetFinancialFields, unknown>>,
): AssetFinancialFields {
    const fecha = source?.garantia_hasta;

    return {
        valor_adquisicion: (source?.valor_adquisicion as string | null) ?? '',
        moneda: (source?.moneda as string | undefined) || 'MXN',
        proveedor_id: (source?.proveedor_id as number | null) ?? null,
        numero_factura: (source?.numero_factura as string | null) ?? '',
        garantia_hasta:
            typeof fecha === 'string' && fecha ? fecha.slice(0, 10) : null,
        vida_util_meses: (source?.vida_util_meses as number | null) ?? '',
        valor_residual: (source?.valor_residual as string | null) ?? '',
        metodo_depreciacion:
            (source?.metodo_depreciacion as string | undefined) ||
            'linea_recta',
    };
}
