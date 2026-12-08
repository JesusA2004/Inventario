<?php

namespace App\Services\People;

use App\Models\Integracion\EventoSalida;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Envía la bandeja de salida a People por lotes, respetando el orden de
 * ocurrencia. Reintenta con espera creciente; los resultados definitivos
 * (sin colaborador / rechazado) quedan visibles en el monitor.
 */
class PeopleOutboxSender
{
    /** Resultados de People que cierran el evento. */
    private const CIERRAN = ['aplicado', 'sin_cambios', 'obsoleto'];

    /** Resultados que requieren revisión humana; reintentar no los arregla. */
    private const REVISION = ['sin_colaborador', 'rechazado'];

    public function __construct(private readonly PeopleClient $client) {}

    /**
     * @return array{enviados:int, cerrados:int, revision:int, reintentar:int, error:?string}
     */
    public function enviarPendientes(int $maxLotes = 10): array
    {
        $totales = ['enviados' => 0, 'cerrados' => 0, 'revision' => 0, 'reintentar' => 0, 'error' => null];

        if (! $this->client->configurada()) {
            $totales['error'] = 'Integración no configurada';

            return $totales;
        }

        $candado = Cache::lock('people:outbox', 120);
        if (! $candado->get()) {
            return $totales;
        }

        try {
            for ($i = 0; $i < $maxLotes; $i++) {
                $lote = EventoSalida::query()
                    ->where('destino', 'people')
                    ->listosParaEnviar()
                    ->orderBy('ocurrido_en')->orderBy('id')
                    ->limit((int) config('people.eventos_por_lote', 100))
                    ->get();

                if ($lote->isEmpty()) {
                    break;
                }

                $r = $this->enviarLote($lote);
                foreach (['enviados', 'cerrados', 'revision', 'reintentar'] as $k) {
                    $totales[$k] += $r[$k];
                }
                if ($r['error'] !== null) {
                    $totales['error'] = $r['error'];
                    break;
                }
            }
        } finally {
            $candado->release();
        }

        return $totales;
    }

    /**
     * @param  Collection<int, EventoSalida>  $lote
     * @return array{enviados:int, cerrados:int, revision:int, reintentar:int, error:?string}
     */
    private function enviarLote($lote): array
    {
        $r = ['enviados' => $lote->count(), 'cerrados' => 0, 'revision' => 0, 'reintentar' => 0, 'error' => null];

        try {
            $respuesta = $this->client->post('activos/eventos', [
                'eventos' => $lote->map(fn (EventoSalida $e) => $e->payload)->values()->all(),
            ]);
        } catch (Throwable $e) {
            $definitivo = $e instanceof PeopleException && $e->esDefinitivo() && $e->getCode() !== 422;
            foreach ($lote as $evento) {
                $this->programarReintento($evento, $e->getMessage(), $definitivo);
            }
            $r['reintentar'] = $lote->count();
            $r['error'] = $e->getMessage();

            return $r;
        }

        $data = is_array($respuesta['data'] ?? null) ? $respuesta['data'] : [];
        /** @var array<string, array<string, mixed>> $resultados */
        $resultados = [];
        foreach (is_array($data['resultados'] ?? null) ? $data['resultados'] : [] as $fila) {
            if (is_array($fila) && is_string($fila['id_evento'] ?? null)) {
                $resultados[$fila['id_evento']] = $fila;
            }
        }

        foreach ($lote as $evento) {
            $res = $resultados[$evento->id_evento] ?? [];
            $resultado = is_string($res['resultado'] ?? null) ? $res['resultado'] : '';

            if (in_array($resultado, self::CIERRAN, true)) {
                $evento->update([
                    'estado' => EventoSalida::ENVIADO,
                    'resultado' => $resultado,
                    'intentos' => $evento->intentos + 1,
                    'enviado_en' => now(),
                    'ultimo_error' => null,
                ]);
                $r['cerrados']++;
            } elseif (in_array($resultado, self::REVISION, true)) {
                $errores = $res['errores'] ?? $res['mensaje'] ?? null;
                $evento->update([
                    'estado' => EventoSalida::ERROR,
                    'resultado' => $resultado,
                    'intentos' => $evento->intentos + 1,
                    'ultimo_error' => $errores !== null ? json_encode($errores, JSON_UNESCAPED_UNICODE) : $resultado,
                ]);
                $r['revision']++;
            } else {
                $this->programarReintento($evento, 'People no devolvió resultado para el evento.');
                $r['reintentar']++;
            }
        }

        return $r;
    }

    private function programarReintento(EventoSalida $evento, string $error, bool $definitivo = false): void
    {
        $intentos = $evento->intentos + 1;
        $agotado = $definitivo || $intentos >= (int) config('people.max_intentos', 12);

        $evento->update([
            'intentos' => $intentos,
            'estado' => $agotado ? EventoSalida::ERROR : EventoSalida::PENDIENTE,
            'ultimo_error' => mb_substr($error, 0, 2000),
            // 1, 2, 4, 8… minutos, máximo 6 h.
            'proximo_intento_en' => now()->addMinutes(min(360, 2 ** min($intentos - 1, 9))),
        ]);
    }

    /** Vuelve a poner en cola eventos en error (acción manual del monitor). */
    public function reintentar(EventoSalida $evento): void
    {
        $evento->update(['estado' => EventoSalida::PENDIENTE, 'proximo_intento_en' => null]);
    }
}
