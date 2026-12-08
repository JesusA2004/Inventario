<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Existencia (saldo) de un consumible en un almacén. Solo la modifica
 * InventarioConsumiblesService dentro de una transacción con bloqueo.
 */
class ConsumibleExistencia extends Model
{
    protected $table = 'existencias_consumible';

    protected $fillable = [
        'consumible_id',
        'almacen_id',
        'cantidad',
    ];

    protected function casts(): array
    {
        return [
            'cantidad' => 'decimal:3',
        ];
    }

    /**
     * @return BelongsTo<Consumible, $this>
     */
    public function consumible(): BelongsTo
    {
        return $this->belongsTo(Consumible::class);
    }

    /**
     * @return BelongsTo<Almacen, $this>
     */
    public function almacen(): BelongsTo
    {
        return $this->belongsTo(Almacen::class);
    }
}
