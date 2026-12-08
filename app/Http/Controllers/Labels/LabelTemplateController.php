<?php

namespace App\Http\Controllers\Labels;

use App\Http\Controllers\Controller;
use App\Models\Asset;
use App\Models\PlantillaEtiqueta;
use App\Services\Labels\DefaultLabelTemplates;
use App\Services\Labels\LabelPrintService;
use App\Services\Labels\LabelSheetRenderer;
use App\Services\Labels\LabelTemplateService;
use App\Services\Qr\StyledQrRenderer;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

/**
 * Plantillas de etiqueta: galería, diseñador y vistas previas del editor.
 */
class LabelTemplateController extends Controller implements HasMiddleware
{
    public function __construct(
        private readonly LabelTemplateService $templates,
        private readonly LabelSheetRenderer $renderer,
        private readonly StyledQrRenderer $qr,
    ) {}

    public static function middleware(): array
    {
        return [
            new Middleware('permission:disenar-etiquetas', except: ['qrPreview', 'assetData']),
            new Middleware('permission:disenar-etiquetas|imprimir-etiquetas', only: ['qrPreview', 'assetData']),
        ];
    }

    public function index(): Response
    {
        $plantillas = PlantillaEtiqueta::query()
            ->with('editor:id,name')
            ->orderByDesc('es_predeterminada')
            ->orderByDesc('activo')
            ->orderBy('nombre')
            ->get()
            ->map(fn (PlantillaEtiqueta $p) => $this->templates->present($p) + ['editado_por' => $p->editor?->name]);

        return Inertia::render('etiquetas/plantillas/Index', [
            'plantillas' => $plantillas,
            'sample' => $this->templates->sampleData(),
        ]);
    }

    public function create(Request $request): Response
    {
        $bases = DefaultLabelTemplates::all();
        $base = $bases[(int) $request->integer('base')] ?? $bases[0];
        $tpl = $this->templates->normalizeTemplate($base);

        return Inertia::render('etiquetas/plantillas/Disenador', $this->editorProps(null, [
            'id' => null,
            'nombre' => 'Nueva plantilla',
            'descripcion' => null,
            'ancho_mm' => $tpl['ancho_mm'],
            'alto_mm' => $tpl['alto_mm'],
            'radio_mm' => $tpl['radio_mm'],
            'diseno' => $tpl['diseno'],
            'hoja' => $tpl['hoja'],
            'es_predeterminada' => false,
            'activo' => true,
        ]));
    }

    public function edit(PlantillaEtiqueta $plantilla): Response
    {
        return Inertia::render('etiquetas/plantillas/Disenador', $this->editorProps($plantilla, $this->templates->present($plantilla)));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $plantilla = PlantillaEtiqueta::create($data + [
            'created_by' => $request->user()?->id,
            'updated_by' => $request->user()?->id,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Plantilla guardada.']);

        return redirect()->route('label-templates.edit', $plantilla);
    }

    public function update(Request $request, PlantillaEtiqueta $plantilla): RedirectResponse
    {
        $plantilla->update($this->validated($request) + ['updated_by' => $request->user()?->id]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Cambios guardados.']);

        return redirect()->route('label-templates.edit', $plantilla);
    }

    public function destroy(PlantillaEtiqueta $plantilla): RedirectResponse
    {
        if ($plantilla->es_predeterminada) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'No puedes eliminar la plantilla predeterminada. Marca otra como predeterminada primero.']);

            return back();
        }

        $plantilla->delete();
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Plantilla eliminada. Su historial de impresiones se conserva.']);

        return redirect()->route('label-templates.index');
    }

    public function duplicate(Request $request, PlantillaEtiqueta $plantilla): RedirectResponse
    {
        $copy = $plantilla->replicate(['es_predeterminada', 'created_by', 'updated_by']);
        $copy->nombre = mb_substr($plantilla->nombre.' (copia)', 0, 120);
        $copy->es_predeterminada = false;
        $copy->created_by = $request->user()?->id;
        $copy->updated_by = $request->user()?->id;
        $copy->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Plantilla duplicada.']);

        return redirect()->route('label-templates.edit', $copy);
    }

    public function makeDefault(PlantillaEtiqueta $plantilla): RedirectResponse
    {
        DB::transaction(function () use ($plantilla) {
            PlantillaEtiqueta::query()->where('es_predeterminada', true)->update(['es_predeterminada' => false]);
            $plantilla->forceFill(['es_predeterminada' => true, 'activo' => true])->save();
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => "«{$plantilla->nombre}» es ahora la plantilla predeterminada."]);

        return back();
    }

    /**
     * SVG de un QR con el estilo indicado (miniaturas del editor y del centro
     * de impresión).
     */
    public function qrPreview(Request $request): HttpResponse
    {
        $request->validate([
            'qr' => ['nullable', 'array'],
            'data' => ['nullable', 'string', 'max:300'],
            'logo_fuente' => ['nullable', 'string', 'in:ninguno,empresa,sistema'],
        ]);

        $style = $this->templates->normalizeDiseno(['qr' => $request->input('qr', [])], 60, 40)['qr'];
        $style['logo'] = ($style['logo_fuente'] ?? 'ninguno') !== 'ninguno' ? $this->renderer->systemLogo() : null;

        $svg = $this->qr->svg($request->string('data')->toString() ?: $this->templates->sampleData()['url'], $style);

        return response($svg, 200, [
            'Content-Type' => 'image/svg+xml',
            'Cache-Control' => 'private, max-age=600',
        ]);
    }

    /**
     * Datos de un activo real para la vista previa del diseñador.
     */
    public function assetData(Request $request): JsonResponse
    {
        $request->validate(['activo' => ['required', 'string', 'max:40']]);

        $asset = Asset::query()
            ->with(LabelPrintService::RELATIONS)
            ->where('public_id', $request->string('activo')->toString())
            ->firstOrFail();

        $logo = $asset->company && $asset->company->logo_path ? Storage::disk('public')->url($asset->company->logo_path) : null;

        return response()->json([
            'data' => $this->templates->assetData($asset),
            'logo_empresa' => $logo,
        ]);
    }

    /**
     * Hoja completa con un diseño aún sin guardar (botón «Vista previa de
     * impresión» del diseñador). No se registra en la bitácora.
     */
    public function sheetPreview(Request $request): HttpResponse
    {
        $request->validate([
            'plantilla' => ['required'],
            'activo' => ['nullable', 'string', 'max:40'],
            'modo' => ['nullable', 'in:hoja,etiqueta'],
        ]);

        $raw = $request->input('plantilla');
        $raw = is_string($raw) ? json_decode($raw, true) : $raw;
        abort_unless(is_array($raw), 422, 'Plantilla inválida.');

        $tpl = $this->templates->normalizeTemplate($raw);
        $asset = $request->filled('activo')
            ? Asset::query()->with(LabelPrintService::RELATIONS)->where('public_id', $request->string('activo')->toString())->first()
            : null;

        $layout = $this->templates->layout($tpl['hoja'], $tpl['ancho_mm'], $tpl['alto_mm']);
        $mode = $request->input('modo', 'hoja') === 'etiqueta' ? 'etiqueta' : 'hoja';
        $sheet = $this->renderer->build(
            $tpl,
            $asset ? new Collection([$asset]) : null,
            ['modo' => $mode, 'copias' => $mode === 'hoja' ? max(1, $layout['per_page']) : 1],
        );

        if ($asset === null && $mode === 'hoja') {
            // Sin activo: se repite la etiqueta de ejemplo en toda la hoja.
            $sample = $sheet['pages'][0][0]['label'] ?? null;
            foreach ($sheet['pages'] as $p => $page) {
                foreach ($page as $s => $slot) {
                    $sheet['pages'][$p][$s]['label'] = $sample;
                }
            }
            $sheet['total_labels'] = $layout['per_page'];
        }

        return response()->view('labels.sheet', [
            'sheet' => $sheet,
            'toolbar' => ['title' => 'Vista previa · '.$tpl['nombre']],
            'skipped' => 0,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        $request->validate([
            'nombre' => ['required', 'string', 'max:120'],
            'descripcion' => ['nullable', 'string', 'max:500'],
            'ancho_mm' => ['required', 'numeric'],
            'alto_mm' => ['required', 'numeric'],
            'radio_mm' => ['nullable', 'numeric'],
            'diseno' => ['required', 'array'],
            'diseno.elements' => ['present', 'array', 'max:'.LabelTemplateService::MAX_ELEMENTS],
            'hoja' => ['required', 'array'],
            'activo' => ['nullable', 'boolean'],
        ], [], [
            'diseno.elements' => 'elementos',
        ]);

        $tpl = $this->templates->normalizeTemplate($request->only(['nombre', 'ancho_mm', 'alto_mm', 'radio_mm', 'diseno', 'hoja']));

        return [
            'nombre' => $tpl['nombre'],
            'descripcion' => $request->string('descripcion')->trim()->toString() ?: null,
            'ancho_mm' => $tpl['ancho_mm'],
            'alto_mm' => $tpl['alto_mm'],
            'radio_mm' => $tpl['radio_mm'],
            'diseno' => $tpl['diseno'],
            'hoja' => $tpl['hoja'],
            'activo' => $request->boolean('activo', true),
        ];
    }

    /**
     * @param  array<string, mixed>  $plantilla
     * @return array<string, mixed>
     */
    private function editorProps(?PlantillaEtiqueta $model, array $plantilla): array
    {
        return [
            'plantilla' => $plantilla,
            'bases' => collect(DefaultLabelTemplates::all())->map(fn (array $b, int $i) => [
                'index' => $i,
                'nombre' => $b['nombre'],
                'ancho_mm' => $b['ancho_mm'],
                'alto_mm' => $b['alto_mm'],
            ])->values(),
            'config' => self::editorConfig($this->templates),
            'puedeImprimir' => (bool) request()->user()?->can('imprimir-etiquetas'),
            'esNueva' => $model === null,
        ];
    }

    /**
     * Catálogos y límites que el editor necesita (fuentes, papeles, marcadores).
     *
     * @return array<string, mixed>
     */
    public static function editorConfig(LabelTemplateService $templates): array
    {
        return [
            'fonts' => collect(LabelTemplateService::FONTS)->map(fn (array $f, string $key) => ['value' => $key, 'label' => $f['label'], 'stack' => $f['stack']])->values(),
            'papers' => collect(LabelTemplateService::PAPERS)->map(fn (array $p, string $key) => ['value' => $key] + $p)->values(),
            'placeholders' => collect(LabelTemplateService::PLACEHOLDERS)->map(fn (string $label, string $key) => ['key' => $key, 'label' => $label])->values(),
            'sample' => $templates->sampleData(),
            'limits' => [
                'min_label_mm' => LabelTemplateService::MIN_LABEL_MM,
                'max_label_mm' => LabelTemplateService::MAX_LABEL_MM,
                'max_elements' => LabelTemplateService::MAX_ELEMENTS,
            ],
            'qr' => [
                'modules' => StyledQrRenderer::MODULE_STYLES,
                'eye_frames' => StyledQrRenderer::EYE_FRAME_STYLES,
                'eye_balls' => StyledQrRenderer::EYE_BALL_STYLES,
            ],
        ];
    }
}
