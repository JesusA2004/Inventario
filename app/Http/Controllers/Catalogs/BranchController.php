<?php

namespace App\Http\Controllers\Catalogs;

use App\Http\Controllers\Controller;
use App\Http\Requests\Catalogs\BranchRequest;
use App\Models\Branch;
use App\Services\Organization\OwnRecordGuard;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Inertia\Inertia;

class BranchController extends Controller implements HasMiddleware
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
            'tab' => 'sucursales',
            'q' => $request->string('q')->toString(),
        ]));
    }

    public function store(BranchRequest $request): RedirectResponse|JsonResponse
    {
        $branch = Branch::create($request->validated());

        if ($request->wantsJson()) {
            return response()->json($branch);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Sucursal creada correctamente.']);

        return back();
    }

    public function update(BranchRequest $request, Branch $branch): RedirectResponse
    {
        OwnRecordGuard::ensureOwn($branch);
        OwnRecordGuard::ensureCompanyUnchangedWhileInUse($branch, $request->validated('company_id'));

        $branch->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Sucursal actualizada correctamente.']);

        return back();
    }

    public function destroy(Branch $branch): RedirectResponse
    {
        OwnRecordGuard::ensureOwn($branch);
        OwnRecordGuard::ensureDeletable($branch);

        $branch->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Sucursal eliminada.']);

        return back();
    }
}
