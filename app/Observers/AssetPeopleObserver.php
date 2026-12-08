<?php

namespace App\Observers;

use App\Enums\AssetStatus;
use App\Models\Asset;
use App\Services\People\PeopleEventPublisher;

/**
 * Publica hacia People cualquier cambio de responsable o de datos de un
 * activo, sin importar la pantalla o proceso que lo origine (asignación,
 * préstamo, baja de colaborador, edición, importación…).
 */
class AssetPeopleObserver
{
    /** Campos que People muestra en el expediente y en la responsiva. */
    private const CAMPOS_RELEVANTES = [
        'name', 'model', 'serial_number', 'brand_id', 'asset_type_id', 'branch_id',
        'company_id', 'internal_code', 'specifications', 'components', 'status',
    ];

    public function __construct(private readonly PeopleEventPublisher $publisher) {}

    public function created(Asset $asset): void
    {
        if ($asset->current_responsible_id !== null) {
            $this->publisher->alCambiarResponsable($asset, null, $asset->current_responsible_id, 'Alta de activo con responsable');
        }
    }

    public function updated(Asset $asset): void
    {
        if (! $this->publisher->habilitado()) {
            return;
        }

        if ($asset->wasChanged('status') && $asset->status === AssetStatus::Baja) {
            $this->publisher->alDarDeBaja($asset, $asset->getOriginal('current_responsible_id') ?? $asset->current_responsible_id);

            return;
        }

        if ($asset->wasChanged('current_responsible_id')) {
            $anterior = $asset->getOriginal('current_responsible_id');
            $this->publisher->alCambiarResponsable($asset, is_numeric($anterior) ? (int) $anterior : null, $asset->current_responsible_id);

            return;
        }

        if ($asset->wasChanged(self::CAMPOS_RELEVANTES)) {
            $this->publisher->alActualizar($asset);
        }
    }
}
