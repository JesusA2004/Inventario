<?php

namespace App\Http\Controllers\Rondas;

use App\Enums\RondaActivoEstado;
use App\Enums\RondaCondicion;
use App\Http\Controllers\Controller;
use App\Http\Requests\Rondas\CondicionActivoRequest;
use App\Http\Requests\Rondas\EscanearRondaRequest;
use App\Http\Requests\Rondas\MarcarActivoRequest;
use App\Models\Ronda;
use App\Models\RondaActivo;
use App\Models\User;
use App\Services\Rondas\ContextoEscaneo;
use App\Services\Rondas\RondaAcceso;
use App\Services\Rondas\RondaPresenter;
use App\Services\Rondas\RondaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;
use RuntimeException;

/**
 * Ejecución en campo de una ronda: pantalla de escaneo, lecturas, marcas
 * manuales y cierre. Solo el responsable asignado o quien gestiona rondas.
 */
class RondaEjecucionController extends Controller implements HasMiddleware
{
    public function __construct(private readonly RondaService $rondas) {}

    public static function middleware(): array
    {
        return [
            new Middleware('permission:realizar-rondas|gestionar-rondas'),
        ];
    }

    public function ejecutar(Request $request, Ronda $ronda): Response|RedirectResponse
    {
        $this->autorizar($request, $ronda);

        if (! $ronda->estado->estaAbierta()) {
            Inertia::flash('toast', ['type' => 'info', 'message' => "La ronda {$ronda->folio} ya está ".mb_strtolower($ronda->estado->label()).'.']);

            return redirect()->route('rondas.show', $ronda);
        }

        $ronda->load(['company:id,name', 'branch:id,name', 'department:id,name', 'responsable:id,name']);

        $activos = $ronda->activos()
            ->with(RondaPresenter::relacionesActivo())
            ->get()
            ->sortBy(fn (RondaActivo $a) => [$a->asset->department->name ?? 'zzz', $a->asset->internal_code ?? ''])
            ->values()
            ->map(fn (RondaActivo $a) => RondaPresenter::activo($a));

        $recientes = $ronda->escaneos()
            ->with(['user:id,name', 'asset:id,public_id,internal_code,name'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(15)
            ->get()
            ->map(fn ($e) => RondaPresenter::escaneo($e));

        return Inertia::render('rondas/Ejecutar', [
            'ronda' => RondaPresenter::resumen($ronda),
            'activos' => $activos,
            'recientes' => $recientes,
            'condiciones' => RondaCondicion::options(),
        ]);
    }

    public function iniciar(Request $request, Ronda $ronda): RedirectResponse
    {
        $this->autorizar($request, $ronda);

        try {
            $this->rondas->iniciar($ronda);
        } catch (RuntimeException $e) {
            Inertia::flash('toast', ['type' => 'error', 'message' => $e->getMessage()]);

            return redirect()->route('rondas.show', $ronda);
        }

        return redirect()->route('rondas.ejecutar', $ronda);
    }

    public function escanear(EscanearRondaRequest $request, Ronda $ronda): JsonResponse
    {
        /** @var User $user */
        $user = $this->autorizar($request, $ronda);
        $datos = $request->validated();

        $resultado = $this->rondas->registrarEscaneo(
            $ronda,
            $user,
            (string) $datos['valor'],
            ContextoEscaneo::desdeRequest($request, $datos),
            isset($datos['condicion']) ? RondaCondicion::from((string) $datos['condicion']) : null,
            isset($datos['comentario']) ? (string) $datos['comentario'] : null,
        );

        return response()->json(RondaPresenter::resultado($resultado));
    }

    public function condicion(CondicionActivoRequest $request, Ronda $ronda, RondaActivo $activo): JsonResponse
    {
        $this->autorizar($request, $ronda);

        try {
            $activo = $this->rondas->actualizarCondicion(
                $ronda,
                $activo,
                RondaCondicion::from((string) $request->validated('condicion')),
                $request->validated('comentario') !== null ? (string) $request->validated('comentario') : null,
            );
        } catch (RuntimeException|InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        $ronda->refresh();
        $activo->load(RondaPresenter::relacionesActivo());

        return response()->json([
            'activo' => RondaPresenter::activo($activo),
            'totales' => RondaPresenter::totales($ronda),
        ]);
    }

    public function marcar(MarcarActivoRequest $request, Ronda $ronda, RondaActivo $activo): JsonResponse
    {
        /** @var User $user */
        $user = $this->autorizar($request, $ronda);
        $datos = $request->validated();

        try {
            $activo = $this->rondas->marcarManual(
                $ronda,
                $activo,
                $user,
                RondaActivoEstado::from((string) $datos['estado']),
                isset($datos['comentario']) ? (string) $datos['comentario'] : null,
                ContextoEscaneo::desdeRequest($request, $datos),
            );
        } catch (RuntimeException|InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        $ronda->refresh();
        $activo->load(RondaPresenter::relacionesActivo());

        return response()->json([
            'activo' => RondaPresenter::activo($activo),
            'totales' => RondaPresenter::totales($ronda),
        ]);
    }

    public function completar(Request $request, Ronda $ronda): RedirectResponse
    {
        $this->autorizar($request, $ronda);

        try {
            [$ronda, $siguiente] = $this->rondas->completar($ronda, $request->user());
        } catch (RuntimeException $e) {
            Inertia::flash('toast', ['type' => 'error', 'message' => $e->getMessage()]);

            return redirect()->route('rondas.show', $ronda);
        }

        $mensaje = "Ronda {$ronda->folio} completada: {$ronda->total_escaneados} de {$ronda->total_esperados} activos localizados.";

        if ($siguiente) {
            $mensaje .= " Siguiente ronda: {$siguiente->folio} el ".$siguiente->programada_para->format('d/m/Y').'.';
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => $mensaje]);

        return redirect()->route('rondas.show', $ronda);
    }

    private function autorizar(Request $request, Ronda $ronda): User
    {
        /** @var User $user */
        $user = $request->user();

        abort_unless(
            RondaAcceso::puedeEjecutar($user, $ronda),
            403,
            'Solo el responsable asignado puede registrar lecturas en esta ronda.',
        );

        return $user;
    }
}
