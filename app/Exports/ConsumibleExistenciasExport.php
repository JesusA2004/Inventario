<?php

namespace App\Exports;

use App\Models\Consumible;
use App\Models\ConsumibleExistencia;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

/**
 * Existencias de consumibles: un renglón por consumible y almacén con
 * existencia, más el total y el valor a costo promedio.
 */
class ConsumibleExistenciasExport implements Export, FromArray, WithHeadings, WithTitle
{
    /**
     * @param  Collection<int, Consumible>  $consumibles
     */
    public function __construct(private readonly Collection $consumibles) {}

    /**
     * @return array<int, array<int, mixed>>
     */
    public function array(): array
    {
        $renglones = [];

        foreach ($this->consumibles as $consumible) {
            foreach ($this->renglones($consumible) as $renglon) {
                $renglones[] = $renglon;
            }
        }

        return $renglones;
    }

    /**
     * @return array<int, array<int, mixed>>
     */
    private function renglones(Consumible $consumible): array
    {
        $existencias = $consumible->existencias->filter(fn (ConsumibleExistencia $e) => (float) $e->cantidad !== 0.0);
        $total = $consumible->stockTotal();
        $costo = (float) $consumible->costo_promedio;

        $base = fn (string $almacen, float $cantidad) => [
            $consumible->company?->name,
            $consumible->sku,
            $consumible->nombre,
            $consumible->categoria,
            $consumible->unidadLabel(),
            $almacen,
            $cantidad,
            $total,
            (float) $consumible->stock_minimo,
            $consumible->esBajoStock() ? 'Sí' : 'No',
            $costo,
            round($cantidad * $costo, 2),
        ];

        if ($existencias->isEmpty()) {
            return [$base('Sin existencia', 0.0)];
        }

        return $existencias->map(fn (ConsumibleExistencia $e) => $base(
            trim(($e->almacen?->clave ? $e->almacen->clave.' · ' : '').($e->almacen->nombre ?? '')),
            (float) $e->cantidad,
        ))->values()->all();
    }

    public function headings(): array
    {
        return ['Empresa', 'SKU', 'Consumible', 'Categoría', 'Unidad', 'Almacén', 'Existencia en almacén', 'Existencia total', 'Stock mínimo', 'Bajo stock', 'Costo promedio', 'Valor en almacén'];
    }

    public function title(): string
    {
        return 'Existencias';
    }
}
