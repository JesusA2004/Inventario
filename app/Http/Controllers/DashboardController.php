<?php

namespace App\Http\Controllers;

use App\Enums\AssetStatus;
use App\Enums\LoanStatus;
use App\Enums\PartStatus;
use App\Enums\RondaEstado;
use App\Http\Resources\AssetMovementResource;
use App\Models\Asset;
use App\Models\AssetMovement;
use App\Models\Loan;
use App\Models\Mantenimiento;
use App\Models\Part;
use App\Models\Ronda;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Inicio: pocos números grandes y la actividad reciente. Las gráficas
     * detalladas viven en Reportes (y en el endpoint de datos).
     */
    public function index(Request $request): Response
    {
        [$companyId, $branchId] = $this->parseFilters($request);

        /** @var User $user */
        $user = $request->user();

        $inventory = Asset::query()
            ->where('in_inventory', true)
            ->when($companyId, fn ($query) => $query->where('company_id', $companyId))
            ->when($branchId, fn ($query) => $query->where('branch_id', $branchId));

        $canSeeRondas = $user->can('ver-rondas');

        return Inertia::render('Dashboard', [
            'stats' => $this->stats($companyId, $branchId),
            'overview' => [
                'assets' => (clone $inventory)->count(),
                'unassigned' => (clone $inventory)->whereNull('current_responsible_id')->count(),
                'inReview' => (clone $inventory)->where('status', AssetStatus::EnRevision)->count(),
                'maintenanceOpen' => $user->can('ver-mantenimientos')
                    ? Mantenimiento::query()
                        ->abiertos()
                        ->when($companyId || $branchId, fn ($query) => $query->whereHas('asset', fn ($asset) => $asset
                            ->when($companyId, fn ($inner) => $inner->where('company_id', $companyId))
                            ->when($branchId, fn ($inner) => $inner->where('branch_id', $branchId))))
                        ->count()
                    : null,
                'pendingRondas' => $canSeeRondas
                    ? Ronda::query()->visiblesPara($user)->abiertas()->count()
                    : null,
                'myRondasToday' => $canSeeRondas
                    ? Ronda::query()
                        ->where('responsable_id', $user->id)
                        ->abiertas()
                        ->where(fn ($query) => $query
                            ->whereDate('programada_para', today()->toDateString())
                            ->orWhere('estado', RondaEstado::EnCurso->value))
                        ->count()
                    : null,
            ],
            'recent' => $user->can('ver-activos')
                ? AssetMovement::query()
                    ->with(['asset:id,public_id,internal_code,name', 'user:id,name'])
                    ->latest()
                    ->limit(6)
                    ->get()
                    ->map(fn (AssetMovement $movement) => (new AssetMovementResource($movement))->resolve())
                    ->values()
                : [],
        ]);
    }

    /**
     * Mismos datos que index(), en JSON, para refrescar el dashboard en
     * tiempo real (debounced) sin recargar la página al cambiar filtros.
     */
    public function data(Request $request): JsonResponse
    {
        [$companyId, $branchId, $months] = $this->parseFilters($request);

        return response()->json($this->buildData($companyId, $branchId, $months));
    }

    /**
     * @return array{0: ?int, 1: ?int, 2: int}
     */
    private function parseFilters(Request $request): array
    {
        return [
            $request->integer('company_id') ?: null,
            $request->integer('branch_id') ?: null,
            max(3, min(24, $request->integer('months', 6))),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildData(?int $companyId, ?int $branchId, int $months): array
    {
        $baseQuery = Asset::query()
            ->when($companyId, fn ($query) => $query->where('assets.company_id', $companyId))
            ->when($branchId, fn ($query) => $query->where('assets.branch_id', $branchId));

        $stats = $this->stats($companyId, $branchId);

        // ->toBase() antes de un ->select() con columnas agregadas (COUNT):
        // sin esto, Eloquent sigue intentando hidratar cada fila como un
        // modelo completo (Asset/Loan/Part), cuando en realidad solo trae
        // una columna de agrupación + el total. ->toBase() conserva todos los
        // where/join/when ya aplicados pero devuelve filas planas (stdClass),
        // que es lo que estas consultas de agregados realmente son.
        $byCompany = (clone $baseQuery)
            ->join('companies', 'companies.id', '=', 'assets.company_id')
            ->toBase()
            ->select('companies.name', DB::raw('count(*) as total'))
            ->groupBy('companies.name')
            ->orderByDesc('total')
            ->get();

        $byType = (clone $baseQuery)
            ->join('asset_types', 'asset_types.id', '=', 'assets.asset_type_id')
            ->toBase()
            ->select('asset_types.name', DB::raw('count(*) as total'))
            ->groupBy('asset_types.name')
            ->orderByDesc('total')
            ->limit(8)
            ->get();

        $byStatus = (clone $baseQuery)
            ->toBase()
            ->select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->get()
            ->map(function ($row) {
                $status = AssetStatus::tryFrom((string) $row->status);

                return [
                    'label' => $status?->label() ?? $row->status,
                    'color' => $status?->color() ?? 'gray',
                    'total' => $row->total,
                ];
            });

        $byBranch = (clone $baseQuery)
            ->join('branches', 'branches.id', '=', 'assets.branch_id')
            ->toBase()
            ->select('branches.name', DB::raw('count(*) as total'))
            ->groupBy('branches.name')
            ->orderByDesc('total')
            ->limit(8)
            ->get();

        $byDepartment = (clone $baseQuery)
            ->join('departments', 'departments.id', '=', 'assets.department_id')
            ->toBase()
            ->select('departments.name', DB::raw('count(*) as total'))
            ->groupBy('departments.name')
            ->orderByDesc('total')
            ->limit(8)
            ->get();

        $byLoanStatus = Loan::query()
            ->when($companyId, fn ($query) => $query->where('company_id', $companyId))
            ->when($branchId, fn ($query) => $query->whereHas('asset', fn ($asset) => $asset->where('branch_id', $branchId)))
            ->toBase()
            ->select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->get()
            ->map(function ($row) {
                $status = LoanStatus::tryFrom((string) $row->status);

                return ['label' => $status?->label() ?? (string) $row->status, 'color' => $status?->color() ?? 'gray', 'total' => $row->total];
            });

        $byPartStatus = Part::query()
            ->when($companyId, fn ($query) => $query->where('company_id', $companyId))
            ->when($branchId, fn ($query) => $query->where('branch_id', $branchId))
            ->toBase()
            ->select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->get()
            ->map(function ($row) {
                $status = PartStatus::tryFrom((string) $row->status);

                return ['label' => $status?->label() ?? (string) $row->status, 'color' => $status?->color() ?? 'gray', 'total' => $row->total];
            });

        $byResponsible = (clone $baseQuery)
            ->join('responsible_people', 'responsible_people.id', '=', 'assets.current_responsible_id')
            ->toBase()
            ->select('responsible_people.full_name', DB::raw('count(*) as total'))
            ->groupBy('responsible_people.full_name')
            ->orderByDesc('total')
            ->limit(8)
            ->get();

        return [
            'stats' => $stats,
            'charts' => [
                'byCompany' => $byCompany,
                'byType' => $byType,
                'byStatus' => $byStatus,
                'byBranch' => $byBranch,
                'byDepartment' => $byDepartment,
                'byLoanStatus' => $byLoanStatus,
                'byPartStatus' => $byPartStatus,
                'byResponsible' => $byResponsible,
                'monthly' => $this->monthlySeries($companyId, $branchId, $months),
            ],
        ];
    }

    /**
     * @return array<string, int>
     */
    private function stats(?int $companyId, ?int $branchId): array
    {
        $baseQuery = Asset::query()
            ->when($companyId, fn ($query) => $query->where('assets.company_id', $companyId))
            ->when($branchId, fn ($query) => $query->where('assets.branch_id', $branchId));

        return [
            'total' => (clone $baseQuery)->count(),
            'inInventory' => (clone $baseQuery)->where('in_inventory', true)->count(),
            'decommissioned' => (clone $baseQuery)->where('in_inventory', false)->count(),
            'damaged' => (clone $baseQuery)->where('status', AssetStatus::Danado)->count(),
            'inReview' => (clone $baseQuery)->where('status', AssetStatus::EnRevision)->count(),
            'activeLoans' => Loan::query()
                ->where('status', LoanStatus::Prestado)
                ->when($companyId, fn ($query) => $query->where('company_id', $companyId))
                ->when($branchId, fn ($query) => $query->whereHas('asset', fn ($asset) => $asset->where('branch_id', $branchId)))
                ->count(),
            'overdueLoans' => Loan::query()
                ->where('status', LoanStatus::Prestado)
                ->where('expected_return_date', '<', now())
                ->when($companyId, fn ($query) => $query->where('company_id', $companyId))
                ->when($branchId, fn ($query) => $query->whereHas('asset', fn ($asset) => $asset->where('branch_id', $branchId)))
                ->count(),
            'availableParts' => Part::query()
                ->where('in_inventory', true)
                ->where('status', PartStatus::Funcional)
                ->when($companyId, fn ($query) => $query->where('company_id', $companyId))
                ->when($branchId, fn ($query) => $query->where('branch_id', $branchId))
                ->count(),
        ];
    }

    /**
     * @return array<int, array{month: string, altas: int, bajas: int}>
     */
    private function monthlySeries(?int $companyId, ?int $branchId, int $months): array
    {
        $start = Carbon::now()->startOfMonth()->subMonths($months - 1);

        $altas = Asset::query()
            ->when($companyId, fn ($query) => $query->where('company_id', $companyId))
            ->when($branchId, fn ($query) => $query->where('branch_id', $branchId))
            ->where('acquired_at', '>=', $start)
            ->pluck('acquired_at')
            ->countBy(fn ($date) => Carbon::parse($date)->format('Y-m'));

        $bajas = Asset::query()
            ->when($companyId, fn ($query) => $query->where('company_id', $companyId))
            ->when($branchId, fn ($query) => $query->where('branch_id', $branchId))
            ->whereNotNull('decommissioned_at')
            ->where('decommissioned_at', '>=', $start)
            ->pluck('decommissioned_at')
            ->countBy(fn ($date) => Carbon::parse($date)->format('Y-m'));

        $series = [];
        for ($i = 0; $i < $months; $i++) {
            $date = (clone $start)->addMonths($i);
            $key = $date->format('Y-m');

            $series[] = [
                'month' => Carbon::createFromFormat('Y-m', $key)->translatedFormat('M Y'),
                'altas' => (int) ($altas[$key] ?? 0),
                'bajas' => (int) ($bajas[$key] ?? 0),
            ];
        }

        return $series;
    }
}
