<?php

namespace App\Models;

use App\Enums\MovimientoConsumibleTipo;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Renglón del kárdex. Inmutable: una vez registrado no se edita ni se
 * elimina; los errores se corrigen con un ajuste que explique el motivo.
 */
class MovimientoConsumible extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'movimientos_consumible';

    protected $fillable = [
        'consumible_id',
        'almacen_id',
        'tipo',
        'cantidad',
        'costo_unitario',
        'saldo_resultante',
        'referencia',
        'responsable_id',
        'department_id',
        'motivo',
        'transferencia_uuid',
        'clave_idempotencia',
        'user_id',
    ];

    protected function casts(): array
    {
        return [
            'tipo' => MovimientoConsumibleTipo::class,
            'cantidad' => 'decimal:3',
            'costo_unitario' => 'decimal:4',
            'saldo_resultante' => 'decimal:3',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new LogicException('Los movimientos de consumibles son inmutables; registra un ajuste.');
        });

        static::deleting(function (): void {
            throw new LogicException('Los movimientos de consumibles no se pueden eliminar; registra un ajuste.');
        });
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

    /**
     * @return BelongsTo<ResponsiblePerson, $this>
     */
    public function responsable(): BelongsTo
    {
        return $this->belongsTo(ResponsiblePerson::class, 'responsable_id');
    }

    /**
     * @return BelongsTo<Department, $this>
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
