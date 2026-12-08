<?php

namespace App\Http\Controllers\Rondas;

use App\Enums\RondaActivoEstado;
use App\Enums\RondaEstado;
use App\Enums\RondaRecurrencia;
use App\Http\Controllers\Controller;
use App\Http\Requests\Rondas\CancelarRondaRequest;
use App\Http\Requests\Rondas\StoreRondaRequest;
use App\Models\AssetType;
use App\Models\Branch;
use App\Models\Company;
use App\Models\Department;
use App\Models\Ronda;
use App\Models\RondaActivo;
use App\Models\User;
use App\Services\Pdf\PdfRenderer;
use App\Services\Rondas\RondaAcceso;
use App\Services\Rondas\RondaPresenter;
use App\Services\Rondas\RondaService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;

class RondaController extends Controller implements HasMiddleware
{
    public function __construct(private readonly RondaService $rondas) {}

    public static function middleware(): array
    {
        return [
            new Middleware('permission:ver-rondas|gestionar-rondas', only: ['index', 'show', 'pdf']),
            new Middleware('permission:gestionar-rondas', only: ['create', 'store', 'conteoEsperados', 'cancelar']),
        ];
    }

    public function index(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        $filtros = [
            'estado' => $request->string('estado')->toString() ?: null,
            'branch_id' => $request->integer('branch_id') ?: null,
            'responsable_id' => $request->integer('responsable_id') ?: null,
            'desde' => $this->fechaValida($request->string('desde')->toString()),
            'hasta' => $this->fechaValida($request->string('hasta')->toString()),
            'q' => trim($request->string('q')->toString()) ?: null,
        ];

        $vista = $request->string('vista')->toString() === 'calendario' ? 'calendario' : 'lista';
        $mes = $this->mesValido($request->string('mes')->toString());

        $base = fn () => Ronda::query()
            ->visiblesPara($user)
            ->with(['branch:id,name', 'department:id,name', 'responsable:id,name', 'company:id,name'])
            ->when($filtros['estado'], fn (Builder $q, string $estado) => $q->where('estado', $estado))
            ->when($filtros['branch_id'], fn (Builder $q, int $id) => $q->where('branch_id', $id))
            ->when($filtros['responsable_id'], fn (Builder $q, int $id) => $q->where('responsable_id', $id))
            ->when($filtros['q'], fn (Builder $q, string $texto) => $q->where(
                fn (Builder $w) => $w->where('folio', 'like', "%{$texto}%")->orWhere('nombre', 'like', "%{$texto}%")
            ));

        $listado = $base()
            ->when($filtros['desde'], fn (Builder $q, string $d) => $q->whereDate('programada_para', '>=', $d))
            ->when($filtros['hasta'], fn (Builder $q, string $d) => $q->whereDate('programada_para', '<=', $d))
            ->orderByDesc('programada_para')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString()
            ->through(fn (Ronda $ronda) => RondaPresenter::resumen($ronda));

        // La cuadrícula del mes incluye los días visibles de las semanas vecinas.
        $inicioGrid = $mes->startOfMonth()->startOfWeek(CarbonImmutable::MONDAY);
        $finGrid = $mes->endOfMonth()->endOfWeek(CarbonImmutable::SUNDAY);

        $calendario = $vista === 'calendario'
            ? $base()
                ->whereDate('programada_para', '>=', $inicioGrid->toDateString())
                ->whereDate('programada_para', '<=', $finGrid->toDateString())
                ->orderBy('programada_para')
                ->orderBy('hora_inicio_programada')
                ->limit(1000)
                ->get()
                ->map(fn (Ronda $ronda) => RondaPresenter::resumen($ronda))
                ->values()
            : [];

        $misRondasHoy = Ronda::query()
            ->where('responsable_id', $user->id)
            ->abiertas()
            ->where(fn (Builder $q) => $q
                ->whereDate('programada_para', today()->toDateString())
                ->orWhere('estado', RondaEstado::EnCurso->value)
                ->orWhere(fn (Builder $w) => $w->where('estado', RondaEstado::Vencida->value)->whereNotNull('iniciada_en')))
            ->with(['branch:id,name', 'department:id,name'])
            ->orderByRaw('CASE WHEN estado = ? THEN 0 ELSE 1 END', [RondaEstado::EnCurso->value])
            ->orderBy('hora_inicio_programada')
            ->limit(6)
            ->get()
            ->map(fn (Ronda $ronda) => RondaPresenter::resumen($ronda))
            ->values();

        return Inertia::render('rondas/Index', [
            'rondas' => $listado,
            'calendario' => $calendario,
            'misRondasHoy' => $misRondasHoy,
            'filtros' => $filtros,
            'vista' => $vista,
            'mes' => $mes->format('Y-m'),
            'estados' => RondaEstado::options(),
            'sucursales' => Branch::query()->active()->orderBy('name')->get(['id', 'name']),
            'responsables' => RondaAcceso::puedeGestionar($user) ? $this->responsablesDisponibles() : [],
            'puedeGestionar' => RondaAcceso::puedeGestionar($user),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('rondas/Create', [
            'companies' => Company::query()->active()->orderBy('name')->get(['id', 'name']),
            'branches' => Branch::query()->active()->orderBy('name')->get(['id', 'name', 'company_id']),
            'departments' => Department::query()->active()->orderBy('name')->get(['id', 'name', 'company_id']),
            'assetTypes' => AssetType::query()->where('active', true)->orderBy('name')->get(['id', 'name']),
            'responsables' => $this->responsablesDisponibles(),
            'recurrencias' => RondaRecurrencia::options(),
            'hoy' => today()->toDateString(),
        ]);
    }

    public function store(StoreRondaRequest $request): RedirectResponse
    {
        /** @var array{nombre?: string|null, company_id: int, branch_id: int, department_id?: int|null, responsable_id: int, programada_para: string, hora_inicio_programada?: string|null, fecha_limite?: string|null, recurrencia?: string|null, asset_type_ids?: list<int>|null, notas?: string|null} $datos */
        $datos = $request->validated();

        $ronda = $this->rondas->crear($datos, $request->user());

        $mensaje = $ronda->total_esperados > 0
            ? "Ronda {$ronda->folio} programada con {$ronda->total_esperados} activos por verificar."
            : "Ronda {$ronda->folio} programada. El alcance no tiene activos en inventario; solo se registrarán los que se encuentren.";

        Inertia::flash('toast', ['type' => $ronda->total_esperados > 0 ? 'success' : 'warning', 'message' => $mensaje]);

        return redirect()->route('rondas.show', $ronda);
    }

    /**
     * Conteo en vivo de los activos que quedarían en la ronda con el alcance elegido.
     */
    public function conteoEsperados(Request $request): JsonResponse
    {
        $data = $request->validate([
            'company_id' => ['required', 'integer'],
            'branch_id' => ['required', 'integer'],
            'department_id' => ['nullable', 'integer'],
            'tipos' => ['nullable', 'string', 'max:500'],
        ]);

        $tipos = array_values(array_unique(array_filter(
            array_map(fn (string $id) => (int) trim($id), explode(',', (string) ($data['tipos'] ?? ''))),
            fn (int $id) => $id > 0,
        )));

        $consulta = $this->rondas->consultaEsperados(
            (int) $data['company_id'],
            (int) $data['branch_id'],
            isset($data['department_id']) ? (int) $data['department_id'] : null,
            $tipos,
        );

        $porArea = (clone $consulta)
            ->leftJoin('departments', 'departments.id', '=', 'assets.department_id')
            ->selectRaw("COALESCE(departments.name, 'Sin área') AS area, COUNT(*) AS total")
            ->groupBy('departments.name')
            ->orderByDesc('total')
            ->limit(8)
            ->get()
            ->map(fn ($fila) => ['area' => (string) $fila->getAttribute('area'), 'total' => (int) $fila->getAttribute('total')])
            ->values();

        return response()->json([
            'total' => $consulta->count(),
            'por_area' => $porArea,
        ]);
    }

    public function show(Request $request, Ronda $ronda): Response
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless(RondaAcceso::puedeVer($user, $ronda), 403);

        $ronda->load(['company:id,name', 'branch:id,name', 'department:id,name', 'responsable:id,name', 'creador:id,name', 'origen:id,folio']);

        $activos = $ronda->activos()
            ->with(RondaPresenter::relacionesActivo())
            ->get()
            ->sortBy(fn (RondaActivo $a) => [$this->ordenEstado($a->estado), $a->asset->internal_code ?? ''])
            ->values()
            ->map(fn (RondaActivo $a) => RondaPresenter::activo($a));

        $escaneos = $ronda->escaneos()
            ->with(['user:id,name', 'asset:id,public_id,internal_code,name'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(500)
            ->get()
            ->map(fn ($e) => RondaPresenter::escaneo($e));

        $serie = $ronda->recurrencia->repite()
            ? Ronda::query()
                ->where(fn (Builder $q) => $q->where('id', $ronda->serieId())->orWhere('ronda_origen_id', $ronda->serieId()))
                ->orderBy('programada_para')
                ->get(['id', 'folio', 'programada_para', 'estado'])
                ->map(fn (Ronda $r) => [
                    'id' => $r->id,
                    'folio' => $r->folio,
                    'programada_para' => $r->programada_para->toDateString(),
                    'estado' => ['value' => $r->estado->value, 'label' => $r->estado->label(), 'color' => $r->estado->color()],
                ])
            : [];

        return Inertia::render('rondas/Show', [
            'ronda' => [
                ...RondaPresenter::resumen($ronda),
                'notas' => $ronda->notas,
                'creador' => $ronda->creador?->name,
                'creada_en' => $ronda->created_at?->toIso8601String(),
                'duracion_min' => RondaPresenter::duracionEnMinutos($ronda),
                'alcance_tipos' => AssetType::query()->whereIn('id', $ronda->alcance['asset_type_ids'] ?? [])->orderBy('name')->pluck('name'),
            ],
            'activos' => $activos,
            'escaneos' => $escaneos,
            'totalEscaneos' => $ronda->escaneos()->count(),
            'serie' => $serie,
            'permisos' => [
                'ejecutar' => RondaAcceso::puedeEjecutar($user, $ronda) && $ronda->estado->estaAbierta(),
                'cancelar' => RondaAcceso::puedeGestionar($user) && $ronda->estado->estaAbierta(),
            ],
        ]);
    }

    public function cancelar(CancelarRondaRequest $request, Ronda $ronda): RedirectResponse
    {
        try {
            [$ronda, $siguiente] = $this->rondas->cancelar(
                $ronda,
                (string) $request->validated('motivo'),
                $request->boolean('continuar_serie', true),
            );
        } catch (RuntimeException $e) {
            Inertia::flash('toast', ['type' => 'error', 'message' => $e->getMessage()]);

            return back();
        }

        $mensaje = "Ronda {$ronda->folio} cancelada.";

        if ($siguiente) {
            $mensaje .= " La serie continúa con {$siguiente->folio}.";
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => $mensaje]);

        return redirect()->route('rondas.show', $ronda);
    }

    public function pdf(Request $request, Ronda $ronda, PdfRenderer $pdf): HttpResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless(RondaAcceso::puedeVer($user, $ronda), 403);

        $ronda->load(['company:id,name', 'branch:id,name', 'department:id,name', 'responsable:id,name', 'creador:id,name']);

        $activos = $ronda->activos()->with(RondaPresenter::relacionesActivo())->get()
            ->sortBy(fn (RondaActivo $a) => $a->asset->internal_code ?? '')
            ->values();

        $escaneos = $ronda->escaneos()
            ->with(['user:id,name', 'asset:id,public_id,internal_code,name'])
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        $html = view('pdf.rondas.reporte', [
            'ronda' => $ronda,
            'duracion' => RondaPresenter::duracionLegible(RondaPresenter::duracionEnMinutos($ronda)),
            'verificados' => $activos->filter(fn (RondaActivo $a) => $a->esperado && $a->estado === RondaActivoEstado::Verificado),
            'noLocalizados' => $activos->filter(fn (RondaActivo $a) => $a->estado === RondaActivoEstado::NoLocalizado),
            'pendientes' => $activos->filter(fn (RondaActivo $a) => $a->estado === RondaActivoEstado::Pendiente),
            'fueraDeRuta' => $activos->filter(fn (RondaActivo $a) => ! $a->esperado),
            'incidencias' => $activos->filter(fn (RondaActivo $a) => $a->estado === RondaActivoEstado::ConIncidencia
                || ($a->condicion !== null && $a->condicion->value !== 'bueno')),
            'escaneos' => $escaneos,
            'generadoPor' => $user->name,
            'generadoEn' => now(),
        ])->render();

        return $pdf->download($html, "{$ronda->folio}.pdf", [
            'format' => 'Letter',
            'margins_mm' => [12, 12, 14, 12],
            'footer' => true,
        ]);
    }

    /**
     * Usuarios activos que pueden recibir una ronda.
     *
     * @return list<array{id: int, name: string, email: string}>
     */
    private function responsablesDisponibles(): array
    {
        return array_values(User::query()
            ->where('is_active', true)
            ->where(fn (Builder $q) => $q
                ->permission(['realizar-rondas', 'gestionar-rondas'])
                ->orWhereHas('roles', fn (Builder $r) => $r->where('name', 'superadministrador')))
            ->orderBy('name')
            ->get(['id', 'name', 'email'])
            ->map(fn (User $u) => ['id' => $u->id, 'name' => $u->name, 'email' => $u->email])
            ->all());
    }

    private function ordenEstado(RondaActivoEstado $estado): int
    {
        return match ($estado) {
            RondaActivoEstado::ConIncidencia => 0,
            RondaActivoEstado::NoLocalizado => 1,
            RondaActivoEstado::FueraDeRuta => 2,
            RondaActivoEstado::Pendiente => 3,
            RondaActivoEstado::Verificado => 4,
        };
    }

    private function fechaValida(string $valor): ?string
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $valor) === 1 ? $valor : null;
    }

    private function mesValido(string $valor): CarbonImmutable
    {
        if (preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $valor) === 1) {
            return CarbonImmutable::createFromFormat('Y-m-d', $valor.'-01')?->startOfDay() ?? CarbonImmutable::today()->startOfMonth();
        }

        return CarbonImmutable::today()->startOfMonth();
    }
}
