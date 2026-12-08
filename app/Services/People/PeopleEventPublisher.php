<?php

namespace App\Services\People;

use App\Jobs\EnviarEventosPeopleJob;
use App\Models\Asset;
use App\Models\Integracion\EventoSalida;
use App\Models\ResponsiblePerson;
use App\Services\QrCodeService;
use Illuminate\Support\Str;

/**
 * Traduce los cambios de un activo a eventos del contrato `people-activos/1`
 * (docs/CONTRATO_PEOPLE_ACTIVOS.md) y los deja en la bandeja de salida.
 *
 * Sólo se publican activos ligados a colaboradores de People: un responsable
 * capturado a mano en Inventario no existe en People.
 */
class PeopleEventPublisher
{
    public function __construct(private readonly QrCodeService $qr) {}

    public function habilitado(): bool
    {
        return (bool) config('people.activa');
    }

    /**
     * Decide el tipo de evento a partir del responsable anterior y el nuevo.
     */
    public function alCambiarResponsable(Asset $asset, ?int $anteriorId, ?int $nuevoId, ?string $observaciones = null): void
    {
        $anterior = $anteriorId ? ResponsiblePerson::query()->find($anteriorId) : null;
        $nuevo = $nuevoId ? ResponsiblePerson::query()->find($nuevoId) : null;
        $pAnterior = $anterior?->people_colaborador_id;
        $pNuevo = $nuevo?->people_colaborador_id;

        if ($pNuevo !== null && $pAnterior !== null) {
            $this->registrar('transferencia', $asset, $pNuevo, $pAnterior, $observaciones);
        } elseif ($pNuevo !== null) {
            $this->registrar('asignacion', $asset, $pNuevo, null, $observaciones);
        } elseif ($pAnterior !== null) {
            $this->registrar('devolucion', $asset, $pAnterior, null, $observaciones);
        }
    }

    public function alActualizar(Asset $asset): void
    {
        $persona = $asset->current_responsible_id ? ResponsiblePerson::query()->find($asset->current_responsible_id) : null;

        if ($persona?->people_colaborador_id !== null) {
            $this->registrar('actualizacion', $asset, $persona->people_colaborador_id);
        }
    }

    public function alDarDeBaja(Asset $asset, ?int $responsableId): void
    {
        $persona = $responsableId ? ResponsiblePerson::query()->find($responsableId) : null;

        if ($persona?->people_colaborador_id !== null) {
            $this->registrar('baja', $asset, $persona->people_colaborador_id);
        }
    }

    public function registrar(string $tipo, Asset $asset, ?int $colaboradorId, ?int $anteriorId = null, ?string $observaciones = null): ?EventoSalida
    {
        if (! $this->habilitado()) {
            return null;
        }

        $idEvento = (string) Str::ulid();
        $ocurrido = now();

        $evento = EventoSalida::query()->create([
            'id_evento' => $idEvento,
            'destino' => 'people',
            'tipo' => $tipo,
            'asset_id' => $asset->id,
            'colaborador_id' => $colaboradorId,
            'ocurrido_en' => $ocurrido,
            'estado' => EventoSalida::PENDIENTE,
            'payload' => [
                'id_evento' => $idEvento,
                'tipo' => $tipo,
                'ocurrido_en' => $ocurrido->toIso8601String(),
                'colaborador_id' => $colaboradorId,
                'colaborador_anterior_id' => $anteriorId,
                'activo' => $this->activo($asset),
                'observaciones' => $observaciones !== null ? Str::limit($observaciones, 500, '') : null,
            ],
        ]);

        // Se envía después del commit; si la red falla, el job reintenta.
        EnviarEventosPeopleJob::dispatch()->afterCommit();

        return $evento;
    }

    /**
     * @return array<string, mixed>
     */
    public function activo(Asset $asset): array
    {
        $asset->loadMissing(['assetType', 'brand', 'company', 'branch']);
        $valor = $asset->getAttribute('valor_adquisicion');

        return [
            'id' => $asset->public_id,
            'codigo' => $asset->internal_code,
            'nombre' => $asset->name,
            'tipo' => $asset->assetType?->name,
            'perfil' => $asset->assetType?->responsibility_profile->value ?? 'general',
            'marca' => $asset->brand?->name,
            'modelo' => $asset->model,
            'numero_serie' => $asset->serial_number,
            'estado_fisico' => $asset->status->value,
            'caracteristicas' => $asset->specifications !== null ? Str::limit($asset->specifications, 1990, '…') : null,
            'accesorios' => $asset->components !== null ? Str::limit($asset->components, 490, '…') : null,
            'valor_adquisicion' => is_numeric($valor) ? (float) $valor : null,
            'empresa' => $asset->company ? ['people_id' => $asset->company->people_empresa_id, 'nombre' => $asset->company->name] : null,
            'sucursal' => $asset->branch ? ['people_id' => $asset->branch->people_sucursal_id, 'clave' => $asset->branch->code, 'nombre' => $asset->branch->name] : null,
            'url' => $this->qr->publicUrl($asset),
        ];
    }
}
