<?php

namespace App\Http\Controllers\Catalogs;

use App\Http\Controllers\Controller;
use App\Http\Requests\Catalogs\DepartmentRequest;
use App\Models\Department;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Inertia\Inertia;

class DepartmentController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:ver-catalogos', only: ['index']),
            new Middleware('permission:gestionar-catalogos', except: ['index']),
        ];
    }

    /**
     * El listado se consulta ahora en Organización (los datos vienen de
     * People); esta URL se conserva solo para no romper enlaces guardados.
     */
    public function index(Request $request): RedirectResponse
    {
        return to_route('organization.index', array_filter([
            'tab' => 'areas',
            'q' => $request->string('q')->toString(),
        ]));
    }

    public function store(DepartmentRequest $request): RedirectResponse|JsonResponse
    {
        $department = Department::create($request->validated());

        if ($request->wantsJson()) {
            return response()->json($department);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Área creada correctamente.']);

        return back();
    }

    public function update(DepartmentRequest $request, Department $department): RedirectResponse
    {
        $department->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Área actualizada correctamente.']);

        return back();
    }

    public function destroy(Department $department): RedirectResponse
    {
        if ($department->assets()->exists() || $department->responsiblePeople()->exists()) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => 'No se puede eliminar: tiene activos o responsables relacionados. Desactívala en su lugar.',
            ]);

            return back();
        }

        $department->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Área eliminada.']);

        return back();
    }
}
