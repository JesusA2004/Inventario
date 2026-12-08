<?php

namespace App\Models;

use App\Enums\RondaEscaneoResultado;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Bitácora inmutable de la ronda: quién leyó qué, cuándo y con qué resultado.
 *
 * @property int $id
 * @property int $ronda_id
 * @property int|null $user_id
 * @property int|null $asset_id
 * @property string|null $valor_leido
 * @property RondaEscaneoResultado $resultado
 * @property string $origen
 * @property float|null $lat
 * @property float|null $lng
 * @property float|null $precision_m
 * @property string|null $user_agent
 * @property string|null $ip
 * @property CarbonImmutable|null $created_at
 */
class RondaEscaneo extends Model
{
    public const UPDATED_AT = null;

    public const ORIGEN_CAMARA = 'camara';

    public const ORIGEN_MANUAL = 'manual';

    protected $table = 'ronda_escaneos';

    protected $fillable = [
        'ronda_id',
        'user_id',
        'asset_id',
        'valor_leido',
        'resultado',
        'origen',
        'lat',
        'lng',
        'precision_m',
        'user_agent',
        'ip',
    ];

    protected function casts(): array
    {
        return [
            'resultado' => RondaEscaneoResultado::class,
            'lat' => 'float',
            'lng' => 'float',
            'precision_m' => 'float',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new LogicException('La bitácora de escaneos de una ronda no se puede modificar.');
        });
    }

    /**
     * @return BelongsTo<Ronda, $this>
     */
    public function ronda(): BelongsTo
    {
        return $this->belongsTo(Ronda::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Asset, $this>
     */
    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }
}
