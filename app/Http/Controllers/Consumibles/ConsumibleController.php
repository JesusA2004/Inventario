<?php

namespace App\Http\Controllers\Consumibles;

use App\Enums\MovimientoConsumibleTipo;
use App\Exports\ConsumibleExistenciasExport;
use App\Exports\ConsumibleKardexExport;
use App\Http\Controllers\Controller;
use App\Http\Requests\Consumibles\ConsumibleRequest;
use App\Models\Almacen;
use App\Models\Company;
use App\Models\Consumible;
use App\Models\ConsumibleExistencia;
use App\Models\Department;
use App\Models\MovimientoConsumible;
use App\Models\ResponsiblePerson;
use App\Services\Consumibles\InventarioConsumiblesService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ConsumibleController extends Controller implements HasMiddleware
{
    public function __construct(private readonly InventarioConsumiblesService $inventario) {}

    public static function middleware(): array
    {
        return [
            new Middleware('permission:ver-consumibles', only: ['index', 'show', 'export', 'exportKardex']),
            new Middleware('permission:gestionar-consumibles', only: ['create', 'store', 'edit', 'update']),
        ];
    }

    public function index(Request $request): Response
    {
        $consumibles = $this->filteredQuery($request)
            ->with(['company:id,name,code', 'existencias' => fn ($query) => $query->where('cantidad', '!=', 0), 'existencias.almacen:id,nombre,clave'])
            ->orderBy('nombre')
            ->paginate(25)
            ->withQueryString()
            ->through(fn (Consumible $consumible) => $this->resumen($consumible));

        $resumenQuery = $this->filteredQuery($request, conEstado: false);

        return Inertia::render('consumibles/Index', [
            'consumibles' => $consumibles,
            'filters' => $request->only(['q', 'company_id', 'categoria', 'almacen_id', 'estado']),
            'filterOptions' => $this->filterOptions(),
            'resumen' => [
                'productos' => (clone $resumenQuery)->count(),
                'bajo_stock' => (clone $resumenQuery)->bajoStock()->count(),
                'valor_inventario' => round((float) ConsumibleExistencia::query()
                    ->join('consumibles', 'consumibles.id', '=', 'existencias_consumible.consumible_id')
                    ->whereIn('consumibles.id', (clone $resumenQuery)->select('consumibles.id'))
                    ->sum(DB::raw('existencias_consumible.cantidad * consumibles.costo_promedio')), 2),
            ],
        ]);
    }

    public function create(Request $request): Response
    {
        return Inertia::render('consumibles/Create', [
            'formOptions' => $this->formOptions(),
            'prefill' => $request->only(['company_id']),
        ]);
    }

    public function store(ConsumibleRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $consumible = DB::transaction(function () use ($data, $request) {
            $consumible = Consumible::create([
                ...collect($data)->except(['existencia_inicial', 'almacen_inicial_id', 'costo_inicial'])->all(),
                'created_by' => $request->user()?->id,
            ]);

            if (! empty($data['existencia_inicial']) && ! empty($data['almacen_inicial_id'])) {
                $this->inventario->entrada(
                    $consumible,
                    Almacen::query()->findOrFail((int) $data['almacen_inicial_id']),
                    $data['existencia_inicial'],
                    $data['costo_inicial'] ?? null,
                    ['motivo' => 'Existencia inicial al dar de alta el consumible.'],
                );
            }

            return $consumible;
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => "Consumible {$consumible->sku} registrado correctamente."]);

        return redirect()->route('consumibles.show', $consumible);
    }

    public function show(Request $request, Consumible $consumible): Response
    {
        $consumible->load('company:id,name,code')->loadSum('existencias as stock_total', 'cantidad');

        $almacenId = $request->integer('almacen_id') ?: null;

        $existencias = ConsumibleExistencia::query()
            ->where('consumible_id', $consumible->id)
            ->pluck('cantidad', 'almacen_id');

        $almacenes = Almacen::query()
            ->where('company_id', $consumible->company_id)
            ->where(fn ($query) => $query->where('activo', true)->orWhereIn('id', $existencias->keys()))
            ->orderBy('nombre')
            ->get(['id', 'nombre', 'clave', 'activo']);

        $kardex = $this->inventario->kardex($consumible, $almacenId)
            ->paginate(30)
            ->withQueryString()
            ->through(fn (MovimientoConsumible $movimiento) => $this->movimientoArray($movimiento));

        return Inertia::render('consumibles/Show', [
            'consumible' => [
                ...$this->resumen($consumible),
                'descripcion' => $consumible->descripcion,
                'needs_label' => $consumible->needs_label,
                'created_at' => $consumible->created_at?->toISOString(),
            ],
            'existencias' => $almacenes->map(fn (Almacen $almacen) => [
                'almacen_id' => $almacen->id,
                'almacen' => $almacen->nombre,
                'clave' => $almacen->clave,
                'activo' => $almacen->activo,
                'cantidad' => (float) ($existencias[$almacen->id] ?? 0),
            ])->values(),
            'kardex' => $kardex,
            'filters' => ['almacen_id' => $almacenId],
            'actionOptions' => [
                'responsables' => ResponsiblePerson::query()->active()->where('company_id', $consumible->company_id)->orderBy('full_name')->get(['id', 'full_name']),
                'departments' => Department::query()->active()
                    ->where(fn ($query) => $query->whereNull('company_id')->orWhere('company_id', $consumible->company_id))
                    ->orderBy('name')->get(['id', 'name']),
            ],
            'tipos' => MovimientoConsumibleTipo::options(),
        ]);
    }

    public function edit(Consumible $consumible): Response
    {
        return Inertia::render('consumibles/Edit', [
            'consumible' => [
                'public_id' => $consumible->public_id,
                'company_id' => $consumible->company_id,
                'sku' => $consumible->sku,
                'nombre' => $consumible->nombre,
                'descripcion' => $consumible->descripcion,
                'categoria' => $consumible->categoria,
                'unidad' => $consumible->unidad,
                'marca' => $consumible->marca,
                'stock_minimo' => (float) $consumible->stock_minimo,
                'stock_maximo' => $consumible->stock_maximo !== null ? (float) $consumible->stock_maximo : null,
                'activo' => $consumible->activo,
                'needs_label' => $consumible->needs_label,
                'tiene_movimientos' => $consumible->movimientos()->exists(),
            ],
            'formOptions' => $this->formOptions(),
        ]);
    }

    public function update(ConsumibleRequest $request, Consumible $consumible): RedirectResponse
    {
        $data = $request->validated();

        if ((int) $data['company_id'] !== $consumible->company_id && $consumible->movimientos()->exists()) {
            return back()->withErrors(['company_id' => 'No se puede cambiar la empresa de un consumible con movimientos.']);
        }

        $consumible->update($data);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Consumible actualizado correctamente.']);

        return redirect()->route('consumibles.show', $consumible);
    }

    public function export(Request $request): BinaryFileResponse
    {
        $consumibles = $this->filteredQuery($request)
            ->with(['company:id,name', 'existencias.almacen:id,nombre,clave'])
            ->orderBy('nombre')
            ->get();

        return Excel::download(
            new ConsumibleExistenciasExport($consumibles),
            'existencias-consumibles-'.now()->format('Y-m-d').'.xlsx',
        );
    }

    public function exportKardex(Request $request, Consumible $consumible): BinaryFileResponse
    {
        $movimientos = $this->inventario->kardex($consumible, $request->integer('almacen_id') ?: null)
            ->reorder()
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        return Excel::download(
            new ConsumibleKardexExport($consumible, $movimientos),
            'kardex-'.Str::slug($consumible->sku).'-'.now()->format('Y-m-d').'.xlsx',
        );
    }

    /**
     * @return Builder<Consumible>
     */
    private function filteredQuery(Request $request, bool $conEstado = true): Builder
    {
        $estado = $request->string('estado')->toString();

        return Consumible::query()
            ->withStockTotal()
            ->when($request->string('q')->toString(), function (Builder $query, string $search) {
                $query->where(function (Builder $inner) use ($search) {
                    $inner->where('sku', 'like', "%{$search}%")
                        ->orWhere('nombre', 'like', "%{$search}%")
                        ->orWhere('marca', 'like', "%{$search}%")
                        ->orWhere('categoria', 'like', "%{$search}%");
                });
            })
            ->when($request->integer('company_id'), fn (Builder $query, int $value) => $query->where('company_id', $value))
            ->when($request->string('categoria')->toString(), fn (Builder $query, string $value) => $query->where('categoria', $value))
            ->when($request->integer('almacen_id'), fn (Builder $query, int $value) => $query->whereHas('existencias', fn ($existencia) => $existencia->where('almacen_id', $value)->where('cantidad', '>', 0)))
            ->when($conEstado && $estado === 'bajo_stock', fn (Builder $query) => $query->bajoStock())
            ->when($conEstado && $estado === 'sin_existencia', fn (Builder $query) => $query->whereDoesntHave('existencias', fn ($existencia) => $existencia->where('cantidad', '>', 0)))
            // Por omisión solo se listan los activos; "inactivos" y "todos" son explícitos.
            ->when($conEstado && $estado === 'inactivos', fn (Builder $query) => $query->where('activo', false))
            ->when(! ($conEstado && in_array($estado, ['inactivos', 'todos'], true)), fn (Builder $query) => $query->where('activo', true));
    }

    /**
     * @return array<string, mixed>
     */
    private function resumen(Consumible $consumible): array
    {
        $stock = $consumible->stockTotal();

        return [
            'id' => $consumible->id,
            'public_id' => $consumible->public_id,
            'sku' => $consumible->sku,
            'nombre' => $consumible->nombre,
            'categoria' => $consumible->categoria,
            'unidad' => $consumible->unidad,
            'unidad_label' => $consumible->unidadLabel(),
            'marca' => $consumible->marca,
            'activo' => $consumible->activo,
            'stock_total' => $stock,
            'stock_minimo' => (float) $consumible->stock_minimo,
            'stock_maximo' => $consumible->stock_maximo !== null ? (float) $consumible->stock_maximo : null,
            'costo_promedio' => (float) $consumible->costo_promedio,
            'valor_total' => round($stock * (float) $consumible->costo_promedio, 2),
            'bajo_stock' => $consumible->esBajoStock(),
            'company' => $consumible->company ? ['id' => $consumible->company->id, 'name' => $consumible->company->name] : null,
            'existencias' => $consumible->relationLoaded('existencias')
                ? $consumible->existencias->map(fn (ConsumibleExistencia $existencia) => [
                    'almacen_id' => $existencia->almacen_id,
                    'almacen' => $existencia->almacen?->nombre,
                    'clave' => $existencia->almacen?->clave,
                    'cantidad' => (float) $existencia->cantidad,
                ])->values()->all()
                : [],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function movimientoArray(MovimientoConsumible $movimiento): array
    {
        return [
            'id' => $movimiento->id,
            'tipo' => ['value' => $movimiento->tipo->value, 'label' => $movimiento->tipo->label(), 'color' => $movimiento->tipo->color()],
            'signo' => $movimiento->tipo->signo(),
            'cantidad' => (float) $movimiento->cantidad,
            'costo_unitario' => $movimiento->costo_unitario !== null ? (float) $movimiento->costo_unitario : null,
            'saldo_resultante' => (float) $movimiento->saldo_resultante,
            'referencia' => $movimiento->referencia,
            'motivo' => $movimiento->motivo,
            'transferencia_uuid' => $movimiento->transferencia_uuid,
            'almacen' => $movimiento->almacen ? ['id' => $movimiento->almacen->id, 'nombre' => $movimiento->almacen->nombre, 'clave' => $movimiento->almacen->clave] : null,
            'responsable' => $movimiento->responsable?->full_name,
            'department' => $movimiento->department?->name,
            'user' => $movimiento->user?->name,
            'created_at' => $movimiento->created_at?->toISOString(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(): array
    {
        return [
            'companies' => Company::query()->active()->orderBy('name')->get(['id', 'name', 'code']),
            'almacenes' => Almacen::query()->activo()->orderBy('nombre')->get(['id', 'nombre', 'clave', 'company_id']),
            'unidades' => Consumible::unidadOptions(),
            'categorias' => $this->categorias(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function filterOptions(): array
    {
        return [
            'companies' => Company::query()->orderBy('name')->get(['id', 'name', 'code']),
            'almacenes' => Almacen::query()->orderBy('nombre')->get(['id', 'nombre', 'clave', 'company_id']),
            'categorias' => $this->categorias(),
        ];
    }

    /**
     * @return array<int, string>
     */
    private function categorias(): array
    {
        return Consumible::query()
            ->whereNotNull('categoria')
            ->distinct()
            ->orderBy('categoria')
            ->pluck('categoria')
            ->all();
    }
}
