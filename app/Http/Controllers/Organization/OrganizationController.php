<?php

namespace App\Http\Controllers\Organization;

use App\Enums\AssetStatus;
use App\Http\Controllers\Controller;
use App\Models\Asset;
use App\Models\Branch;
use App\Models\Company;
use App\Models\Department;
use App\Models\Integracion\IntegracionSincronizacion;
use App\Models\ResponsiblePerson;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Consulta de la estructura que llega desde People: empresas, sucursales,
 * áreas y personas. Es de solo lectura; los cambios se hacen en People y
 * entran por la sincronización.
 */
class OrganizationController extends Controller implements HasMiddleware
{
    public const TABS = ['empresas', 'sucursales', 'areas', 'personas'];

    private const PER_PAGE = 25;

    public static function middleware(): array
    {
        return [
            new Middleware('permission:ver-catalogos'),
        ];
    }

    public function index(Request $request): Response
    {
        $tab = in_array($request->query('tab'), self::TABS, true) ? (string) $request->query('tab') : 'empresas';
        $search = trim($request->string('q')->toString());

        $items = match ($tab) {
            'sucursales' => $this->branches($search),
            'areas' => $this->departments($search),
            'personas' => $this->people($search),
            default => $this->companies($search),
        };

        $lastSync = IntegracionSincronizacion::query()
            ->whereIn('estado', ['exitosa', 'con_avisos'])
            ->whereNotNull('terminada_en')
            ->latest('terminada_en')
            ->value('terminada_en');

        return Inertia::render('organizacion/Index', [
            'tab' => $tab,
            'filters' => ['q' => $search],
            'counts' => [
                'empresas' => Company::query()->count(),
                'sucursales' => Branch::query()->count(),
                'areas' => Department::query()->count(),
                'personas' => ResponsiblePerson::query()->where('active', true)->count(),
            ],
            'items' => $items,
            'lastSync' => $lastSync?->toIso8601String(),
        ]);
    }

    /**
     * Activos que hoy están a cargo de la persona (se abre en un panel
     * lateral desde la pestaña Personas).
     */
    public function personAssets(ResponsiblePerson $responsable): JsonResponse
    {
        $assets = $responsable->assetsInCharge()
            ->with(['assetType:id,name', 'latestPhoto'])
            ->orderBy('internal_code')
            ->get(['id', 'public_id', 'internal_code', 'name', 'asset_type_id', 'status'])
            ->map(fn (Asset $asset) => [
                'public_id' => $asset->public_id,
                'code' => $asset->internal_code,
                'name' => $asset->name,
                'type' => $asset->assetType?->name,
                'status' => ['label' => $asset->status->label(), 'color' => $asset->status->color()],
                'photo_url' => $asset->latestPhoto ? Storage::url($asset->latestPhoto->path) : null,
            ]);

        return response()->json(['assets' => $assets]);
    }

    /**
     * Solo cuenta equipo vigente: los dados de baja no "pertenecen" ya a
     * ninguna empresa o sucursal para efectos de consulta.
     *
     * @return array<string, \Closure(Builder<Asset>): void>
     */
    private function liveAssets(): array
    {
        return ['assets' => function (Builder $query): void {
            $query->where('status', '!=', AssetStatus::Baja->value);
        }];
    }

    /**
     * @return array<string, mixed>
     */
    private function companies(string $search): array
    {
        return Company::query()
            ->withCount(['branches', ...$this->liveAssets()])
            ->when($search, fn (Builder $query) => $query->where(function (Builder $inner) use ($search) {
                $inner->where('name', 'like', "%{$search}%")
                    ->orWhere('legal_name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%");
            }))
            ->orderByDesc('active')
            ->orderBy('name')
            ->paginate(self::PER_PAGE)
            ->withQueryString()
            ->through(fn (Company $company) => [
                'id' => $company->id,
                'name' => $company->name,
                'code' => $company->code,
                'color' => $company->color,
                'logo_url' => $company->logo_path ? Storage::url($company->logo_path) : null,
                'active' => $company->active,
                'branches_count' => $company->branches_count,
                'assets_count' => $company->assets_count,
            ])
            ->toArray();
    }

    /**
     * @return array<string, mixed>
     */
    private function branches(string $search): array
    {
        return Branch::query()
            ->with('company:id,name')
            ->withCount($this->liveAssets())
            ->when($search, fn (Builder $query) => $query->where(function (Builder $inner) use ($search) {
                $inner->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('city', 'like', "%{$search}%")
                    ->orWhereHas('company', fn (Builder $company) => $company->where('name', 'like', "%{$search}%"));
            }))
            ->orderByDesc('active')
            ->orderBy('name')
            ->paginate(self::PER_PAGE)
            ->withQueryString()
            ->through(fn (Branch $branch) => [
                'id' => $branch->id,
                'name' => $branch->name,
                'city' => $branch->city,
                'company' => $branch->company?->name,
                'active' => $branch->active,
                'assets_count' => $branch->assets_count,
            ])
            ->toArray();
    }

    /**
     * @return array<string, mixed>
     */
    private function departments(string $search): array
    {
        return Department::query()
            ->with('company:id,name')
            ->withCount(['responsiblePeople' => fn (Builder $query) => $query->where('active', true)])
            ->when($search, fn (Builder $query) => $query->where(function (Builder $inner) use ($search) {
                $inner->where('name', 'like', "%{$search}%")
                    ->orWhereHas('company', fn (Builder $company) => $company->where('name', 'like', "%{$search}%"));
            }))
            ->orderByDesc('active')
            ->orderBy('name')
            ->paginate(self::PER_PAGE)
            ->withQueryString()
            ->through(fn (Department $department) => [
                'id' => $department->id,
                'name' => $department->name,
                'company' => $department->company?->name,
                'active' => $department->active,
                'people_count' => $department->responsible_people_count,
            ])
            ->toArray();
    }

    /**
     * @return array<string, mixed>
     */
    private function people(string $search): array
    {
        return ResponsiblePerson::query()
            ->with(['company:id,name', 'branch:id,name', 'department:id,name'])
            ->withCount('assetsInCharge')
            ->when($search, fn (Builder $query) => $query->where(function (Builder $inner) use ($search) {
                $inner->where('full_name', 'like', "%{$search}%")
                    ->orWhere('numero_empleado', 'like', "%{$search}%")
                    ->orWhere('position', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            }))
            ->orderByDesc('active')
            ->orderBy('full_name')
            ->paginate(self::PER_PAGE)
            ->withQueryString()
            ->through(fn (ResponsiblePerson $person) => [
                'id' => $person->id,
                'name' => $person->full_name,
                'employee_number' => $person->numero_empleado,
                'position' => $person->position,
                'company' => $person->company?->name,
                'branch' => $person->branch?->name,
                'department' => $person->department?->name,
                'active' => $person->active,
                'assets_count' => $person->assets_in_charge_count,
            ])
            ->toArray();
    }
}
