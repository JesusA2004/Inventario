<?php

namespace App\Models\Integracion;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IntegracionSincronizacion extends Model
{
    protected $table = 'integracion_sincronizaciones';

    protected $fillable = ['tipo', 'origen', 'estado', 'resumen', 'avisos', 'error', 'user_id', 'iniciada_en', 'terminada_en'];

    protected function casts(): array
    {
        return [
            'resumen' => 'array',
            'avisos' => 'array',
            'iniciada_en' => 'datetime',
            'terminada_en' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
