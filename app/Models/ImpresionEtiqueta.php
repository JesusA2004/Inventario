<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Registro (bitácora) de cada impresión o exportación de etiquetas.
 *
 * @property int $id
 * @property int|null $user_id
 * @property int|null $plantilla_etiqueta_id
 * @property array{nombre: string, ancho_mm: float, alto_mm: float, radio_mm: float, diseno: array<string, mixed>, hoja: array<string, mixed>} $plantilla_snapshot
 * @property string $formato
 * @property string $modo
 * @property int $cantidad
 * @property int $copias
 * @property list<string> $activos
 * @property int $posicion_inicial
 * @property string|null $motivo
 * @property int|null $reimpresion_de_id
 * @property Carbon|null $created_at
 */
class ImpresionEtiqueta extends Model
{
    public const UPDATED_AT = null;

    public const FORMATOS = ['pdf', 'html', 'svg', 'zpl'];

    protected $table = 'impresiones_etiqueta';

    protected $fillable = [
        'user_id',
        'plantilla_etiqueta_id',
        'plantilla_snapshot',
        'formato',
        'modo',
        'cantidad',
        'copias',
        'activos',
        'posicion_inicial',
        'motivo',
        'reimpresion_de_id',
    ];

    protected function casts(): array
    {
        return [
            'plantilla_snapshot' => 'array',
            'activos' => 'array',
            'cantidad' => 'integer',
            'copias' => 'integer',
            'posicion_inicial' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<PlantillaEtiqueta, $this>
     */
    public function plantilla(): BelongsTo
    {
        return $this->belongsTo(PlantillaEtiqueta::class, 'plantilla_etiqueta_id');
    }

    /**
     * @return BelongsTo<self, $this>
     */
    public function reimpresionDe(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reimpresion_de_id');
    }
}
