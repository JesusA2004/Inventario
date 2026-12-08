<?php

namespace App\Exports;

use App\Models\Consumible;
use App\Models\MovimientoConsumible;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithTitle;

/**
 * Kárdex de un consumible en orden cronológico.
 *
 * @implements FromCollection<int, MovimientoConsumible>
 * @implements WithMapping<MovimientoConsumible>
 */
class ConsumibleKardexExport implements Export, FromCollection, WithHeadings, WithMapping, WithTitle
{
    /**
     * @param  Collection<int, MovimientoConsumible>  $movimientos
     */
    public function __construct(
        private readonly Consumible $consumible,
        private readonly Collection $movimientos,
    ) {}

    /**
     * @return Collection<int, MovimientoConsumible>
     */
    public function collection(): Collection
    {
        return $this->movimientos;
    }

    public function headings(): array
    {
        return ['Fecha', 'Almacén', 'Tipo', 'Entrada', 'Salida', 'Saldo en almacén', 'Costo unitario', 'Referencia', 'Entregado a', 'Área', 'Motivo', 'Registró'];
    }

    public function title(): string
    {
        return mb_substr('Kárdex '.$this->consumible->sku, 0, 31);
    }

    /**
     * @param  MovimientoConsumible  $movimiento
     */
    public function map(mixed $movimiento): array
    {
        $cantidad = (float) $movimiento->cantidad;
        $entra = $movimiento->tipo->signo() > 0;

        return [
            $movimiento->created_at?->format('Y-m-d H:i'),
            $movimiento->almacen?->nombre,
            $movimiento->tipo->label(),
            $entra ? $cantidad : null,
            $entra ? null : $cantidad,
            (float) $movimiento->saldo_resultante,
            $movimiento->costo_unitario !== null ? (float) $movimiento->costo_unitario : null,
            $movimiento->referencia,
            $movimiento->responsable?->full_name,
            $movimiento->department?->name,
            $movimiento->motivo,
            $movimiento->user?->name,
        ];
    }
}
