<?php

namespace App\Models\Integracion;

use App\Models\Asset;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Evento pendiente de enviar a otro sistema (patrón outbox): se escribe en
 * la misma transacción que el cambio del activo y un job lo envía con
 * reintentos. Así un fallo de red nunca pierde ni duplica una asignación.
 */
class EventoSalida extends Model
{
    public const PENDIENTE = 'pendiente';

    public const ENVIADO = 'enviado';

    public const ERROR = 'error';

    public const DESCARTADO = 'descartado';

    protected $table = 'integracion_eventos_salida';

    protected $fillable = [
        'id_evento', 'destino', 'tipo', 'asset_id', 'colaborador_id', 'payload', 'estado',
        'resultado', 'intentos', 'proximo_intento_en', 'ultimo_error', 'ocurrido_en', 'enviado_en',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'intentos' => 'integer',
            'proximo_intento_en' => 'datetime',
            'ocurrido_en' => 'datetime',
            'enviado_en' => 'datetime',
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
     * @param  Builder<EventoSalida>  $query
     * @return Builder<EventoSalida>
     */
    public function scopeListosParaEnviar(Builder $query): Builder
    {
        return $query->where('estado', self::PENDIENTE)
            ->where(fn (Builder $q) => $q->whereNull('proximo_intento_en')->orWhere('proximo_intento_en', '<=', now()));
    }
}
