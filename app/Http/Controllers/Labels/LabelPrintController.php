<?php

namespace App\Http\Controllers\Labels;

use App\Http\Controllers\Controller;
use App\Models\Asset;
use App\Models\ImpresionEtiqueta;
use App\Models\PlantillaEtiqueta;
use App\Services\Labels\LabelPrintService;
use App\Services\Labels\LabelSheetRenderer;
use App\Services\Labels\LabelTemplateService;
use App\Services\Labels\SvgLabelExporter;
use App\Services\Labels\ZplExporter;
use App\Services\Pdf\PdfRenderer;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;
use ZipArchive;

/**
 * Impresión de etiquetas: página de impresión (HTML), PDF, ZPL, SVG y la
 * bitácora de impresiones.
 */
class LabelPrintController extends Controller implements HasMiddleware
{
    public function __construct(
        private readonly LabelPrintService $print,
        private readonly LabelSheetRenderer $renderer,
        private readonly LabelTemplateService $templates,
    ) {}

    public static function middleware(): array
    {
        return [
            new Middleware('permission:imprimir-etiquetas'),
        ];
    }

    /**
     * Página lista para imprimir desde el navegador (también es la vista
     * previa exacta de la hoja).
     */
    public function html(Request $request): HttpResponse
    {
        $params = $request->validate(LabelPrintService::rules());
        [$model, $tpl] = $this->print->template($params);
        $assets = $this->print->assets($params);
        $options = $this->options($params);

        $sheet = $this->renderer->build($tpl, $assets, $options);

        $query = array_filter([
            'plantilla' => $model?->id,
            'reimpresion_de' => $params['reimpresion_de'] ?? null,
            'activos' => $assets->pluck('public_id')->implode(','),
            'copias' => $options['copias'],
            'posicion' => $options['posicion'],
            'modo' => $options['modo'],
            'guias' => isset($params['guias']) ? (int) (bool) $params['guias'] : null,
            'motivo' => $params['motivo'] ?? null,
        ], static fn ($v) => $v !== null && $v !== '');

        return response()->view('labels.sheet', [
            'sheet' => $sheet,
            'skipped' => $options['modo'] === 'hoja' ? $options['posicion'] - 1 : 0,
            'autoPrint' => (bool) ($params['auto'] ?? false),
            'toolbar' => [
                'title' => 'Imprimir etiquetas · '.$tpl['nombre'],
                'back_url' => url('/etiquetas'),
                // Con muchos activos la URL sería demasiado larga para un GET.
                'pdf_url' => $assets->count() <= 150 ? url('/etiquetas/imprimir/pdf').'?'.http_build_query($query) : null,
                'log' => [
                    'url' => route('labels.print.log'),
                    'payload' => $query,
                ],
            ],
        ]);
    }

    public function pdf(Request $request, PdfRenderer $pdf): HttpResponse
    {
        $params = $request->validate(LabelPrintService::rules());
        [$model, $tpl] = $this->print->template($params);
        $assets = $this->print->assets($params);
        $options = $this->options($params);

        $sheet = $this->renderer->build($tpl, $assets, $options);
        abort_if($sheet['pages'] === [], 422, 'La etiqueta no cabe en el papel con los márgenes actuales.');

        $html = view('labels.sheet', ['sheet' => $sheet, 'skipped' => 0])->render();
        $this->log($request, $model, $tpl, 'pdf', $assets, $options, $params);

        return $pdf->download($html, $this->filename($tpl, $assets, 'pdf'), [
            'width_mm' => (float) $sheet['page_w'],
            'height_mm' => (float) $sheet['page_h'],
            'margins_mm' => [0, 0, 0, 0],
        ]);
    }

    public function zpl(Request $request, ZplExporter $zpl): HttpResponse
    {
        $params = $request->validate(LabelPrintService::rules());
        [$model, $tpl] = $this->print->template($params);
        $assets = $this->print->assets($params);
        $options = $this->options($params);

        $content = $zpl->export($tpl, $this->labels($tpl, $assets, $options['copias']), (int) ($params['dpi'] ?? 203));
        $this->log($request, $model, $tpl, 'zpl', $assets, ['modo' => 'etiqueta'] + $options, $params);

        return response($content, 200, [
            'Content-Type' => 'application/zpl; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$this->filename($tpl, $assets, 'zpl').'"',
        ]);
    }

    public function svg(Request $request, SvgLabelExporter $svg): HttpResponse
    {
        $params = $request->validate(LabelPrintService::rules());
        [$model, $tpl] = $this->print->template($params);
        $assets = $this->print->assets($params);
        $options = $this->options($params);
        $this->log($request, $model, $tpl, 'svg', $assets, ['modo' => 'etiqueta', 'copias' => 1] + $options, $params);

        if ($assets->count() === 1) {
            $asset = $assets->first();

            return response($svg->export($tpl, $this->renderer->label($tpl, $this->templates->assetData($asset), $asset->company)), 200, [
                'Content-Type' => 'image/svg+xml',
                'Content-Disposition' => 'attachment; filename="'.$this->filename($tpl, $assets, 'svg').'"',
            ]);
        }

        $path = tempnam(sys_get_temp_dir(), 'etq');
        $zip = new ZipArchive;
        $zip->open((string) $path, ZipArchive::OVERWRITE);
        foreach ($assets as $asset) {
            $zip->addFromString(Str::slug($asset->internal_code).'.svg', $svg->export($tpl, $this->renderer->label($tpl, $this->templates->assetData($asset), $asset->company)));
        }
        $zip->close();

        return response()->download((string) $path, $this->filename($tpl, $assets, 'zip'), ['Content-Type' => 'application/zip'])->deleteFileAfterSend();
    }

    /**
     * Registro de una impresión desde la página HTML (el navegador no avisa al
     * servidor cuando se imprime; la página lo reporta al pulsar «Imprimir»).
     */
    public function register(Request $request): JsonResponse
    {
        $params = $request->validate(LabelPrintService::rules() + [
            'formato' => ['nullable', 'in:html'],
        ]);
        [$model, $tpl] = $this->print->template($params);
        $assets = $this->print->assets($params);
        $impresion = $this->log($request, $model, $tpl, 'html', $assets, $this->options($params), $params);

        return response()->json(['id' => $impresion->id], 201);
    }

    public function bitacora(Request $request): Response
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'formato' => ['nullable', 'in:pdf,html,svg,zpl'],
            'plantilla' => ['nullable', 'integer'],
        ]);

        $search = trim((string) ($filters['q'] ?? ''));
        $matchingIds = [];
        if ($search !== '') {
            $matchingIds = Asset::query()
                ->where(fn ($q) => $q->where('internal_code', 'like', "%{$search}%")->orWhere('name', 'like', "%{$search}%"))
                ->limit(50)
                ->pluck('public_id')
                ->all();
        }

        $page = ImpresionEtiqueta::query()
            ->with(['user:id,name', 'plantilla:id,nombre'])
            ->when($filters['formato'] ?? null, fn ($q, $v) => $q->where('formato', $v))
            ->when($filters['plantilla'] ?? null, fn ($q, $v) => $q->where('plantilla_etiqueta_id', $v))
            ->when($search !== '', function ($q) use ($matchingIds, $search) {
                $q->where(function ($inner) use ($matchingIds, $search) {
                    $inner->where('motivo', 'like', "%{$search}%");
                    foreach ($matchingIds as $id) {
                        $inner->orWhere('activos', 'like', '%"'.$id.'"%');
                    }
                });
            })
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        $publicIds = collect($page->items())->flatMap(fn (ImpresionEtiqueta $i) => array_slice($i->activos, 0, 6))->unique()->values();
        $codes = Asset::query()->whereIn('public_id', $publicIds)->pluck('internal_code', 'public_id');

        $page->through(fn (ImpresionEtiqueta $i) => [
            'id' => $i->id,
            'created_at' => $i->created_at?->toIso8601String(),
            'usuario' => $i->user?->name,
            'plantilla_id' => $i->plantilla_etiqueta_id,
            'plantilla' => $i->plantilla->nombre ?? ($i->plantilla_snapshot['nombre'] ?? 'Plantilla eliminada'),
            'plantilla_eliminada' => $i->plantilla === null,
            'medidas' => ($i->plantilla_snapshot['ancho_mm'] ?? '?').' × '.($i->plantilla_snapshot['alto_mm'] ?? '?').' mm',
            'formato' => $i->formato,
            'modo' => $i->modo,
            'cantidad' => $i->cantidad,
            'copias' => $i->copias,
            'total_activos' => count($i->activos),
            'activos' => array_slice($i->activos, 0, 1000),
            'codigos' => collect(array_slice($i->activos, 0, 6))->map(fn (string $id) => $codes[$id] ?? null)->filter()->values(),
            'posicion_inicial' => $i->posicion_inicial,
            'motivo' => $i->motivo,
            'reimpresion_de_id' => $i->reimpresion_de_id,
        ]);

        return Inertia::render('etiquetas/Bitacora', [
            'impresiones' => $page,
            'filters' => $filters,
            'plantillas' => PlantillaEtiqueta::query()->orderBy('nombre')->get(['id', 'nombre']),
        ]);
    }

    /**
     * @param  array<string, mixed>  $params
     * @return array{copias: int, posicion: int, modo: string, guias: bool|null}
     */
    private function options(array $params): array
    {
        return [
            'copias' => (int) ($params['copias'] ?? 1),
            'posicion' => (int) ($params['posicion'] ?? 1),
            'modo' => ($params['modo'] ?? 'hoja') === 'etiqueta' ? 'etiqueta' : 'hoja',
            'guias' => isset($params['guias']) ? (bool) $params['guias'] : null,
        ];
    }

    /**
     * @param  array{nombre: string, ancho_mm: float, alto_mm: float, radio_mm: float, diseno: array<string, mixed>, hoja: array<string, mixed>}  $tpl
     * @param  Collection<int, Asset>  $assets
     * @return list<array{elements: list<array<string, mixed>>, data: array<string, string>}>
     */
    private function labels(array $tpl, Collection $assets, int $copies): array
    {
        $labels = [];
        foreach ($assets as $asset) {
            $label = $this->renderer->label($tpl, $this->templates->assetData($asset), $asset->company);
            for ($i = 0; $i < max(1, $copies); $i++) {
                $labels[] = $label;
            }
        }

        return $labels;
    }

    /**
     * @param  array{nombre: string, ancho_mm: float, alto_mm: float, radio_mm: float, diseno: array<string, mixed>, hoja: array<string, mixed>}  $tpl
     * @param  Collection<int, Asset>  $assets
     * @param  array{copias: int, posicion: int, modo: string, guias?: bool|null}  $options
     * @param  array<string, mixed>  $params
     */
    private function log(Request $request, ?PlantillaEtiqueta $model, array $tpl, string $formato, Collection $assets, array $options, array $params): ImpresionEtiqueta
    {
        return $this->print->log(
            $request->user(),
            $model,
            $tpl,
            $formato,
            $options['modo'],
            $assets,
            $options['copias'],
            $options['modo'] === 'hoja' ? $options['posicion'] : 1,
            isset($params['motivo']) ? (string) $params['motivo'] : null,
            isset($params['reimpresion_de']) ? (int) $params['reimpresion_de'] : null,
        );
    }

    /**
     * @param  array{nombre: string}  $tpl
     * @param  Collection<int, Asset>  $assets
     */
    private function filename(array $tpl, Collection $assets, string $ext): string
    {
        $subject = $assets->count() === 1 ? Str::slug((string) $assets->first()?->internal_code) : $assets->count().'-activos';

        return 'etiquetas-'.$subject.'-'.now()->format('Ymd-His').'.'.$ext;
    }
}
