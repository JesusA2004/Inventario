<?php

namespace App\Http\Controllers\Mantenimiento;

use App\Http\Controllers\Controller;
use App\Http\Requests\Mantenimiento\ProveedorRequest;
use App\Models\Proveedor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

/**
 * Catálogo ligero de proveedores, usado por el alta de activos (datos de
 * compra) y por mantenimientos. Se consume vía JSON desde combobox con
 * creación rápida.
 */
class ProveedorController extends Controller implements HasMiddleware
{
    private const string PUEDE_USAR = 'permission:ver-activos|crear-activos|editar-activos|ver-mantenimientos|gestionar-mantenimientos';

    private const string PUEDE_CREAR = 'permission:crear-activos|editar-activos|gestionar-mantenimientos|gestionar-consumibles';

    public static function middleware(): array
    {
        return [
            new Middleware(self::PUEDE_USAR, only: ['search']),
            new Middleware(self::PUEDE_CREAR, only: ['store']),
        ];
    }

    public function search(Request $request): JsonResponse
    {
        $search = $request->string('q')->toString();

        $proveedores = Proveedor::query()
            ->activo()
            ->when($search, fn ($query) => $query->where(fn ($inner) => $inner
                ->where('nombre', 'like', "%{$search}%")
                ->orWhere('rfc', 'like', "%{$search}%")))
            ->orderBy('nombre')
            ->limit(50)
            ->get(['id', 'nombre', 'rfc']);

        return response()->json($proveedores);
    }

    public function store(ProveedorRequest $request): JsonResponse
    {
        $proveedor = Proveedor::create([...$request->validated(), 'activo' => true]);

        return response()->json($proveedor->only(['id', 'nombre', 'rfc']), 201);
    }
}
