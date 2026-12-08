<?php

namespace App\Services\Labels;

use App\Models\Asset;
use App\Models\Company;
use App\Services\Qr\StyledQrRenderer;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

/**
 * Convierte una plantilla normalizada + activos en los datos que pinta la
 * vista Blade `labels.sheet` (impresión en navegador y PDF). Es la única
 * fuente de verdad del acomodo: el PDF, la página de impresión y la vista
 * previa del servidor salen del mismo HTML.
 */
class LabelSheetRenderer
{
    /** @var array<int|string, string|null> */
    private array $logoCache = [];

    public function __construct(
        private readonly LabelTemplateService $templates,
        private readonly StyledQrRenderer $qr,
    ) {}

    /**
     * @param  array{nombre: string, ancho_mm: float, alto_mm: float, radio_mm: float, diseno: array<string, mixed>, hoja: array<string, mixed>}  $tpl  plantilla normalizada
     * @param  Collection<int, Asset>|null  $assets  null = datos de ejemplo
     * @param  array{copias?: int, posicion?: int, modo?: string, guias?: bool|null, contorno?: bool}  $options
     * @return array<string, mixed>
     */
    public function build(array $tpl, ?Collection $assets, array $options = []): array
    {
        $mode = ($options['modo'] ?? 'hoja') === 'etiqueta' ? 'etiqueta' : 'hoja';
        $copies = max(1, min(100, (int) ($options['copias'] ?? 1)));
        $w = (float) $tpl['ancho_mm'];
        $h = (float) $tpl['alto_mm'];

        // Cada activo se repite "copias" veces, juntas (útil para equipo con
        // varias piezas: CPU + monitor + teclado del mismo resguardo).
        $labels = [];
        if ($assets === null) {
            $labels[] = $this->label($tpl, $this->templates->sampleData(), null);
        } else {
            foreach ($assets as $asset) {
                $label = $this->label($tpl, $this->templates->assetData($asset), $asset->company);
                for ($i = 0; $i < $copies; $i++) {
                    $labels[] = $label;
                }
            }
        }

        if ($mode === 'etiqueta') {
            return [
                'tpl' => $tpl,
                'mode' => 'etiqueta',
                'page_w' => $w,
                'page_h' => $h,
                'pages' => array_map(static fn (array $label): array => [['x' => 0.0, 'y' => 0.0, 'label' => $label]], $labels),
                'layout' => null,
                'guides' => [],
                'outline' => (bool) ($options['contorno'] ?? true),
                'fonts' => LabelTemplateService::FONTS,
                'total_labels' => count($labels),
            ];
        }

        $layout = $this->templates->layout($tpl['hoja'], $w, $h);
        $perPage = max(1, $layout['per_page']);
        $start = max(1, min($perPage, (int) ($options['posicion'] ?? 1)));

        // Posición inicial: los primeros (start - 1) lugares de la primera hoja
        // ya se usaron en una impresión anterior; se dejan vacíos.
        $queue = array_merge(array_fill(0, $start - 1, null), $labels);
        $pages = [];
        foreach (array_chunk($queue, $perPage) as $chunk) {
            $page = [];
            foreach ($layout['slots'] as $i => $slot) {
                $page[] = ['x' => $slot['x'], 'y' => $slot['y'], 'label' => $chunk[$i] ?? null];
            }
            $pages[] = $page;
        }

        $showGuides = $options['guias'] ?? null;
        $showGuides = $showGuides === null ? (bool) $tpl['hoja']['mostrar_guias'] : $showGuides;

        return [
            'tpl' => $tpl,
            'mode' => 'hoja',
            'page_w' => $layout['paper_w'],
            'page_h' => $layout['paper_h'],
            'pages' => $layout['per_page'] > 0 ? $pages : [],
            'layout' => $layout,
            'guides' => $showGuides ? $this->cropMarks($tpl['hoja'], $layout, $w, $h) : [],
            'outline' => (bool) ($options['contorno'] ?? true),
            'fonts' => LabelTemplateService::FONTS,
            'total_labels' => count($labels),
        ];
    }

    /**
     * Marcas de corte en los márgenes del papel, alineadas con los bordes de
     * cada columna y fila (nunca invaden el área de otra etiqueta).
     *
     * @param  array<string, mixed>  $hoja
     * @param  array{columns: int, rows: int, slots: list<array{x: float, y: float}>}  $layout
     * @return list<array{x: float, y: float, w: float, h: float}>
     */
    public function cropMarks(array $hoja, array $layout, float $w, float $h): array
    {
        if ($layout['columns'] === 0 || $layout['rows'] === 0) {
            return [];
        }

        $marks = [];
        $t = 0.15;
        $first = $layout['slots'][0];
        $last = $layout['slots'][count($layout['slots']) - 1];
        $top = $first['y'];
        $bottom = $last['y'] + $h;
        $left = $first['x'];
        $right = $last['x'] + $w;
        $gap = 0.8;

        $lenTop = min(4.0, $top - $gap);
        $lenBottom = min(4.0, (float) $hoja['alto_mm'] - $bottom - $gap);
        $lenLeft = min(4.0, $left - $gap);
        $lenRight = min(4.0, (float) $hoja['ancho_mm'] - $right - $gap);

        $xs = [];
        $ys = [];
        for ($c = 0; $c < $layout['columns']; $c++) {
            $x = $layout['slots'][$c]['x'];
            $xs[] = $x;
            $xs[] = $x + $w;
        }
        for ($r = 0; $r < $layout['rows']; $r++) {
            $y = $layout['slots'][$r * $layout['columns']]['y'];
            $ys[] = $y;
            $ys[] = $y + $h;
        }

        foreach (array_unique(array_map(static fn (float $v): string => (string) round($v, 2), $xs)) as $x) {
            if ($lenTop >= 1) {
                $marks[] = ['x' => (float) $x - $t / 2, 'y' => $top - $gap - $lenTop, 'w' => $t, 'h' => $lenTop];
            }
            if ($lenBottom >= 1) {
                $marks[] = ['x' => (float) $x - $t / 2, 'y' => $bottom + $gap, 'w' => $t, 'h' => $lenBottom];
            }
        }
        foreach (array_unique(array_map(static fn (float $v): string => (string) round($v, 2), $ys)) as $y) {
            if ($lenLeft >= 1) {
                $marks[] = ['x' => $left - $gap - $lenLeft, 'y' => (float) $y - $t / 2, 'w' => $lenLeft, 'h' => $t];
            }
            if ($lenRight >= 1) {
                $marks[] = ['x' => $right + $gap, 'y' => (float) $y - $t / 2, 'w' => $lenRight, 'h' => $t];
            }
        }

        return $marks;
    }

    /**
     * Resuelve los elementos de una etiqueta para un activo.
     *
     * @param  array{nombre: string, ancho_mm: float, alto_mm: float, radio_mm: float, diseno: array<string, mixed>, hoja: array<string, mixed>}  $tpl
     * @param  array<string, string>  $data
     * @return array{elements: list<array<string, mixed>>, data: array<string, string>}
     */
    public function label(array $tpl, array $data, ?Company $company): array
    {
        $diseno = $tpl['diseno'];
        $elements = [];

        foreach ($diseno['elements'] as $element) {
            if (! ($element['visible'] ?? true)) {
                continue;
            }

            switch ($element['tipo']) {
                case 'texto':
                    $text = $this->templates->resolvePlaceholders((string) $element['contenido'], $data);
                    if ($element['mayusculas']) {
                        $text = mb_strtoupper($text);
                    }
                    [$bw, $bh] = in_array($element['rotacion'], [90, 270], true) ? [$element['h'], $element['w']] : [$element['w'], $element['h']];
                    $element['texto'] = $text;
                    $element['pt_fit'] = $element['ajustar']
                        ? $this->templates->fitFontPt($text, (float) $bw, (float) $bh, (float) $element['tamano_pt'], (float) $element['interlineado'], (int) $element['max_lineas'], (string) $element['familia'], (int) $element['peso'], false, (float) $element['espaciado'])
                        : (float) $element['tamano_pt'];
                    break;

                case 'qr':
                    $style = $diseno['qr'];
                    $style['logo'] = match ($style['logo_fuente'] ?? 'ninguno') {
                        'empresa' => $this->companyLogo($company),
                        'sistema' => $this->systemLogo(),
                        default => null,
                    };
                    $element['svg'] = $this->qr->svg($data['url'], $style);
                    break;

                case 'logo':
                    $element['img'] = match ($element['fuente']) {
                        'personalizado' => $element['src'],
                        'sistema' => $this->systemLogo(),
                        default => $this->companyLogo($company) ?? $this->systemLogo(),
                    };
                    break;
            }

            $elements[] = $element;
        }

        return ['elements' => $elements, 'data' => $data];
    }

    public function companyLogo(?Company $company): ?string
    {
        if ($company === null || ! $company->logo_path) {
            return null;
        }

        return $this->logoCache[$company->id] ??= $this->fileDataUri(Storage::disk('public')->path($company->logo_path));
    }

    public function systemLogo(): ?string
    {
        return $this->logoCache['sistema'] ??= $this->fileDataUri(public_path('branding/logo-sistema.svg'));
    }

    private function fileDataUri(string $path): ?string
    {
        if (! is_file($path) || filesize($path) > 2_000_000) {
            return null;
        }

        $mime = match (strtolower(pathinfo($path, PATHINFO_EXTENSION))) {
            'svg' => 'image/svg+xml',
            'jpg', 'jpeg' => 'image/jpeg',
            'webp' => 'image/webp',
            default => 'image/png',
        };

        return 'data:'.$mime.';base64,'.base64_encode((string) file_get_contents($path));
    }
}
