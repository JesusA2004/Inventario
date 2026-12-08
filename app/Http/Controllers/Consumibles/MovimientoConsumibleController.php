<?php

namespace App\Http\Controllers\Consumibles;

use App\Enums\MovimientoConsumibleTipo;
use App\Http\Controllers\Controller;
use App\Models\Almacen;
use App\Models\Company;
use App\Models\Consumible;
use App\Models\Department;
use App\Models\MovimientoConsumible;
use App\Models\ResponsiblePerson;
use App\Services\Consumibles\InventarioConsumiblesService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Registro de movimientos de consumibles. A propósito no hay rutas de
 * edición ni de eliminación: el kárdex es inmutable y las correcciones se
 * hacen con un ajuste que explique el motivo.
 */
class MovimientoConsumibleController extends Controller implements HasMiddleware
{
    private const string CANTIDAD = 'decimal:0,3';

    public function __construct(private readonly InventarioConsumiblesService $inventario) {}

    public static function middleware(): array
    {
        return [
            new Middleware('permission:ver-consumibles', only: ['index']),
            new Middleware('permission:gestionar-consumibles', only: ['entrada', 'salida', 'ajuste', 'transferencia']),
        ];
    }

    public function index(Request $request): Response
    {
        $request->validate([
            'tipo' => ['nullable', new Enum(MovimientoConsumibleTipo::class)],
            'desde' => ['nullable', 'date'],
            'hasta' => ['nullable', 'date'],
        ]);

        $movimientos = MovimientoConsumible::query()
            ->with(['consumible:id,public_id,sku,nombre,unidad,company_id', 'almacen:id,nombre,clave', 'user:id,name', 'responsable:id,full_name', 'department:id,name'])
            ->when($request->string('q')->toString(), function (Builder $query, string $search) {
                $query->where(function (Builder $inner) use ($search) {
                    $inner->whereHas('consumible', fn ($consumible) => $consumible->where('sku', 'like', "%{$search}%")->orWhere('nombre', 'like', "%{$search}%"))
                        ->orWhere('referencia', 'like', "%{$search}%")
                        ->orWhere('motivo', 'like', "%{$search}%");
                });
            })
            ->when($request->string('tipo')->toString(), fn (Builder $query, string $tipo) => $query->where('tipo', $tipo))
            ->when($request->integer('almacen_id'), fn (Builder $query, int $id) => $query->where('almacen_id', $id))
            ->when($request->integer('company_id'), fn (Builder $query, int $id) => $query->whereHas('consumible', fn ($consumible) => $consumible->where('company_id', $id)))
            ->when($request->date('desde'), fn (Builder $query, $fecha) => $query->where('created_at', '>=', $fecha->startOfDay()))
            ->when($request->date('hasta'), fn (Builder $query, $fecha) => $query->where('created_at', '<=', $fecha->endOfDay()))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(40)
            ->withQueryString()
            ->through(fn (MovimientoConsumible $movimiento) => [
                ...ConsumibleController::movimientoArray($movimiento),
                'consumible' => $movimiento->consumible ? [
                    'public_id' => $movimiento->consumible->public_id,
                    'sku' => $movimiento->consumible->sku,
                    'nombre' => $movimiento->consumible->nombre,
                    'unidad_label' => $movimiento->consumible->unidadLabel(),
                ] : null,
            ]);

        return Inertia::render('consumibles/Movimientos', [
            'movimientos' => $movimientos,
            'filters' => $request->only(['q', 'tipo', 'almacen_id', 'company_id', 'desde', 'hasta']),
            'filterOptions' => [
                'tipos' => MovimientoConsumibleTipo::options(),
                'almacenes' => Almacen::query()->orderBy('nombre')->get(['id', 'nombre', 'clave', 'company_id']),
                'companies' => Company::query()->orderBy('name')->get(['id', 'name', 'code']),
            ],
        ]);
    }

    public function entrada(Request $request, Consumible $consumible): RedirectResponse
    {
        $data = $request->validate([
            'almacen_id' => ['required', 'integer', 'exists:almacenes,id'],
            'cantidad' => ['required', 'numeric', 'gt:0', 'max:99999999999', self::CANTIDAD],
            'costo_unitario' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
            'referencia' => ['nullable', 'string', 'max:100'],
            'motivo' => ['nullable', 'string', 'max:1000'],
            'clave_idempotencia' => ['nullable', 'string', 'max:100'],
        ]);

        $this->inventario->entrada(
            $consumible,
            Almacen::query()->findOrFail((int) $data['almacen_id']),
            $data['cantidad'],
            $data['costo_unitario'] ?? null,
            ['referencia' => $data['referencia'] ?? null, 'motivo' => $data['motivo'] ?? null],
            $data['clave_idempotencia'] ?? null,
        );

        return $this->ok('Entrada registrada.');
    }

    public function salida(Request $request, Consumible $consumible): RedirectResponse
    {
        $data = $request->validate([
            'almacen_id' => ['required', 'integer', 'exists:almacenes,id'],
            'cantidad' => ['required', 'numeric', 'gt:0', 'max:99999999999', self::CANTIDAD],
            'responsable_id' => ['nullable', 'integer', 'exists:responsible_people,id'],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'referencia' => ['nullable', 'string', 'max:100'],
            'motivo' => ['nullable', 'string', 'max:1000'],
            'clave_idempotencia' => ['nullable', 'string', 'max:100'],
        ]);

        if (! empty($data['responsable_id'])) {
            $responsable = ResponsiblePerson::query()->findOrFail((int) $data['responsable_id']);

            if ($responsable->company_id !== $consumible->company_id) {
                throw ValidationException::withMessages(['responsable_id' => 'El responsable no pertenece a la empresa del consumible.']);
            }
        }

        if (! empty($data['department_id'])) {
            $department = Department::query()->findOrFail((int) $data['department_id']);

            if ($department->company_id !== null && $department->company_id !== $consumible->company_id) {
                throw ValidationException::withMessages(['department_id' => 'El área no pertenece a la empresa del consumible.']);
            }
        }

        $this->inventario->salida(
            $consumible,
            Almacen::query()->findOrFail((int) $data['almacen_id']),
            $data['cantidad'],
            [
                'referencia' => $data['referencia'] ?? null,
                'motivo' => $data['motivo'] ?? null,
                'responsable_id' => $data['responsable_id'] ?? null,
                'department_id' => $data['department_id'] ?? null,
            ],
            $data['clave_idempotencia'] ?? null,
        );

        return $this->ok('Salida registrada.');
    }

    public function ajuste(Request $request, Consumible $consumible): RedirectResponse
    {
        $data = $request->validate([
            'almacen_id' => ['required', 'integer', 'exists:almacenes,id'],
            'modo' => ['required', Rule::in(['diferencia', 'conteo'])],
            'direccion' => ['required_if:modo,diferencia', 'nullable', Rule::in(['positivo', 'negativo'])],
            'cantidad' => ['required_if:modo,diferencia', 'nullable', 'numeric', 'gt:0', 'max:99999999999', self::CANTIDAD],
            'conteo' => ['required_if:modo,conteo', 'nullable', 'numeric', 'min:0', 'max:99999999999', self::CANTIDAD],
            'motivo' => ['required', 'string', 'min:5', 'max:1000'],
            'clave_idempotencia' => ['nullable', 'string', 'max:100'],
        ], [
            'motivo.required' => 'Explica el motivo del ajuste.',
            'motivo.min' => 'Explica el motivo del ajuste (mínimo 5 caracteres).',
        ]);

        $almacen = Almacen::query()->findOrFail((int) $data['almacen_id']);

        if ($data['modo'] === 'conteo') {
            $this->inventario->ajustarAConteo($consumible, $almacen, $data['conteo'], $data['motivo'], $data['clave_idempotencia'] ?? null);
        } else {
            $this->inventario->ajuste($consumible, $almacen, $data['cantidad'], $data['direccion'], $data['motivo'], $data['clave_idempotencia'] ?? null);
        }

        return $this->ok('Ajuste registrado.');
    }

    public function transferencia(Request $request, Consumible $consumible): RedirectResponse
    {
        $data = $request->validate([
            'almacen_id' => ['required', 'integer', 'exists:almacenes,id'],
            'almacen_destino_id' => ['required', 'integer', 'exists:almacenes,id', 'different:almacen_id'],
            'cantidad' => ['required', 'numeric', 'gt:0', 'max:99999999999', self::CANTIDAD],
            'referencia' => ['nullable', 'string', 'max:100'],
            'motivo' => ['nullable', 'string', 'max:1000'],
            'clave_idempotencia' => ['nullable', 'string', 'max:100'],
        ], [
            'almacen_destino_id.different' => 'El almacén destino debe ser distinto del origen.',
        ]);

        $this->inventario->transferir(
            $consumible,
            Almacen::query()->findOrFail((int) $data['almacen_id']),
            Almacen::query()->findOrFail((int) $data['almacen_destino_id']),
            $data['cantidad'],
            ['referencia' => $data['referencia'] ?? null, 'motivo' => $data['motivo'] ?? null],
            $data['clave_idempotencia'] ?? null,
        );

        return $this->ok('Transferencia registrada.');
    }

    private function ok(string $mensaje): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $mensaje]);

        return back();
    }
}
