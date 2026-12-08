<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Activos que regresaron al stock de la empresa porque su responsable causó
 * baja en People. Queda pendiente hasta que alguien confirma la recepción
 * física de cada equipo; el historial nunca se borra.
 */
class DevolucionPorBaja extends Model
{
    public const PENDIENTE = 'pendiente';

    public const RECIBIDA = 'recibida';

    public const CON_FALTANTES = 'con_faltantes';

    protected $table = 'devoluciones_por_baja';

    protected $fillable = [
        'folio', 'responsible_person_id', 'people_colaborador_id', 'fecha_baja', 'origen', 'activos',
        'prestamos', 'estado', 'recepcion', 'notas', 'detectada_en', 'recibida_en', 'recibida_por',
    ];

    protected function casts(): array
    {
        return [
            'activos' => 'array',
            'prestamos' => 'array',
            'recepcion' => 'array',
            'fecha_baja' => 'date',
            'detectada_en' => 'datetime',
            'recibida_en' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<ResponsiblePerson, $this>
     */
    public function responsable(): BelongsTo
    {
        return $this->belongsTo(ResponsiblePerson::class, 'responsible_person_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function receptor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recibida_por');
    }
}
