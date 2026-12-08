<?php

namespace App\Models\Integracion;

use Illuminate\Database\Eloquent\Model;

/**
 * Valores persistentes de la integración (marca de la última sincronización
 * incremental, resultado del último ping…). Clave → JSON.
 */
class IntegracionEstado extends Model
{
    protected $table = 'integracion_estado';

    protected $fillable = ['clave', 'valor'];

    protected function casts(): array
    {
        return ['valor' => 'array'];
    }

    public static function obtener(string $clave, mixed $default = null): mixed
    {
        $fila = static::query()->where('clave', $clave)->first();

        return $fila === null ? $default : ($fila->valor['v'] ?? $default);
    }

    public static function guardar(string $clave, mixed $valor): void
    {
        static::query()->updateOrCreate(['clave' => $clave], ['valor' => ['v' => $valor]]);
    }
}
