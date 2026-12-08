<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * Producto consumible controlado por cantidad (p. ej. "caja de hojas"): un
 * solo registro por SKU con existencias por almacén, a diferencia de un
 * activo, que es una unidad individual con su propio QR.
 *
 * @property-read float|string|null $stock_total
 */
class Consumible extends Model
{
    /** Unidades de medida permitidas (clave => etiqueta). */
    public const array UNIDADES = [
        'pieza' => 'Pieza',
        'caja' => 'Caja',
        'paquete' => 'Paquete',
        'resma' => 'Resma',
        'rollo' => 'Rollo',
        'juego' => 'Juego',
        'par' => 'Par',
        'litro' => 'Litro',
        'kg' => 'Kilogramo',
        'metro' => 'Metro',
    ];

    protected $fillable = [
        'company_id',
        'sku',
        'nombre',
        'descripcion',
        'categoria',
        'unidad',
        'marca',
        'stock_minimo',
        'stock_maximo',
        'activo',
        'needs_label',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'stock_minimo' => 'decimal:3',
            'stock_maximo' => 'decimal:3',
            'costo_promedio' => 'decimal:4',
            'activo' => 'boolean',
            'needs_label' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $consumible): void {
            if (! $consumible->public_id) {
                $consumible->public_id = (string) Str::ulid();
            }
        });
    }

    /**
     * @return BelongsTo<Company, $this>
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * @return HasMany<ConsumibleExistencia, $this>
     */
    public function existencias(): HasMany
    {
        return $this->hasMany(ConsumibleExistencia::class);
    }

    /**
     * @return HasMany<MovimientoConsumible, $this>
     */
    public function movimientos(): HasMany
    {
        return $this->hasMany(MovimientoConsumible::class);
    }

    /**
     * Agrega `stock_total` (suma de existencias en todos los almacenes).
     *
     * @param  Builder<Consumible>  $query
     * @return Builder<Consumible>
     */
    public function scopeWithStockTotal(Builder $query): Builder
    {
        return $query->withSum('existencias as stock_total', 'cantidad');
    }

    /**
     * Consumibles en o por debajo de su stock mínimo (solo los que tienen
     * un mínimo configurado).
     *
     * @param  Builder<Consumible>  $query
     * @return Builder<Consumible>
     */
    public function scopeBajoStock(Builder $query): Builder
    {
        return $query
            ->where('stock_minimo', '>', 0)
            ->whereRaw('(select coalesce(sum(e.cantidad), 0) from existencias_consumible e where e.consumible_id = consumibles.id) <= consumibles.stock_minimo');
    }

    public function stockTotal(): float
    {
        if ($this->stock_total !== null) {
            return (float) $this->stock_total;
        }

        return (float) $this->existencias()->sum('cantidad');
    }

    public function esBajoStock(): bool
    {
        return (float) $this->stock_minimo > 0 && $this->stockTotal() <= (float) $this->stock_minimo;
    }

    public function unidadLabel(): string
    {
        return self::UNIDADES[$this->unidad] ?? $this->unidad;
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    public static function unidadOptions(): array
    {
        return collect(self::UNIDADES)
            ->map(fn (string $label, string $value) => ['value' => $value, 'label' => $label])
            ->values()
            ->all();
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }
}
