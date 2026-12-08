<?php

namespace App\Http\Controllers\Integraciones;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Company;
use App\Models\DevolucionPorBaja;
use App\Models\Integracion\EventoSalida;
use App\Models\Integracion\IntegracionEstado;
use App\Models\Integracion\IntegracionSincronizacion;
use App\Models\Integracion\WebhookRecibido;
use App\Models\ResponsiblePerson;
use App\Services\People\BajaColaboradorService;
use App\Services\People\PeopleConnectionTester;
use App\Services\People\PeopleOutboxSender;
use App\Services\People\PeopleSyncService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Monitor de la integración con People: estado de la conexión, vínculos de
 * catálogos, bandeja de eventos, sincronizaciones y devoluciones por baja.
 */
class PeopleIntegrationController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:ver-integraciones'),
            new Middleware('permission:gestionar-integraciones', only: ['probar', 'sincronizar', 'enviar', 'reintentar', 'reintentarTodos', 'descartar']),
            new Middleware('permission:gestionar-integraciones|editar-activos', only: ['recibir']),
        ];
    }

    public function index(Request $request): Response
    {
        $estadoEvento = $request->string('eventos')->toString() ?: 'pendientes';

        $eventos = EventoSalida::query()
            ->with('asset:id,public_id,internal_code,name')
            ->when($estadoEvento === 'pendientes', fn ($q) => $q->where('estado', EventoSalida::PENDIENTE))
            ->when($estadoEvento === 'errores', fn ($q) => $q->where('estado', EventoSalida::ERROR))
            ->when($estadoEvento === 'enviados', fn ($q) => $q->where('estado', EventoSalida::ENVIADO))
            ->latest('id')
            ->paginate(20, pageName: 'pagina_eventos')
            ->withQueryString()
            ->through(fn (EventoSalida $e) => [
                'id' => $e->id,
                'id_evento' => $e->id_evento,
                'tipo' => $e->tipo,
                'estado' => $e->estado,
                'resultado' => $e->resultado,
                'intentos' => $e->intentos,
                'ultimo_error' => $e->ultimo_error,
                'ocurrido_en' => $e->ocurrido_en->toIso8601String(),
                'enviado_en' => $e->enviado_en?->toIso8601String(),
                'proximo_intento_en' => $e->proximo_intento_en?->toIso8601String(),
                'colaborador' => $e->payload['colaborador_id'] ?? null,
                'asset' => $e->asset ? ['public_id' => $e->asset->public_id, 'code' => $e->asset->internal_code, 'name' => $e->asset->name] : null,
            ]);

        $nombres = ResponsiblePerson::query()
            ->whereIn('people_colaborador_id', collect($eventos->items())->pluck('colaborador')->filter()->all())
            ->pluck('full_name', 'people_colaborador_id');

        return Inertia::render('integraciones/People', [
            'config' => [
                'activa' => (bool) config('people.activa'),
                'api_url' => config('people.api_url') ?: null,
                'token' => filled(config('people.api_token')),
                'webhook' => filled(config('people.webhook_secret')),
                'webhook_url' => route('api.people.webhook'),
                'crear_catalogos' => (bool) config('people.crear_catalogos'),
            ],
            'ultimaPrueba' => IntegracionEstado::obtener('people.ultima_prueba'),
            'marcaIncremental' => IntegracionEstado::obtener(PeopleSyncService::MARCA_COLABORADORES),
            'conteos' => [
                'empresas' => Company::query()->whereNotNull('people_empresa_id')->count(),
                'empresas_total' => Company::query()->count(),
                'sucursales' => Branch::query()->whereNotNull('people_sucursal_id')->count(),
                'sucursales_total' => Branch::query()->count(),
                'colaboradores_activos' => ResponsiblePerson::query()->whereNotNull('people_colaborador_id')->where('active', true)->count(),
                'colaboradores_baja' => ResponsiblePerson::query()->whereNotNull('people_colaborador_id')->where('active', false)->count(),
                'responsables_locales' => ResponsiblePerson::query()->whereNull('people_colaborador_id')->where('active', true)->count(),
                'eventos_pendientes' => EventoSalida::query()->where('estado', EventoSalida::PENDIENTE)->count(),
                'eventos_error' => EventoSalida::query()->where('estado', EventoSalida::ERROR)->count(),
                'eventos_enviados_24h' => EventoSalida::query()->where('estado', EventoSalida::ENVIADO)->where('enviado_en', '>=', now()->subDay())->count(),
                'devoluciones_pendientes' => DevolucionPorBaja::query()->where('estado', DevolucionPorBaja::PENDIENTE)->count(),
            ],
            'filtroEventos' => $estadoEvento,
            'eventos' => $eventos,
            'nombresColaboradores' => $nombres,
            'sincronizaciones' => IntegracionSincronizacion::query()->with('user:id,name')->latest('id')->limit(12)->get()
                ->map(fn (IntegracionSincronizacion $s) => [
                    'id' => $s->id,
                    'tipo' => $s->tipo,
                    'origen' => $s->origen,
                    'estado' => $s->estado,
                    'resumen' => $s->resumen ?? [],
                    'avisos' => $s->avisos ?? [],
                    'error' => $s->error,
                    'usuario' => $s->user?->name,
                    'iniciada_en' => $s->iniciada_en->toIso8601String(),
                    'duracion_s' => $s->terminada_en ? (int) $s->iniciada_en->diffInSeconds($s->terminada_en) : null,
                ]),
            'devoluciones' => DevolucionPorBaja::query()->with(['responsable:id,full_name,numero_empleado,position,branch_id', 'responsable.branch:id,name', 'receptor:id,name'])
                ->orderByRaw("case when estado = 'pendiente' then 0 when estado = 'con_faltantes' then 1 else 2 end")
                ->latest('detectada_en')->limit(30)->get()
                ->map(fn (DevolucionPorBaja $d) => [
                    'id' => $d->id,
                    'folio' => $d->folio,
                    'estado' => $d->estado,
                    'origen' => $d->origen,
                    'fecha_baja' => $d->fecha_baja?->toDateString(),
                    'detectada_en' => $d->detectada_en->toIso8601String(),
                    'recibida_en' => $d->recibida_en?->toIso8601String(),
                    'receptor' => $d->receptor?->name,
                    'responsable' => $d->responsable ? [
                        'id' => $d->responsable->id,
                        'nombre' => $d->responsable->full_name,
                        'numero_empleado' => $d->responsable->numero_empleado,
                        'puesto' => $d->responsable->position,
                        'sucursal' => $d->responsable->branch?->name,
                    ] : null,
                    'activos' => $d->activos,
                    'prestamos' => $d->prestamos ?? [],
                    'recepcion' => $d->recepcion ?? [],
                    'notas' => $d->notas,
                ]),
            'webhooks' => WebhookRecibido::query()->latest('id')->limit(10)->get(['id', 'evento', 'colaborador_id', 'estado', 'error', 'created_at', 'procesado_en']),
        ]);
    }

    public function probar(PeopleConnectionTester $tester): RedirectResponse
    {
        $r = $tester->probar();
        Inertia::flash('toast', ['type' => $r['ok'] ? 'success' : 'error', 'message' => $r['ok'] ? 'Conexión con People verificada.' : 'La conexión con People tiene problemas; revisa el detalle.']);

        return back();
    }

    public function sincronizar(Request $request, PeopleSyncService $sync): RedirectResponse
    {
        if (! app()->runningUnitTests()) {
            set_time_limit(300);
        }
        $registro = $sync->sincronizar($request->boolean('completa') ? 'completa' : 'incremental', 'manual', $request->user()?->id);

        Inertia::flash('toast', match ($registro->estado) {
            'fallida' => ['type' => 'error', 'message' => 'La sincronización falló: '.$registro->error],
            'con_avisos' => ['type' => 'warning', 'message' => 'Sincronización terminada con avisos.'],
            default => ['type' => 'success', 'message' => 'Directorio de People sincronizado.'],
        });

        return back();
    }

    public function enviar(PeopleOutboxSender $sender): RedirectResponse
    {
        $r = $sender->enviarPendientes();
        Inertia::flash('toast', $r['error'] !== null
            ? ['type' => 'error', 'message' => 'No se pudieron enviar los eventos: '.$r['error']]
            : ['type' => 'success', 'message' => "Eventos enviados: {$r['cerrados']} aplicados, {$r['revision']} por revisar."]);

        return back();
    }

    public function reintentar(EventoSalida $evento, PeopleOutboxSender $sender): RedirectResponse
    {
        $sender->reintentar($evento);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Evento en cola para reenviarse.']);

        return back();
    }

    public function reintentarTodos(): RedirectResponse
    {
        $n = EventoSalida::query()->where('estado', EventoSalida::ERROR)->update(['estado' => EventoSalida::PENDIENTE, 'proximo_intento_en' => null]);
        Inertia::flash('toast', ['type' => 'success', 'message' => "{$n} eventos en cola para reenviarse."]);

        return back();
    }

    public function descartar(EventoSalida $evento): RedirectResponse
    {
        $evento->update(['estado' => EventoSalida::DESCARTADO]);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Evento descartado. Queda en la bitácora.']);

        return back();
    }

    public function recibir(Request $request, DevolucionPorBaja $devolucion, BajaColaboradorService $bajas): RedirectResponse
    {
        $datos = $request->validate([
            'activos' => ['required', 'array'],
            'activos.*.asset_id' => ['required', 'integer'],
            'activos.*.recibido' => ['required', 'boolean'],
            'activos.*.condicion' => ['nullable', 'in:bueno,regular,danado'],
            'activos.*.nota' => ['nullable', 'string', 'max:300'],
            'notas' => ['nullable', 'string', 'max:1000'],
        ]);

        if ($devolucion->estado === DevolucionPorBaja::RECIBIDA) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'Esta devolución ya fue recibida.']);

            return back();
        }

        /** @var list<array{asset_id:int, recibido:bool, condicion?:?string, nota?:?string}> $filas */
        $filas = $datos['activos'];
        $recepcion = collect($filas)->keyBy('asset_id')->map(fn (array $a) => [
            'recibido' => (bool) $a['recibido'],
            'condicion' => $a['condicion'] ?? null,
            'nota' => $a['nota'] ?? null,
        ])->all();

        $d = $bajas->confirmarRecepcion($devolucion, $recepcion, $request->user(), $datos['notas'] ?? null);

        Inertia::flash('toast', ['type' => $d->estado === DevolucionPorBaja::RECIBIDA ? 'success' : 'warning', 'message' => $d->estado === DevolucionPorBaja::RECIBIDA ? 'Recepción registrada.' : 'Recepción registrada con faltantes.']);

        return back();
    }
}
