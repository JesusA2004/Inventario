<?php

namespace App\Http\Controllers\Labels;

use App\Http\Controllers\Controller;
use App\Http\Resources\AssetResource;
use App\Models\Asset;
use App\Models\Branch;
use App\Models\Company;
use App\Models\Department;
use App\Models\PlantillaEtiqueta;
use App\Services\AssetLabelPdfService;
use App\Services\Labels\LabelPrintService;
use App\Services\Labels\LabelTemplateService;
use App\Services\LabelSizeResolver;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Inertia\Inertia;
use Inertia\Response;

class LabelCenterController extends Controller implements HasMiddleware
{
    /**
     * Mismo criterio que AssetController::MAX_BULK_SELECTION: si el filtro
     * actual (o la selección de IDs) supera esto, se rechaza con un mensaje
     * explícito en vez de truncar el PDF en silencio.
     */
    private const int MAX_BULK_SELECTION = 1000;

    public function __construct(
        private readonly AssetLabelPdfService $labelPdfService,
        private readonly LabelSizeResolver $sizeResolver,
        private readonly LabelTemplateService $templates,
        private readonly LabelPrintService $print,
    ) {}

    public static function middleware(): array
    {
        return [
            new Middleware('permission:ver-activos'),
        ];
    }

    /**
     * Centro de impresión: selección de activos, plantilla, posición inicial
     * y copias. `?activos=<public_id>,…` llega preseleccionado (p. ej. desde
     * la ficha de un activo).
     */
    public function index(Request $request): Response
    {
        $present = fn (Asset $asset): array => (new AssetResource($asset))->resolve() + [
            'label_data' => $this->templates->assetData($asset),
        ];

        $assets = $this->filteredQuery($request)
            ->with(LabelPrintService::RELATIONS)
            ->orderByDesc('created_at')
            ->paginate(24)
            ->withQueryString()
            ->through($present);

        $preselected = [];
        $ids = $this->print->publicIds($request->query('activos'));
        if ($ids !== []) {
            $preselected = Asset::query()
                ->whereIn('public_id', array_slice($ids, 0, LabelPrintService::MAX_ASSETS))
                ->with(LabelPrintService::RELATIONS)
                ->orderBy('internal_code')
                ->get()
                ->map($present)
                ->all();
        }

        return Inertia::render('etiquetas/Index', [
            'assets' => $assets,
            'filters' => $request->only(['q', 'company_id', 'branch_id', 'department_id', 'recent']),
            'filterOptions' => [
                'companies' => Company::query()->orderBy('name')->get(['id', 'name']),
                'branches' => Branch::query()->orderBy('name')->get(['id', 'name', 'company_id']),
                'departments' => Department::query()->orderBy('name')->get(['id', 'name', 'company_id']),
            ],
            'labelSizes' => LabelSizeResolver::sharedProps(),
            'plantillas' => PlantillaEtiqueta::query()->activas()
                ->orderByDesc('es_predeterminada')->orderBy('nombre')->get()
                ->map(fn (PlantillaEtiqueta $p) => $this->templates->present($p))->values(),
            'preseleccion' => $preselected,
            'puede' => [
                'imprimir' => (bool) $request->user()?->can('imprimir-etiquetas'),
                'disenar' => (bool) $request->user()?->can('disenar-etiquetas'),
            ],
            'maxActivos' => LabelPrintService::MAX_ASSETS,
        ]);
    }

    public function pdf(Request $request): \Symfony\Component\HttpFoundation\Response
    {
        $data = $request->validate([
            'selection_mode' => ['nullable', 'string', 'in:ids,all_filtered'],
            'asset_ids' => ['nullable', 'array'],
            'asset_ids.*' => ['integer'],
            'columns' => ['nullable', 'integer', 'in:2,3,4,5'],
            'size' => ['nullable', 'string', 'in:small,medium,large,custom'],
            'width_mm' => ['required_if:size,custom', 'nullable', 'numeric', 'min:'.LabelSizeResolver::MIN_WIDTH_MM, 'max:'.LabelSizeResolver::MAX_WIDTH_MM],
            'height_mm' => ['required_if:size,custom', 'nullable', 'numeric', 'min:'.LabelSizeResolver::MIN_HEIGHT_MM, 'max:'.LabelSizeResolver::MAX_HEIGHT_MM],
        ]);

        $mode = $request->string('selection_mode', $request->filled('asset_ids') ? 'ids' : 'all_filtered')->toString();

        $query = $mode === 'ids'
            ? Asset::query()->whereIn('id', $request->array('asset_ids'))
            : $this->filteredQuery($request);

        $total = (clone $query)->count();

        abort_if($total === 0, 422, 'Selecciona al menos un activo para generar las etiquetas.');
        abort_if($total > self::MAX_BULK_SELECTION, 422, "Hay {$total} activos seleccionados; el máximo por operación es ".self::MAX_BULK_SELECTION.'. Ajusta los filtros o selecciona menos activos.');

        $assets = $query->with('assetType', 'company')->get();

        $columns = (int) ($data['columns'] ?? 2);
        $size = $data['size'] ?? 'medium';

        // Defensa en el servidor: aunque el diálogo ya evita elegir
        // combinaciones incompatibles, se vuelve a validar aquí para que un
        // POST manual no pueda generar etiquetas cortadas o con el QR
        // ilegible.
        $width = $size === 'custom' ? (float) $data['width_mm'] : LabelSizeResolver::PRESETS[$size]['width'];
        abort_unless(
            $this->sizeResolver->fitsColumns($width, $columns),
            422,
            "El tamaño seleccionado no cabe en {$columns} columnas sin cortarse. Máximo ".$this->sizeResolver->maxWidthForColumns($columns).'mm de ancho.',
        );

        return $this->labelPdfService
            ->build($assets, $columns, $size, isset($data['width_mm']) ? (float) $data['width_mm'] : null, isset($data['height_mm']) ? (float) $data['height_mm'] : null)
            ->stream('etiquetas-qr-'.now()->format('Y-m-d-His').'.pdf');
    }

    /**
     * @return Builder<Asset>
     */
    private function filteredQuery(Request $request): Builder
    {
        return Asset::query()
            ->when($request->string('q')->toString(), function ($query, $search) {
                $query->where(function ($inner) use ($search) {
                    $inner->where('internal_code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%");
                });
            })
            ->when($request->integer('company_id'), fn ($query, $value) => $query->where('company_id', $value))
            ->when($request->integer('branch_id'), fn ($query, $value) => $query->where('branch_id', $value))
            ->when($request->integer('department_id'), fn ($query, $value) => $query->where('department_id', $value))
            ->when($request->boolean('recent'), fn ($query) => $query->where('created_at', '>=', now()->subDays(7)));
    }
}
