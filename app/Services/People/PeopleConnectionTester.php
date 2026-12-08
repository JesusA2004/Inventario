<?php

namespace App\Services\People;

use App\Models\Integracion\IntegracionEstado;
use Throwable;

/**
 * Diagnóstico de la conexión: alcanza People, el token es válido y tiene
 * las habilidades que Inventario necesita.
 */
class PeopleConnectionTester
{
    public const HABILIDADES = ['catalogos:leer', 'colaboradores:leer', 'activos:escribir'];

    public function __construct(private readonly PeopleClient $client) {}

    /**
     * @return array{ok: bool, verificaciones: list<array{nombre: string, ok: bool, detalle: string}>}
     */
    public function probar(): array
    {
        $v = [];

        if (! $this->client->configurada()) {
            $v[] = ['nombre' => 'Configuración', 'ok' => false, 'detalle' => 'Faltan PEOPLE_INTEGRACION_ACTIVA, PEOPLE_API_URL o PEOPLE_API_TOKEN en el .env.'];

            return $this->guardar(['ok' => false, 'verificaciones' => $v]);
        }

        $v[] = ['nombre' => 'Configuración', 'ok' => true, 'detalle' => (string) config('people.api_url')];

        try {
            $cap = $this->client->get('capacidades');
            $datos = is_array($cap['data'] ?? null) ? $cap['data'] : [];
            $cliente = is_array($datos['cliente'] ?? null) ? ($datos['cliente']['nombre'] ?? $datos['cliente']['clave'] ?? '') : '';
            $v[] = ['nombre' => 'Token', 'ok' => true, 'detalle' => 'Válido'.($cliente !== '' ? " (cliente: {$cliente})" : '')];

            $concedidas = [];
            foreach (is_array($datos['habilidades'] ?? null) ? $datos['habilidades'] : [] as $h) {
                $concedidas[] = is_array($h) ? ($h['clave'] ?? null) : $h;
            }
            foreach (self::HABILIDADES as $h) {
                $ok = in_array($h, $concedidas, true);
                $v[] = ['nombre' => "Habilidad {$h}", 'ok' => $ok, 'detalle' => $ok ? 'Concedida' : 'Falta: emítela en People con --perfil=inventario'];
            }
        } catch (Throwable $e) {
            $v[] = ['nombre' => 'Conexión', 'ok' => false, 'detalle' => $e->getMessage()];
        }

        try {
            $this->client->get('activos/estado');
            $v[] = ['nombre' => 'Recepción de eventos', 'ok' => true, 'detalle' => 'People acepta asignaciones de activos'];
        } catch (Throwable $e) {
            $v[] = ['nombre' => 'Recepción de eventos', 'ok' => false, 'detalle' => 'People aún no tiene /activos/estado (despliega la actualización de People). '.$e->getMessage()];
        }

        return $this->guardar(['ok' => collect($v)->every(fn ($x) => $x['ok']), 'verificaciones' => $v]);
    }

    /**
     * @param  array{ok: bool, verificaciones: list<array{nombre: string, ok: bool, detalle: string}>}  $r
     * @return array{ok: bool, verificaciones: list<array{nombre: string, ok: bool, detalle: string}>}
     */
    private function guardar(array $r): array
    {
        IntegracionEstado::guardar('people.ultima_prueba', $r + ['en' => now()->toIso8601String()]);

        return $r;
    }
}
