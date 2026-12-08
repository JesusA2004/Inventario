<?php

namespace App\Http\Controllers\Consumibles;

use App\Http\Controllers\Controller;
use App\Http\Requests\Consumibles\AlmacenRequest;
use App\Models\Almacen;
use App\Models\Branch;
use App\Models\Company;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Inertia\Inertia;
use Inertia\Response;

class AlmacenController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:ver-consumibles', only: ['index']),
            new Middleware('permission:gestionar-consumibles', only: ['store', 'update']),
        ];
    }

    public function index(Request $request): Response
    {
        $almacenes = Almacen::query()
            ->with(['company:id,name,code', 'branch:id,name'])
            ->withCount(['existencias as productos_con_existencia' => fn ($query) => $query->where('cantidad', '>', 0)])
            ->when($request->integer('company_id'), fn ($query, $id) => $query->where('company_id', $id))
            ->orderBy('nombre')
            ->get()
            ->map(fn (Almacen $almacen) => [
                'id' => $almacen->id,
                'company_id' => $almacen->company_id,
                'branch_id' => $almacen->branch_id,
                'nombre' => $almacen->nombre,
                'clave' => $almacen->clave,
                'ubicacion' => $almacen->ubicacion,
                'activo' => $almacen->activo,
                'company' => $almacen->company ? ['id' => $almacen->company->id, 'name' => $almacen->company->name] : null,
                'branch' => $almacen->branch ? ['id' => $almacen->branch->id, 'name' => $almacen->branch->name] : null,
                'productos_con_existencia' => (int) $almacen->getAttribute('productos_con_existencia'),
            ]);

        return Inertia::render('consumibles/Almacenes', [
            'almacenes' => $almacenes,
            'filters' => $request->only(['company_id']),
            'formOptions' => [
                'companies' => Company::query()->active()->orderBy('name')->get(['id', 'name', 'code']),
                'branches' => Branch::query()->active()->orderBy('name')->get(['id', 'name', 'company_id']),
            ],
        ]);
    }

    public function store(AlmacenRequest $request): RedirectResponse
    {
        $almacen = Almacen::create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => "Almacén {$almacen->nombre} creado."]);

        return back();
    }

    public function update(AlmacenRequest $request, Almacen $almacen): RedirectResponse
    {
        $almacen->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Almacén actualizado.']);

        return back();
    }
}
