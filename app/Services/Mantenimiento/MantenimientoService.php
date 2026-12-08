<?php

namespace App\Services\Mantenimiento;

use App\Enums\AssetStatus;
use App\Enums\MantenimientoEstado;
use App\Enums\MantenimientoTipo;
use App\Enums\MovementType;
use App\Models\Asset;
use App\Models\Mantenimiento;
use App\Models\User;
use App\Services\AssetMovementService;
use App\Services\Depreciacion\EstadoGarantia;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Ciclo de vida del mantenimiento: programado → en proceso → completado
 * (o cancelado). Al iniciar, el activo pasa a "En revisión" y se guarda su
 * estatus previo; al completar o cancelar se restaura, siempre que no haya
 * otro mantenimiento en proceso del mismo activo y que nadie haya cambiado
 * el estatus manualmente mientras tanto.
 */
class MantenimientoService
{
    public function __construct(private readonly AssetMovementService $movements) {}

    /**
     * @param  array<string, mixed>  $datos
     */
    public function programar(Asset $asset, array $datos, ?User $usuario = null): Mantenimiento
    {
        if (! $asset->in_inventory || $asset->status === AssetStatus::Baja) {
            throw ValidationException::withMessages(['asset_id' => 'El activo está dado de baja; no se le puede programar mantenimiento.']);
        }

        return DB::transaction(function () use ($asset, $datos, $usuario) {
            $mantenimiento = $asset->mantenimientos()->create([
                ...$datos,
                'estado' => MantenimientoEstado::Programado,
                'created_by' => $usuario?->id,
            ]);

            $this->movements->log(
                $asset,
                MovementType::Revision,
                comment: sprintf('Mantenimiento %s programado para el %s.', mb_strtolower($mantenimiento->tipo->label()), $mantenimiento->programado_para->format('d/m/Y')),
            );

            return $mantenimiento;
        });
    }

    public function iniciar(Mantenimiento $mantenimiento): Mantenimiento
    {
        return DB::transaction(function () use ($mantenimiento) {
            $mantenimiento = Mantenimiento::query()->lockForUpdate()->findOrFail($mantenimiento->id);

            if ($mantenimiento->estado !== MantenimientoEstado::Programado) {
                throw ValidationException::withMessages(['estado' => 'Solo se puede iniciar un mantenimiento programado.']);
            }

            $asset = Asset::query()->lockForUpdate()->findOrFail($mantenimiento->asset_id);
            $previo = $asset->status;

            $mantenimiento->update([
                'estado' => MantenimientoEstado::EnProceso,
                'estado_previo' => $previo,
                'iniciado_en' => now(),
            ]);

            if ($previo !== AssetStatus::EnRevision) {
                $asset->update(['status' => AssetStatus::EnRevision]);
            }

            $this->movements->log(
                $asset,
                MovementType::Revision,
                'status',
                $previo->label(),
                AssetStatus::EnRevision->label(),
                sprintf('Inicio de mantenimiento %s%s.', mb_strtolower($mantenimiento->tipo->label()), $mantenimiento->descripcion ? ': '.$mantenimiento->descripcion : ''),
            );

            return $mantenimiento;
        });
    }

    /**
     * @param  array{realizado_en?: ?string, diagnostico?: ?string, solucion?: ?string, costo?: mixed, tecnico?: ?string, proveedor_id?: ?int, siguiente_mantenimiento?: ?string}  $datos
     * @return array{mantenimiento: Mantenimiento, siguiente: ?Mantenimiento}
     */
    public function completar(Mantenimiento $mantenimiento, array $datos, ?User $usuario = null): array
    {
        return DB::transaction(function () use ($mantenimiento, $datos, $usuario) {
            $mantenimiento = Mantenimiento::query()->lockForUpdate()->findOrFail($mantenimiento->id);

            if (! $mantenimiento->estado->abierto()) {
                throw ValidationException::withMessages(['estado' => 'Este mantenimiento ya está cerrado.']);
            }

            $estabaEnProceso = $mantenimiento->estado === MantenimientoEstado::EnProceso;

            $mantenimiento->update([
                ...$datos,
                'realizado_en' => $datos['realizado_en'] ?? now()->toDateString(),
                'siguiente_mantenimiento' => $datos['siguiente_mantenimiento'] ?? null,
                'estado' => MantenimientoEstado::Completado,
                'completed_by' => $usuario?->id,
            ]);

            $asset = Asset::query()->lockForUpdate()->findOrFail($mantenimiento->asset_id);

            if ($estabaEnProceso) {
                $this->restaurarEstatus($asset, $mantenimiento, 'Mantenimiento completado.');
            } else {
                $this->movements->log($asset, MovementType::Revision, comment: sprintf('Mantenimiento %s completado.', mb_strtolower($mantenimiento->tipo->label())));
            }

            $asset->update(['last_reviewed_at' => $mantenimiento->realizado_en]);

            $siguiente = null;

            if ($mantenimiento->siguiente_mantenimiento) {
                $siguiente = $asset->mantenimientos()->create([
                    'tipo' => MantenimientoTipo::Preventivo,
                    'estado' => MantenimientoEstado::Programado,
                    'programado_para' => $mantenimiento->siguiente_mantenimiento,
                    'proveedor_id' => $mantenimiento->proveedor_id,
                    'tecnico' => $mantenimiento->tecnico,
                    'descripcion' => 'Seguimiento del mantenimiento del '.$mantenimiento->realizado_en?->format('d/m/Y').'.',
                    'created_by' => $usuario?->id,
                ]);
            }

            return ['mantenimiento' => $mantenimiento, 'siguiente' => $siguiente];
        });
    }

    public function cancelar(Mantenimiento $mantenimiento, ?string $motivo = null): Mantenimiento
    {
        return DB::transaction(function () use ($mantenimiento, $motivo) {
            $mantenimiento = Mantenimiento::query()->lockForUpdate()->findOrFail($mantenimiento->id);

            if (! $mantenimiento->estado->abierto()) {
                throw ValidationException::withMessages(['estado' => 'Este mantenimiento ya está cerrado.']);
            }

            $estabaEnProceso = $mantenimiento->estado === MantenimientoEstado::EnProceso;

            $mantenimiento->update([
                'estado' => MantenimientoEstado::Cancelado,
                'diagnostico' => $motivo ? trim(($mantenimiento->diagnostico ? $mantenimiento->diagnostico."\n" : '').'Cancelado: '.$motivo) : $mantenimiento->diagnostico,
            ]);

            $asset = Asset::query()->lockForUpdate()->findOrFail($mantenimiento->asset_id);

            if ($estabaEnProceso) {
                $this->restaurarEstatus($asset, $mantenimiento, 'Mantenimiento cancelado.'.($motivo ? ' '.$motivo : ''));
            } else {
                $this->movements->log($asset, MovementType::Revision, comment: 'Mantenimiento cancelado.'.($motivo ? ' '.$motivo : ''));
            }

            return $mantenimiento;
        });
    }

    /**
     * Mantenimientos y garantías que caen dentro del mes, para el calendario.
     *
     * @return array{
     *     mantenimientos: Collection<int, Mantenimiento>,
     *     garantias: Collection<int, Asset>
     * }
     */
    public function calendario(CarbonInterface $mes, ?int $companyId = null): array
    {
        $inicio = Carbon::parse($mes->toDateString())->startOfMonth();
        $fin = $inicio->copy()->endOfMonth();

        $mantenimientos = Mantenimiento::query()
            ->with(['asset:id,public_id,internal_code,name,company_id', 'proveedor:id,nombre'])
            ->whereBetween('programado_para', [$inicio->toDateString(), $fin->toDateString()])
            ->when($companyId, fn ($query, $id) => $query->whereHas('asset', fn ($asset) => $asset->where('company_id', $id)))
            ->orderBy('programado_para')
            ->get();

        $garantias = Asset::query()
            ->where('in_inventory', true)
            ->whereBetween('garantia_hasta', [$inicio->toDateString(), $fin->toDateString()])
            ->when($companyId, fn ($query, $id) => $query->where('company_id', $id))
            ->orderBy('garantia_hasta')
            ->get(['id', 'public_id', 'internal_code', 'name', 'garantia_hasta', 'company_id']);

        return ['mantenimientos' => $mantenimientos, 'garantias' => $garantias];
    }

    /**
     * Activos en inventario cuya garantía vence en los próximos días.
     *
     * @return Collection<int, Asset>
     */
    public function garantiasPorVencer(int $dias = EstadoGarantia::DIAS_AVISO, ?int $companyId = null): Collection
    {
        $hoy = now()->toDateString();

        return Asset::query()
            ->where('in_inventory', true)
            ->whereBetween('garantia_hasta', [$hoy, now()->addDays($dias)->toDateString()])
            ->when($companyId, fn ($query, $id) => $query->where('company_id', $id))
            ->orderBy('garantia_hasta')
            ->get(['id', 'public_id', 'internal_code', 'name', 'garantia_hasta', 'company_id']);
    }

    /**
     * Recordatorios: mantenimientos programados vencidos o próximos.
     *
     * @return array{vencidos: Collection<int, Mantenimiento>, proximos: Collection<int, Mantenimiento>}
     */
    public function recordatorios(int $dias = 7): array
    {
        $hoy = now()->toDateString();

        $base = fn () => Mantenimiento::query()
            ->with('asset:id,public_id,internal_code,name')
            ->where('estado', MantenimientoEstado::Programado->value)
            ->orderBy('programado_para');

        return [
            'vencidos' => $base()->where('programado_para', '<', $hoy)->get(),
            'proximos' => $base()->whereBetween('programado_para', [$hoy, now()->addDays($dias)->toDateString()])->get(),
        ];
    }

    private function restaurarEstatus(Asset $asset, Mantenimiento $mantenimiento, string $comentario): void
    {
        $otroEnProceso = Mantenimiento::query()
            ->where('asset_id', $asset->id)
            ->where('id', '!=', $mantenimiento->id)
            ->where('estado', MantenimientoEstado::EnProceso->value)
            ->exists();

        $previo = $mantenimiento->estado_previo;

        // Solo se restaura si el activo sigue "En revisión" por este
        // mantenimiento: si alguien lo cambió a mano (p. ej. a Dañado) o lo
        // dio de baja, se respeta esa decisión.
        if ($otroEnProceso || ! $previo || $asset->status !== AssetStatus::EnRevision) {
            $this->movements->log($asset, MovementType::Revision, comment: $comentario);

            return;
        }

        $asset->update(['status' => $previo]);

        $this->movements->log(
            $asset,
            MovementType::Revision,
            'status',
            AssetStatus::EnRevision->label(),
            $previo->label(),
            $comentario.' Se restauró el estatus previo del activo.',
        );
    }
}
