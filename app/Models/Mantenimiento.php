<?php

namespace App\Models;

use App\Enums\AssetStatus;
use App\Enums\MantenimientoEstado;
use App\Enums\MantenimientoTipo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Mantenimiento extends Model
{
    protected $table = 'mantenimientos';

    protected $fillable = [
        'asset_id',
        'tipo',
        'estado',
        'programado_para',
        'realizado_en',
        'proveedor_id',
        'tecnico',
        'costo',
        'descripcion',
        'diagnostico',
        'solucion',
        'siguiente_mantenimiento',
        'estado_previo',
        'iniciado_en',
        'created_by',
        'completed_by',
    ];

    protected function casts(): array
    {
        return [
            'tipo' => MantenimientoTipo::class,
            'estado' => MantenimientoEstado::class,
            'estado_previo' => AssetStatus::class,
            'programado_para' => 'date',
            'realizado_en' => 'date',
            'siguiente_mantenimiento' => 'date',
            'iniciado_en' => 'datetime',
            'costo' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<Asset, $this>
     */
    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }

    /**
     * @return BelongsTo<Proveedor, $this>
     */
    public function proveedor(): BelongsTo
    {
        return $this->belongsTo(Proveedor::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function completer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'completed_by');
    }

    /**
     * @param  Builder<Mantenimiento>  $query
     * @return Builder<Mantenimiento>
     */
    public function scopeAbiertos(Builder $query): Builder
    {
        return $query->whereIn('estado', [MantenimientoEstado::Programado->value, MantenimientoEstado::EnProceso->value]);
    }
}
