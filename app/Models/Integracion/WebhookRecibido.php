<?php

namespace App\Models\Integracion;

use Illuminate\Database\Eloquent\Model;

class WebhookRecibido extends Model
{
    protected $table = 'integracion_webhooks_recibidos';

    protected $fillable = ['id_evento', 'evento', 'colaborador_id', 'payload', 'estado', 'error', 'procesado_en'];

    protected function casts(): array
    {
        return ['payload' => 'array', 'procesado_en' => 'datetime'];
    }
}
