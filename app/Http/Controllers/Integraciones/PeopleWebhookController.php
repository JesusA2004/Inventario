<?php

namespace App\Http\Controllers\Integraciones;

use App\Http\Controllers\Controller;
use App\Jobs\SincronizarColaboradorPeopleJob;
use App\Models\Integracion\WebhookRecibido;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Recibe avisos de People (baja, reactivación, cambio de un colaborador).
 * El aviso sólo dispara una consulta a People: los datos reales siempre se
 * leen de su API, nunca del cuerpo del webhook.
 */
class PeopleWebhookController extends Controller
{
    private const EVENTOS = ['colaborador.baja', 'colaborador.reactivado', 'colaborador.actualizado'];

    public function __invoke(Request $request): JsonResponse
    {
        $secreto = (string) config('people.webhook_secret');
        if ($secreto === '' || ! config('people.activa')) {
            return response()->json(['message' => 'Webhook deshabilitado.', 'codigo' => 'deshabilitado'], 503);
        }

        $timestamp = (string) $request->header('X-People-Timestamp', '');
        $firma = (string) $request->header('X-People-Firma', '');
        $cuerpo = $request->getContent();

        if (! ctype_digit($timestamp) || abs(time() - (int) $timestamp) > (int) config('people.webhook_tolerancia_segundos', 300)) {
            return response()->json(['message' => 'Marca de tiempo inválida o vencida.', 'codigo' => 'firma_invalida'], 401);
        }

        $esperada = 'sha256='.hash_hmac('sha256', $timestamp.'.'.$cuerpo, $secreto);
        if (! hash_equals($esperada, $firma)) {
            return response()->json(['message' => 'Firma inválida.', 'codigo' => 'firma_invalida'], 401);
        }

        $datos = json_decode($cuerpo, true);
        $evento = is_array($datos) ? (string) ($datos['evento'] ?? '') : '';
        $idEvento = is_array($datos) ? (string) ($datos['id_evento'] ?? '') : '';
        $colaborador = is_array($datos) && is_numeric($datos['colaborador_id'] ?? null) ? (int) $datos['colaborador_id'] : null;

        if (! in_array($evento, self::EVENTOS, true) || $idEvento === '' || strlen($idEvento) > 64 || $colaborador === null) {
            return response()->json(['message' => 'Evento no reconocido.', 'codigo' => 'parametros_invalidos'], 422);
        }

        $registro = WebhookRecibido::query()->firstOrCreate(
            ['id_evento' => $idEvento],
            ['evento' => $evento, 'colaborador_id' => $colaborador, 'payload' => $datos, 'estado' => 'recibido'],
        );

        if ($registro->wasRecentlyCreated) {
            SincronizarColaboradorPeopleJob::dispatch($colaborador, $registro->id);
        }

        return response()->json(['recibido' => true, 'duplicado' => ! $registro->wasRecentlyCreated], 202);
    }
}
