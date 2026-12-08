<?php

namespace App\Services\People;

use App\Enums\AssetStatus;
use App\Enums\LoanStatus;
use App\Enums\MovementType;
use App\Models\Asset;
use App\Models\DevolucionPorBaja;
use App\Models\Loan;
use App\Models\ResponsiblePerson;
use App\Models\User;
use App\Services\AssetMovementService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Baja de un colaborador en People → sus activos regresan al stock de la
 * empresa (sin responsable) y se abre una devolución pendiente de recepción
 * física. No se borra ninguna asignación ni movimiento: el historial queda
 * completo en asset_movements y en la devolución.
 *
 * Cada cambio de responsable dispara (vía AssetPeopleObserver) el evento
 * «devolucion» hacia People, así ambos sistemas reflejan el movimiento.
 */
class BajaColaboradorService
{
    public function __construct(private readonly AssetMovementService $movements) {}

    public function procesar(ResponsiblePerson $persona, string $origen = 'sincronizacion'): ?DevolucionPorBaja
    {
        return DB::transaction(function () use ($persona, $origen): ?DevolucionPorBaja {
            $persona->forceFill(['active' => false])->save();

            /** @var Collection<int, Asset> $activos */
            $activos = Asset::query()
                ->where('current_responsible_id', $persona->id)
                ->lockForUpdate()
                ->get();

            $prestamos = Loan::query()
                ->where('assigned_to_responsible_id', $persona->id)
                ->whereIn('status', [LoanStatus::Prestado->value, LoanStatus::Vencido->value])
                ->with('asset:id,internal_code,name')
                ->get();

            if ($activos->isEmpty() && $prestamos->isEmpty()) {
                return null;
            }

            // Una baja ya registrada y aún pendiente se reutiliza (idempotente
            // ante sincronizaciones o webhooks repetidos).
            $devolucion = DevolucionPorBaja::query()
                ->where('responsible_person_id', $persona->id)
                ->where('estado', DevolucionPorBaja::PENDIENTE)
                ->lockForUpdate()
                ->first();

            $estatus = AssetStatus::tryFrom((string) config('people.estatus_al_devolver')) ?? AssetStatus::Almacenado;
            $fecha = $persona->fecha_baja?->format('d/m/Y') ?? now()->format('d/m/Y');
            $snapshot = [];

            foreach ($activos as $asset) {
                $snapshot[] = [
                    'asset_id' => $asset->id,
                    'public_id' => $asset->public_id,
                    'codigo' => $asset->internal_code,
                    'nombre' => $asset->name,
                    'serie' => $asset->serial_number,
                    'estatus_previo' => $asset->status->value,
                ];

                $asset->forceFill([
                    'current_responsible_id' => null,
                    'status' => $asset->status === AssetStatus::Activo ? $estatus : $asset->status,
                ])->save();

                $this->movements->log(
                    $asset,
                    MovementType::Devolucion,
                    field: 'current_responsible_id',
                    oldValue: $persona->full_name,
                    newValue: 'Stock de la empresa',
                    comment: "Devuelto al stock de la empresa por baja en People ({$fecha}). Pendiente de recepción física.",
                );
            }

            $datos = [
                'people_colaborador_id' => $persona->people_colaborador_id,
                'fecha_baja' => $persona->fecha_baja,
                'prestamos' => $prestamos->map(fn (Loan $l) => [
                    'loan_id' => $l->id,
                    'codigo' => $l->asset?->internal_code,
                    'nombre' => $l->asset?->name,
                    'fecha_prestamo' => $l->loan_date->toDateString(),
                ])->values()->all(),
            ];

            if ($devolucion !== null) {
                $devolucion->update($datos + ['activos' => array_values(array_merge($devolucion->activos, $snapshot))]);

                return $devolucion;
            }

            $devolucion = DevolucionPorBaja::query()->create($datos + [
                'responsible_person_id' => $persona->id,
                'origen' => $origen,
                'activos' => $snapshot,
                'estado' => DevolucionPorBaja::PENDIENTE,
                'detectada_en' => now(),
            ]);
            $devolucion->update(['folio' => sprintf('DVB-%06d', $devolucion->id)]);

            return $devolucion;
        });
    }

    /**
     * Confirma qué equipos se recibieron físicamente. Los no recibidos quedan
     * marcados como «con faltantes» para seguimiento (no se dan de baja solos).
     *
     * @param  array<int, array{recibido: bool, condicion?: ?string, nota?: ?string}>  $recepcion  asset_id → datos
     */
    public function confirmarRecepcion(DevolucionPorBaja $devolucion, array $recepcion, User $usuario, ?string $notas = null): DevolucionPorBaja
    {
        return DB::transaction(function () use ($devolucion, $recepcion, $usuario, $notas) {
            $devolucion = DevolucionPorBaja::query()->lockForUpdate()->findOrFail($devolucion->id);
            $faltantes = false;
            $registro = [];

            foreach ($devolucion->activos as $item) {
                $id = (int) $item['asset_id'];
                $dato = $recepcion[$id] ?? ['recibido' => false];
                $recibido = (bool) $dato['recibido'];
                $faltantes = $faltantes || ! $recibido;
                $registro[$id] = [
                    'recibido' => $recibido,
                    'condicion' => $dato['condicion'] ?? null,
                    'nota' => $dato['nota'] ?? null,
                ];

                $asset = Asset::query()->find($id);
                if ($asset !== null) {
                    $this->movements->log(
                        $asset,
                        MovementType::Revision,
                        comment: $recibido
                            ? "Recepción física confirmada ({$devolucion->folio}) por {$usuario->name}.".(($dato['nota'] ?? null) ? " {$dato['nota']}" : '')
                            : "No se recibió físicamente en la devolución {$devolucion->folio}. ".($dato['nota'] ?? ''),
                    );
                    if ($recibido && ($dato['condicion'] ?? null) === 'danado') {
                        $asset->forceFill(['status' => AssetStatus::Danado])->save();
                    }
                }
            }

            $devolucion->update([
                'estado' => $faltantes ? DevolucionPorBaja::CON_FALTANTES : DevolucionPorBaja::RECIBIDA,
                'recepcion' => $registro,
                'notas' => $notas,
                'recibida_en' => now(),
                'recibida_por' => $usuario->id,
            ]);

            return $devolucion;
        });
    }
}
