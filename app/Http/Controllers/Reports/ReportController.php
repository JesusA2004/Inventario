<?php

namespace App\Http\Controllers\Reports;

use App\Enums\AssetStatus;
use App\Enums\AuditItemStatus;
use App\Enums\AuditStatus;
use App\Enums\DecommissionReason;
use App\Enums\LoanStatus;
use App\Enums\PartStatus;
use App\Exports\AssetsExport;
use App\Exports\AuditsExport;
use App\Exports\DecommissionedAssetsExport;
use App\Exports\LoansExport;
use App\Exports\PartsExport;
use App\Exports\Reports\ReportExport;
use App\Exports\Reports\ReportSummarySheet;
use App\Http\Controllers\Controller;
use App\Models\Asset;
use App\Models\AssetType;
use App\Models\Audit;
use App\Models\Branch;
use App\Models\Brand;
use App\Models\Company;
use App\Models\Department;
use App\Models\Loan;
use App\Models\Part;
use App\Models\ResponsiblePerson;
use App\Models\SystemSetting;
use App\Services\Pdf\PdfRenderer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ReportController extends Controller implements HasMiddleware
{
    public function __construct(private readonly PdfRenderer $pdf) {}

    private const array TITLES = [
        'inventario' => 'Inventario general',
        'bajas' => 'Activos dados de baja',
        'prestamos' => 'Préstamos',
        'piezas' => 'Piezas y refacciones',
        'auditorias' => 'Auditorías',
    ];

    public static function middleware(): array
    {
        return [
            new Middleware('permission:ver-reportes'),
        ];
    }

    public function index(Request $request): Response
    {
        return Inertia::render('reportes/Index', [
            'companies' => Company::query()->orderBy('name')->get(['id', 'name']),
            'reports' => collect(self::TITLES)->map(fn ($title, $key) => ['key' => $key, 'title' => $title])->values(),
            'inventoryFilterOptions' => [
                'branches' => Branch::query()->orderBy('name')->get(['id', 'name', 'company_id']),
                'departments' => Department::query()->orderBy('name')->get(['id', 'name', 'company_id']),
                'assetTypes' => AssetType::query()->orderBy('name')->get(['id', 'name']),
                'brands' => Brand::query()->orderBy('name')->get(['id', 'name']),
                'responsiblePeople' => ResponsiblePerson::query()->orderBy('full_name')->get(['id', 'full_name']),
                'statuses' => AssetStatus::options(),
            ],
        ]);
    }

    public function excel(string $type, Request $request): BinaryFileResponse
    {
        abort_unless(array_key_exists($type, self::TITLES), 404);

        $filename = "reporte-{$type}-".now()->format('Y-m-d').'.xlsx';

        $records = match ($type) {
            'inventario' => $this->inventoryQuery($request)->get(),
            'bajas' => $this->decommissionedQuery($request)->get(),
            'prestamos' => $this->loansQuery($request)->get(),
            'piezas' => $this->partsQuery($request)->get(),
            'auditorias' => $this->auditsQuery($request)->get(),
        };

        $dataSheet = match ($type) {
            'inventario' => new AssetsExport($records),
            'bajas' => new DecommissionedAssetsExport($records),
            'prestamos' => new LoansExport($records),
            'piezas' => new PartsExport($records),
            'auditorias' => new AuditsExport($records),
        };

        // Además de la hoja "Datos" (idéntica a la de siempre), se agrega
        // "Resumen" con los mismos KPIs/filtros/desglose que ya se ven en
        // pantalla y en el PDF, para que las tres salidas cuenten lo mismo.
        $summarySheet = new ReportSummarySheet(
            reportTitle: self::TITLES[$type],
            generatedAt: now()->translatedFormat('d \d\e F \d\e Y, H:i'),
            generatedBy: Auth::user()->name,
            filtersSummary: $this->filtersSummary($request),
            kpis: $this->pdfKpis($type, $request),
            breakdown: $this->pdfBreakdown($type, $request),
            total: $records->count(),
        );

        return Excel::download(new ReportExport($dataSheet, $summarySheet), $filename);
    }

    public function pdf(string $type, Request $request): \Illuminate\Http\Response
    {
        abort_unless(array_key_exists($type, self::TITLES), 404);

        [$view, $data, $count] = match ($type) {
            'inventario' => ['pdf.reports.inventory', ['assets' => $this->inventoryQuery($request)->get()], null],
            'bajas' => ['pdf.reports.decommissioned', ['assets' => $this->decommissionedQuery($request)->get()], null],
            'prestamos' => ['pdf.reports.loans', ['loans' => $this->loansQuery($request)->get()], null],
            'piezas' => ['pdf.reports.parts', ['parts' => $this->partsQuery($request)->get()], null],
            'auditorias' => ['pdf.reports.audits', ['audits' => $this->auditsQuery($request)->get()], null],
        };

        $records = array_values($data)[0];
        $content = view($view, $data)->render();

        $html = view('pdf.browsershot.report', [
            'title' => self::TITLES[$type],
            'systemName' => SystemSetting::current()->system_name ?: config('app.name'),
            'logo' => $this->logoDataUri(),
            'generatedAt' => now()->translatedFormat('d \d\e F \d\e Y, H:i'),
            'generatedBy' => Auth::user()->name,
            'filtersSummary' => $this->filtersSummary($request),
            'content' => $content,
            'total' => $records->count(),
            'kpis' => $this->pdfKpis($type, $request),
            'breakdown' => $this->pdfBreakdown($type, $request),
        ])->render();

        return $this->pdf->download($html, "reporte-{$type}-".now()->format('Y-m-d').'.pdf', [
            'format' => 'Letter',
            'landscape' => true,
            'margins_mm' => [12, 11, 14, 11],
            'footer' => true,
        ]);
    }

    private function logoDataUri(): ?string
    {
        $path = SystemSetting::current()->logo_path;

        if (! $path || ! Storage::disk('public')->exists($path)) {
            return null;
        }

        $mime = Storage::disk('public')->mimeType($path) ?: 'image/png';

        return 'data:'.$mime.';base64,'.base64_encode((string) Storage::disk('public')->get($path));
    }

    /**
     * Números clave (las mismas tarjetas que ya se ven en vivo en
     * /reportes) para que el PDF no sea solo una tabla: esto es lo que
     * antes faltaba al exportar.
     *
     * @return array<int, array{label: string, value: int|string}>
     */
    private function pdfKpis(string $type, Request $request): array
    {
        if ($type === 'inventario') {
            $charts = $this->inventoryCharts($request);

            return [
                ['label' => 'Total de activos', 'value' => $this->inventoryBaseQuery($request)->count()],
                ['label' => 'En inventario', 'value' => $this->inventoryBaseQuery($request)->where('assets.in_inventory', true)->count()],
                ['label' => 'Tipos distintos', 'value' => $charts['byType']->count()],
                ['label' => 'Sucursales', 'value' => $charts['byBranch']->count()],
            ];
        }

        $summary = $this->buildSummary($request);

        return match ($type) {
            'bajas' => [
                ['label' => 'Total de bajas', 'value' => $summary['bajas']['total']],
                ['label' => 'Motivos distintos', 'value' => $summary['bajas']['byReason']->count()],
            ],
            'prestamos' => [
                ['label' => 'Prestados', 'value' => $summary['prestamos']['active']],
                ['label' => 'Devueltos', 'value' => $summary['prestamos']['returned']],
                ['label' => 'Vencidos', 'value' => $summary['prestamos']['overdue']],
                ['label' => 'Por vencer (7 días)', 'value' => $summary['prestamos']['dueSoon']],
            ],
            'piezas' => [
                ['label' => 'Total', 'value' => $summary['piezas']['total']],
                ['label' => 'Funcionales', 'value' => $summary['piezas']['functional']],
                ['label' => 'Dañadas', 'value' => $summary['piezas']['damaged']],
                ['label' => 'En revisión', 'value' => $summary['piezas']['review']],
                ['label' => 'De baja', 'value' => $summary['piezas']['decommissioned']],
            ],
            'auditorias' => [
                ['label' => 'Auditorías', 'value' => $summary['auditorias']['total']],
                ['label' => 'Esperados', 'value' => $summary['auditorias']['expected']],
                ['label' => 'Encontrados', 'value' => $summary['auditorias']['found']],
                ['label' => 'Faltantes', 'value' => $summary['auditorias']['missing']],
                ['label' => '% cumplimiento', 'value' => $summary['auditorias']['compliancePercent'].'%'],
            ],
            default => [],
        };
    }

    /**
     * Desglose de barras (equivalente en HTML/CSS a las gráficas que se ven
     * en pantalla; dompdf no puede pintar los componentes Vue, así que se
     * reconstruye con divs simples) para el tipo de reporte solicitado.
     *
     * @return array{title: string, items: Collection<int, array{label: string, total: int}>}|null
     */
    private function pdfBreakdown(string $type, Request $request): ?array
    {
        return match ($type) {
            'inventario' => [
                'title' => 'Activos por estatus',
                'items' => $this->inventoryCharts($request)['byStatus']->map(fn ($row) => ['label' => $row['label'], 'total' => $row['total']]),
            ],
            'bajas' => [
                'title' => 'Bajas por motivo',
                'items' => $this->buildSummary($request)['bajas']['byReason'],
            ],
            'prestamos' => [
                'title' => 'Préstamos por estatus',
                'items' => $this->loansQuery($request)
                    ->reorder()
                    ->toBase()
                    ->select('status', DB::raw('count(*) as total'))
                    ->groupBy('status')
                    ->orderByDesc('total')
                    ->get()
                    ->map(fn ($row) => [
                        'label' => LoanStatus::tryFrom((string) $row->status)?->label() ?? (string) $row->status,
                        'total' => (int) $row->total,
                    ]),
            ],
            'piezas' => [
                'title' => 'Piezas por estatus',
                'items' => $this->partsQuery($request)
                    ->reorder()
                    ->toBase()
                    ->select('status', DB::raw('count(*) as total'))
                    ->groupBy('status')
                    ->orderByDesc('total')
                    ->get()
                    ->map(fn ($row) => [
                        'label' => PartStatus::tryFrom((string) $row->status)?->label() ?? (string) $row->status,
                        'total' => (int) $row->total,
                    ]),
            ],
            'auditorias' => [
                'title' => 'Auditorías por estatus',
                'items' => $this->auditsQuery($request)
                    ->reorder()
                    ->toBase()
                    ->select('status', DB::raw('count(*) as total'))
                    ->groupBy('status')
                    ->orderByDesc('total')
                    ->get()
                    ->map(fn ($row) => [
                        'label' => AuditStatus::tryFrom((string) $row->status)?->label() ?? (string) $row->status,
                        'total' => (int) $row->total,
                    ]),
            ],
            default => null,
        };
    }

    private function filtersSummary(Request $request): string
    {
        $parts = [];
        if ($request->filled('company_id')) {
            $parts[] = 'Empresa: '.(Company::find($request->integer('company_id'))?->name ?? '—');
        }
        if ($request->filled('from')) {
            $parts[] = 'Desde: '.$request->string('from');
        }
        if ($request->filled('to')) {
            $parts[] = 'Hasta: '.$request->string('to');
        }
        if ($request->filled('branch_id')) {
            $parts[] = 'Sucursal: '.(Branch::find($request->integer('branch_id'))?->name ?? '—');
        }
        if ($request->filled('department_id')) {
            $parts[] = 'Área: '.(Department::find($request->integer('department_id'))?->name ?? '—');
        }
        if ($request->filled('responsible_id')) {
            $parts[] = 'Responsable: '.(ResponsiblePerson::find($request->integer('responsible_id'))?->full_name ?? '—');
        }
        if ($request->filled('asset_type_id')) {
            $parts[] = 'Tipo: '.(AssetType::find($request->integer('asset_type_id'))?->name ?? '—');
        }
        if ($request->filled('brand_id')) {
            $parts[] = 'Marca: '.(Brand::find($request->integer('brand_id'))?->name ?? '—');
        }
        if ($request->filled('status')) {
            $parts[] = 'Estatus: '.(AssetStatus::tryFrom($request->string('status')->toString())?->label() ?? '—');
        }
        if ($request->filled('in_inventory')) {
            $parts[] = $request->boolean('in_inventory') ? 'Solo en inventario' : 'Solo dados de baja';
        }

        return implode(' · ', $parts);
    }

    /**
     * Filtros compartidos por la vista en tiempo real, el Excel y el PDF del
     * reporte de inventario, para garantizar que las tres salidas reflejen
     * exactamente el mismo conjunto de datos. Las columnas van calificadas
     * con "assets." porque branches/departments también tienen company_id,
     * y los métodos que agregan (groupBy + join) generarían una columna
     * ambigua si no se calificaran aquí.
     *
     * @return Builder<Asset>
     */
    private function inventoryBaseQuery(Request $request): Builder
    {
        return Asset::query()
            ->when($request->integer('company_id'), fn ($q, $v) => $q->where('assets.company_id', $v))
            ->when($request->integer('branch_id'), fn ($q, $v) => $q->where('assets.branch_id', $v))
            ->when($request->integer('department_id'), fn ($q, $v) => $q->where('assets.department_id', $v))
            ->when($request->integer('responsible_id'), fn ($q, $v) => $q->where('assets.current_responsible_id', $v))
            ->when($request->integer('asset_type_id'), fn ($q, $v) => $q->where('assets.asset_type_id', $v))
            ->when($request->integer('brand_id'), fn ($q, $v) => $q->where('assets.brand_id', $v))
            ->when($request->string('status')->toString(), fn ($q, $v) => $q->where('assets.status', $v))
            ->when($request->filled('in_inventory'), fn ($q) => $q->where('assets.in_inventory', $request->boolean('in_inventory')))
            ->when($request->date('from'), fn ($q, $v) => $q->whereDate('assets.acquired_at', '>=', $v))
            ->when($request->date('to'), fn ($q, $v) => $q->whereDate('assets.acquired_at', '<=', $v));
    }

    /**
     * @return Builder<Asset>
     */
    private function inventoryQuery(Request $request): Builder
    {
        return $this->inventoryBaseQuery($request)
            ->with(['company', 'branch', 'department', 'brand', 'assetType', 'currentResponsible'])
            ->orderBy('internal_code');
    }

    /**
     * Datos en vivo para el panel de "Inventario en tiempo real": el mismo
     * conjunto filtrado que consumen excel()/pdf(), agregado para las
     * gráficas y con una muestra de filas para la vista previa.
     */
    public function inventoryData(Request $request): JsonResponse
    {
        $rows = $this->inventoryBaseQuery($request)
            ->with(['company:id,name', 'branch:id,name', 'department:id,name', 'brand:id,name', 'assetType:id,name', 'currentResponsible:id,full_name'])
            ->orderBy('internal_code')
            ->limit(30)
            ->get()
            ->map(function (Asset $asset): array {
                return [
                    'id' => $asset->id,
                    'public_id' => $asset->public_id,
                    'internal_code' => $asset->internal_code,
                    'name' => $asset->name,
                    'company' => $asset->company?->name,
                    'branch' => $asset->branch?->name,
                    'department' => $asset->department?->name,
                    'brand' => $asset->brand?->name,
                    'asset_type' => $asset->assetType?->name,
                    'responsible' => $asset->currentResponsible?->full_name,
                    'status' => ['label' => $asset->status->label(), 'color' => $asset->status->color()],
                    'in_inventory' => $asset->in_inventory,
                ];
            });

        return response()->json([
            'total' => $this->inventoryBaseQuery($request)->count(),
            'inInventory' => $this->inventoryBaseQuery($request)->where('assets.in_inventory', true)->count(),
            'rows' => $rows,
            ...$this->inventoryCharts($request),
        ]);
    }

    /**
     * byBranch/byType/byCompany son filas planas (stdClass) de una consulta
     * de agregados vía ->toBase(): solo traen name/total, no un modelo
     * completo.
     *
     * @return array{
     *     byStatus: Collection<int, array{label: string, color: string, total: int}>,
     *     byBranch: Collection<int, \stdClass>,
     *     byType: Collection<int, \stdClass>,
     *     byCompany: Collection<int, \stdClass>,
     * }
     */
    private function inventoryCharts(Request $request): array
    {
        // ->toBase(): estas consultas solo agregan (COUNT + GROUP BY), no
        // hidratan activos completos; sin esto Eloquent intenta tratar cada
        // fila como un Asset real, cuando en realidad solo trae la(s)
        // columna(s) de agrupación + el total.
        $byStatus = $this->inventoryBaseQuery($request)
            ->toBase()
            ->select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->get()
            ->map(function ($row): array {
                $status = AssetStatus::tryFrom((string) $row->status);

                return ['label' => $status?->label() ?? (string) $row->status, 'color' => $status?->color() ?? 'gray', 'total' => (int) $row->total];
            });

        $byBranch = $this->inventoryBaseQuery($request)
            ->join('branches', 'branches.id', '=', 'assets.branch_id')
            ->toBase()
            ->select('branches.name', DB::raw('count(*) as total'))
            ->groupBy('branches.name')
            ->orderByDesc('total')
            ->limit(8)
            ->get();

        $byType = $this->inventoryBaseQuery($request)
            ->join('asset_types', 'asset_types.id', '=', 'assets.asset_type_id')
            ->toBase()
            ->select('asset_types.name', DB::raw('count(*) as total'))
            ->groupBy('asset_types.name')
            ->orderByDesc('total')
            ->limit(8)
            ->get();

        $byCompany = $this->inventoryBaseQuery($request)
            ->join('companies', 'companies.id', '=', 'assets.company_id')
            ->toBase()
            ->select('companies.name', DB::raw('count(*) as total'))
            ->groupBy('companies.name')
            ->orderByDesc('total')
            ->limit(8)
            ->get();

        return compact('byStatus', 'byBranch', 'byType', 'byCompany');
    }

    /**
     * KPIs en vivo para las tarjetas de bajas/préstamos/piezas/auditorías:
     * mismos filtros (empresa + rango de fechas) que sus Excel/PDF.
     */
    public function summary(Request $request): JsonResponse
    {
        return response()->json($this->buildSummary($request));
    }

    /**
     * @return array{bajas: array<string, mixed>, prestamos: array<string, mixed>, piezas: array<string, mixed>, auditorias: array<string, mixed>}
     */
    private function buildSummary(Request $request): array
    {
        $bajas = [
            'total' => $this->decommissionedQuery($request)->count(),
            // reorder() es necesario porque decommissionedQuery() ya trae un
            // orderByDesc('decommissioned_at') propio de su uso como listado;
            // al agregar con groupBy() esa columna deja de ser válida en el
            // ORDER BY bajo sql_mode=only_full_group_by (MySQL estricto).
            'byReason' => $this->decommissionedQuery($request)
                ->reorder()
                ->select('decommission_reason', DB::raw('count(*) as total'))
                ->groupBy('decommission_reason')
                ->orderByDesc('total')
                ->get()
                ->map(fn ($row) => [
                    'label' => DecommissionReason::tryFrom((string) $row->decommission_reason)?->label() ?? 'Sin motivo',
                    'total' => (int) $row->getAttribute('total'),
                ]),
            'byCompany' => $this->decommissionedQuery($request)
                ->reorder()
                ->join('companies', 'companies.id', '=', 'assets.company_id')
                ->select('companies.name', DB::raw('count(*) as total'))
                ->groupBy('companies.name')
                ->orderByDesc('total')
                ->get(),
        ];

        $prestamos = [
            'active' => $this->loansQuery($request)->where('status', LoanStatus::Prestado)->count(),
            'returned' => $this->loansQuery($request)->where('status', LoanStatus::Devuelto)->count(),
            'overdue' => $this->loansQuery($request)->where('status', LoanStatus::Prestado)->where('expected_return_date', '<', now())->count(),
            'dueSoon' => $this->loansQuery($request)->where('status', LoanStatus::Prestado)->whereBetween('expected_return_date', [now(), now()->addDays(7)])->count(),
        ];

        $piezas = [
            'total' => $this->partsQuery($request)->count(),
            'functional' => $this->partsQuery($request)->where('status', PartStatus::Funcional)->count(),
            'damaged' => $this->partsQuery($request)->where('status', PartStatus::Danado)->count(),
            'review' => $this->partsQuery($request)->where('status', PartStatus::ParaRevision)->count(),
            'decommissioned' => $this->partsQuery($request)->where('status', PartStatus::Baja)->count(),
        ];

        $auditItemsBase = fn () => DB::table('audit_items')
            ->join('audits', 'audits.id', '=', 'audit_items.audit_id')
            ->when($request->integer('company_id'), fn ($q, $v) => $q->where('audits.company_id', $v))
            ->when($request->date('from'), fn ($q, $v) => $q->whereDate('audits.started_at', '>=', $v))
            ->when($request->date('to'), fn ($q, $v) => $q->whereDate('audits.started_at', '<=', $v));

        $expected = $auditItemsBase()->count();
        $found = $auditItemsBase()->where('audit_items.status', AuditItemStatus::Encontrado->value)->count();
        $missing = $auditItemsBase()->where('audit_items.status', AuditItemStatus::NoEncontrado->value)->count();
        $differences = $auditItemsBase()->whereIn('audit_items.status', [
            AuditItemStatus::UbicacionIncorrecta->value,
            AuditItemStatus::ResponsableIncorrecto->value,
            AuditItemStatus::RequiereRevision->value,
            AuditItemStatus::Danado->value,
        ])->count();

        $auditorias = [
            'total' => $this->auditsQuery($request)->count(),
            'expected' => $expected,
            'found' => $found,
            'missing' => $missing,
            'differences' => $differences,
            'compliancePercent' => $expected > 0 ? (int) round(($found / $expected) * 100) : 0,
        ];

        return compact('bajas', 'prestamos', 'piezas', 'auditorias');
    }

    /**
     * @return Builder<Asset>
     */
    private function decommissionedQuery(Request $request): Builder
    {
        return Asset::query()
            ->with(['company', 'branch'])
            ->where('in_inventory', false)
            ->when($request->integer('company_id'), fn ($q, $v) => $q->where('company_id', $v))
            ->when($request->date('from'), fn ($q, $v) => $q->whereDate('decommissioned_at', '>=', $v))
            ->when($request->date('to'), fn ($q, $v) => $q->whereDate('decommissioned_at', '<=', $v))
            ->orderByDesc('decommissioned_at');
    }

    /**
     * @return Builder<Loan>
     */
    private function loansQuery(Request $request): Builder
    {
        return Loan::query()
            ->with(['asset', 'company', 'assignedTo', 'deliveredBy', 'receivedBy'])
            ->when($request->integer('company_id'), fn ($q, $v) => $q->where('company_id', $v))
            ->when($request->date('from'), fn ($q, $v) => $q->whereDate('loan_date', '>=', $v))
            ->when($request->date('to'), fn ($q, $v) => $q->whereDate('loan_date', '<=', $v))
            ->orderByDesc('loan_date');
    }

    /**
     * @return Builder<Part>
     */
    private function partsQuery(Request $request): Builder
    {
        return Part::query()
            ->with(['company', 'brand', 'relatedAsset'])
            ->when($request->integer('company_id'), fn ($q, $v) => $q->where('company_id', $v))
            ->orderBy('internal_code');
    }

    /**
     * @return Builder<Audit>
     */
    private function auditsQuery(Request $request): Builder
    {
        return Audit::query()
            ->with(['company', 'branch', 'items'])
            ->when($request->integer('company_id'), fn ($q, $v) => $q->where('company_id', $v))
            ->when($request->date('from'), fn ($q, $v) => $q->whereDate('started_at', '>=', $v))
            ->when($request->date('to'), fn ($q, $v) => $q->whereDate('started_at', '<=', $v))
            ->orderByDesc('started_at');
    }
}
