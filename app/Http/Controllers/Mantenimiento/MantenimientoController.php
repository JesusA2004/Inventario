<?php

namespace App\Http\Controllers\Mantenimiento;

use App\Enums\MantenimientoEstado;
use App\Enums\MantenimientoTipo;
use App\Http\Controllers\Controller;
use App\Http\Requests\Mantenimiento\MantenimientoRequest;
use App\Models\Asset;
use App\Models\Company;
use App\Models\Mantenimiento;
use App\Models\Proveedor;
use App\Services\Depreciacion\EstadoGarantia;
use App\Services\Mantenimiento\MantenimientoService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class MantenimientoController extends Controller implements HasMiddleware
{
    public function __construct(private readonly MantenimientoService $service) {}

    public static function middleware(): array
    {
        return [
            new Middleware('permission:ver-mantenimientos', only: ['index']),
            new Middleware('permission:gestionar-mantenimientos', only: ['store', 'update', 'iniciar', 'completar', 'cancelar']),
        ];
    }

    public function index(Request $request): Response
    {
        $request->validate([
            'mes' => ['nullable', 'date_format:Y-m'],
            'estado' => ['nullable', new Enum(MantenimientoEstado::class)],
            'tipo' => ['nullable', new Enum(MantenimientoTipo::class)],
        ]);

        $companyId = $request->integer('company_id') ?: null;
        $mes = $request->filled('mes')
            ? Carbon::createFromFormat('Y-m-d', $request->string('mes')->toString().'-01')
            : now()->startOfMonth();
        $mes = ($mes ?: now())->startOfMonth();

        $mantenimientos = Mantenimiento::query()
            ->with(['asset:id,public_id,internal_code,name,company_id,status', 'asset.company:id,name,code', 'proveedor:id,nombre', 'creator:id,name', 'completer:id,name'])
            ->when($request->string('q')->toString(), function (Builder $query, string $search) {
                $query->where(function (Builder $inner) use ($search) {
                    $inner->whereHas('asset', fn ($asset) => $asset->where('internal_code', 'like', "%{$search}%")->orWhere('name', 'like', "%{$search}%"))
                        ->orWhere('tecnico', 'like', "%{$search}%")
                        ->orWhere('descripcion', 'like', "%{$search}%");
                });
            })
            ->when($request->string('estado')->toString(), fn (Builder $query, string $estado) => $query->where('estado', $estado))
            ->when($request->string('tipo')->toString(), fn (Builder $query, string $tipo) => $query->where('tipo', $tipo))
            ->when($companyId, fn (Builder $query, int $id) => $query->whereHas('asset', fn ($asset) => $asset->where('company_id', $id)))
            ->orderByRaw("case when estado in ('programado', 'en_proceso') then 0 else 1 end")
            ->orderBy('programado_para')
            ->paginate(25)
            ->withQueryString()
            ->through(fn (Mantenimiento $mantenimiento) => self::toArray($mantenimiento));

        $calendario = $this->service->calendario($mes, $companyId);
        $hoy = now()->toDateString();

        return Inertia::render('mantenimientos/Index', [
            'mantenimientos' => $mantenimientos,
            'filters' => [...$request->only(['q', 'estado', 'tipo', 'company_id']), 'mes' => $mes->format('Y-m')],
            'calendario' => [
                'mes' => $mes->format('Y-m'),
                'eventos' => [
                    ...$calendario['mantenimientos']->map(fn (Mantenimiento $m) => [
                        'id' => 'm-'.$m->id,
                        'mantenimiento_id' => $m->id,
                        'fecha' => $m->programado_para->toDateString(),
                        'clase' => 'mantenimiento',
                        'titulo' => $m->asset?->internal_code.' · '.$m->tipo->label(),
                        'detalle' => $m->asset?->name,
                        'color' => $m->estado->color(),
                        'estado' => $m->estado->value,
                        'asset_public_id' => $m->asset?->public_id,
                    ])->all(),
                    ...$calendario['garantias']->map(fn (Asset $a) => [
                        'id' => 'g-'.$a->id,
                        'mantenimiento_id' => null,
                        'fecha' => $a->garantia_hasta?->toDateString(),
                        'clase' => 'garantia',
                        'titulo' => $a->internal_code.' · Vence garantía',
                        'detalle' => $a->name,
                        'color' => EstadoGarantia::para($a->garantia_hasta)->color(),
                        'estado' => null,
                        'asset_public_id' => $a->public_id,
                    ])->all(),
                ],
            ],
            'garantiasPorVencer' => $this->service->garantiasPorVencer(companyId: $companyId)->map(fn (Asset $a) => [
                'public_id' => $a->public_id,
                'internal_code' => $a->internal_code,
                'name' => $a->name,
                'garantia' => EstadoGarantia::resumen($a->garantia_hasta),
            ]),
            'resumen' => [
                'programados' => Mantenimiento::query()->where('estado', MantenimientoEstado::Programado->value)->count(),
                'vencidos' => Mantenimiento::query()->where('estado', MantenimientoEstado::Programado->value)->where('programado_para', '<', $hoy)->count(),
                'en_proceso' => Mantenimiento::query()->where('estado', MantenimientoEstado::EnProceso->value)->count(),
                'completados_mes' => Mantenimiento::query()->where('estado', MantenimientoEstado::Completado->value)
                    ->whereBetween('realizado_en', [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()])->count(),
            ],
            'options' => self::options(),
            'filterOptions' => [
                'companies' => Company::query()->orderBy('name')->get(['id', 'name', 'code']),
            ],
        ]);
    }

    public function store(MantenimientoRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $asset = Asset::query()->findOrFail((int) $data['asset_id']);

        $this->service->programar($asset, collect($data)->except('asset_id')->all(), $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => "Mantenimiento programado para {$asset->internal_code}."]);

        return back();
    }

    public function update(MantenimientoRequest $request, Mantenimiento $mantenimiento): RedirectResponse
    {
        if (! $mantenimiento->estado->abierto()) {
            throw ValidationException::withMessages(['estado' => 'Un mantenimiento completado o cancelado ya no se puede editar.']);
        }

        $mantenimiento->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Mantenimiento actualizado.']);

        return back();
    }

    public function iniciar(Mantenimiento $mantenimiento): RedirectResponse
    {
        $this->service->iniciar($mantenimiento);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Mantenimiento iniciado. El activo quedó en revisión.']);

        return back();
    }

    public function completar(Request $request, Mantenimiento $mantenimiento): RedirectResponse
    {
        $data = $request->validate([
            'realizado_en' => ['required', 'date', 'before_or_equal:today'],
            'diagnostico' => ['nullable', 'string', 'max:5000'],
            'solucion' => ['required', 'string', 'max:5000'],
            'costo' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
            'tecnico' => ['nullable', 'string', 'max:255'],
            'proveedor_id' => ['nullable', 'integer', 'exists:proveedores,id'],
            'siguiente_mantenimiento' => ['nullable', 'date', 'after:realizado_en'],
        ], [
            'solucion.required' => 'Describe qué se hizo para cerrar el mantenimiento.',
            'realizado_en.before_or_equal' => 'La fecha de realización no puede ser futura.',
            'siguiente_mantenimiento.after' => 'El siguiente mantenimiento debe ser posterior a la fecha de realización.',
        ]);

        $resultado = $this->service->completar($mantenimiento, $data, $request->user());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $resultado['siguiente']
                ? 'Mantenimiento completado y siguiente mantenimiento programado.'
                : 'Mantenimiento completado.',
        ]);

        return back();
    }

    public function cancelar(Request $request, Mantenimiento $mantenimiento): RedirectResponse
    {
        $data = $request->validate([
            'motivo' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'motivo.required' => 'Indica por qué se cancela.',
        ]);

        $this->service->cancelar($mantenimiento, $data['motivo']);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Mantenimiento cancelado.']);

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    public static function toArray(Mantenimiento $mantenimiento): array
    {
        $vencido = $mantenimiento->estado === MantenimientoEstado::Programado
            && $mantenimiento->programado_para->lt(now()->startOfDay());

        return [
            'id' => $mantenimiento->id,
            'tipo' => ['value' => $mantenimiento->tipo->value, 'label' => $mantenimiento->tipo->label(), 'color' => $mantenimiento->tipo->color()],
            'estado' => ['value' => $mantenimiento->estado->value, 'label' => $mantenimiento->estado->label(), 'color' => $mantenimiento->estado->color()],
            'vencido' => $vencido,
            'programado_para' => $mantenimiento->programado_para->toDateString(),
            'realizado_en' => $mantenimiento->realizado_en?->toDateString(),
            'siguiente_mantenimiento' => $mantenimiento->siguiente_mantenimiento?->toDateString(),
            'proveedor_id' => $mantenimiento->proveedor_id,
            'proveedor' => $mantenimiento->proveedor?->nombre,
            'tecnico' => $mantenimiento->tecnico,
            'costo' => $mantenimiento->costo !== null ? (float) $mantenimiento->costo : null,
            'descripcion' => $mantenimiento->descripcion,
            'diagnostico' => $mantenimiento->diagnostico,
            'solucion' => $mantenimiento->solucion,
            'creator' => $mantenimiento->creator?->name,
            'completer' => $mantenimiento->completer?->name,
            'asset' => $mantenimiento->relationLoaded('asset') && $mantenimiento->asset ? [
                'id' => $mantenimiento->asset->id,
                'public_id' => $mantenimiento->asset->public_id,
                'internal_code' => $mantenimiento->asset->internal_code,
                'name' => $mantenimiento->asset->name,
                'company' => $mantenimiento->asset->relationLoaded('company') ? $mantenimiento->asset->company?->name : null,
            ] : null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function options(): array
    {
        return [
            'tipos' => MantenimientoTipo::options(),
            'estados' => MantenimientoEstado::options(),
            'proveedores' => Proveedor::query()->activo()->orderBy('nombre')->get(['id', 'nombre', 'rfc']),
        ];
    }
}
