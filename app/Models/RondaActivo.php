<?php

namespace App\Models;

use App\Enums\RondaActivoEstado;
use App\Enums\RondaCondicion;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $ronda_id
 * @property int $asset_id
 * @property bool $esperado
 * @property RondaActivoEstado $estado
 * @property RondaCondicion|null $condicion
 * @property string|null $comentario
 * @property CarbonImmutable|null $escaneado_en
 * @property int|null $escaneado_por
 * @property float|null $lat
 * @property float|null $lng
 * @property float|null $precision_m
 */
class RondaActivo extends Model
{
    protected $table = 'ronda_activos';

    protected $fillable = [
        'ronda_id',
        'asset_id',
        'esperado',
        'estado',
        'condicion',
        'comentario',
        'escaneado_en',
        'escaneado_por',
        'lat',
        'lng',
        'precision_m',
    ];

    protected $attributes = [
        'esperado' => true,
        'estado' => 'pendiente',
    ];

    protected function casts(): array
    {
        return [
            'esperado' => 'boolean',
            'estado' => RondaActivoEstado::class,
            'condicion' => RondaCondicion::class,
            'escaneado_en' => 'datetime',
            'lat' => 'float',
            'lng' => 'float',
            'precision_m' => 'float',
        ];
    }

    /**
     * @return BelongsTo<Ronda, $this>
     */
    public function ronda(): BelongsTo
    {
        return $this->belongsTo(Ronda::class);
    }

    /**
     * @return BelongsTo<Asset, $this>
     */
    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function escaneadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'escaneado_por');
    }
}
