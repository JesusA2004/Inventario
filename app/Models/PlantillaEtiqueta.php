<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Plantilla de etiqueta adhesiva: tamaño de la etiqueta, diseño (elementos
 * posicionados en mm) y configuración de la hoja en la que se imprime.
 *
 * @property int $id
 * @property string $nombre
 * @property string|null $descripcion
 * @property float $ancho_mm
 * @property float $alto_mm
 * @property float $radio_mm
 * @property array<string, mixed> $diseno
 * @property array<string, mixed> $hoja
 * @property bool $es_predeterminada
 * @property bool $activo
 * @property int|null $created_by
 * @property int|null $updated_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class PlantillaEtiqueta extends Model
{
    protected $table = 'plantillas_etiqueta';

    protected $fillable = [
        'nombre',
        'descripcion',
        'ancho_mm',
        'alto_mm',
        'radio_mm',
        'diseno',
        'hoja',
        'es_predeterminada',
        'activo',
        'created_by',
        'updated_by',
    ];

    protected $attributes = [
        'radio_mm' => 0,
        'es_predeterminada' => false,
        'activo' => true,
    ];

    protected function casts(): array
    {
        return [
            'ancho_mm' => 'float',
            'alto_mm' => 'float',
            'radio_mm' => 'float',
            'diseno' => 'array',
            'hoja' => 'array',
            'es_predeterminada' => 'boolean',
            'activo' => 'boolean',
        ];
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeActivas(Builder $query): void
    {
        $query->where('activo', true);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * @return HasMany<ImpresionEtiqueta, $this>
     */
    public function impresiones(): HasMany
    {
        return $this->hasMany(ImpresionEtiqueta::class);
    }

    /**
     * Datos que necesita el renderizador (también se guardan como snapshot
     * en la bitácora de impresiones).
     *
     * @return array{nombre: string, ancho_mm: float, alto_mm: float, radio_mm: float, diseno: array<string, mixed>, hoja: array<string, mixed>}
     */
    public function toSnapshot(): array
    {
        return [
            'nombre' => $this->nombre,
            'ancho_mm' => $this->ancho_mm,
            'alto_mm' => $this->alto_mm,
            'radio_mm' => $this->radio_mm,
            'diseno' => $this->diseno,
            'hoja' => $this->hoja,
        ];
    }
}
