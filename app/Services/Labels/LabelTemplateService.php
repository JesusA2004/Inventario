<?php

namespace App\Services\Labels;

use App\Models\Asset;
use App\Models\PlantillaEtiqueta;
use App\Services\Qr\QrStyle;
use App\Services\QrCodeService;
use Illuminate\Support\Str;

/**
 * Reglas de una plantilla de etiqueta: normaliza (y acota) el JSON de diseño
 * y de hoja que llega del editor, calcula la retícula de etiquetas que cabe
 * en el papel y resuelve los marcadores ({codigo}, {nombre}…) por activo.
 *
 * Todo se mide en milímetros con precisión de 0.1 mm.
 */
class LabelTemplateService
{
    public const float MIN_LABEL_MM = 15.0;

    public const float MAX_LABEL_MM = 150.0;

    public const int MAX_ELEMENTS = 40;

    public const array ELEMENT_TYPES = ['qr', 'texto', 'logo', 'linea', 'rect'];

    public const array WEIGHTS = [400, 500, 600, 700, 800];

    /**
     * Familias tipográficas curadas. Se usan fuentes del sistema (sin
     * descargas) para que el render sea idéntico en el navegador, en
     * Browsershot (Edge/Chromium) y en el servidor Linux.
     *
     * @var array<string, array{label: string, stack: string, width: float}>
     */
    public const array FONTS = [
        'sans' => ['label' => 'Sans', 'stack' => '"Helvetica Neue", Arial, "Liberation Sans", "Nimbus Sans", sans-serif', 'width' => 0.55],
        'condensada' => ['label' => 'Condensada', 'stack' => '"Bahnschrift SemiCondensed", "Roboto Condensed", "Arial Narrow", "Liberation Sans Narrow", sans-serif', 'width' => 0.47],
        'mono' => ['label' => 'Monoespaciada', 'stack' => 'Consolas, "JetBrains Mono", "DejaVu Sans Mono", "Liberation Mono", monospace', 'width' => 0.56],
        'serif' => ['label' => 'Serif', 'stack' => 'Georgia, "DejaVu Serif", "Liberation Serif", serif', 'width' => 0.53],
    ];

    /**
     * @var array<string, array{label: string, ancho_mm: float, alto_mm: float}>
     */
    public const array PAPERS = [
        'letter' => ['label' => 'Carta (216 × 279 mm)', 'ancho_mm' => 215.9, 'alto_mm' => 279.4],
        'a4' => ['label' => 'A4 (210 × 297 mm)', 'ancho_mm' => 210.0, 'alto_mm' => 297.0],
        'oficio' => ['label' => 'Oficio (216 × 340 mm)', 'ancho_mm' => 215.9, 'alto_mm' => 340.0],
        'custom' => ['label' => 'Personalizado', 'ancho_mm' => 100.0, 'alto_mm' => 150.0],
    ];

    /**
     * @var array<string, string>
     */
    public const array PLACEHOLDERS = [
        'codigo' => 'Código interno',
        'nombre' => 'Nombre del activo',
        'tipo' => 'Tipo de activo',
        'marca' => 'Marca',
        'modelo' => 'Modelo',
        'serie' => 'Número de serie',
        'empresa' => 'Empresa',
        'clave_empresa' => 'Clave de la empresa',
        'sucursal' => 'Sucursal',
        'area' => 'Área',
        'responsable' => 'Responsable actual',
        'url_corta' => 'URL pública (sin https)',
        'fecha' => 'Fecha de impresión',
    ];

    public function __construct(private readonly QrCodeService $qr) {}

    // ---------------------------------------------------------------------
    // Normalización
    // ---------------------------------------------------------------------

    /**
     * Normaliza una plantilla completa (tamaño + diseño + hoja).
     *
     * @param  array<string, mixed>  $input
     * @return array{nombre: string, ancho_mm: float, alto_mm: float, radio_mm: float, diseno: array<string, mixed>, hoja: array<string, mixed>}
     */
    public function normalizeTemplate(array $input): array
    {
        $ancho = $this->clampMm($input['ancho_mm'] ?? 60, self::MIN_LABEL_MM, self::MAX_LABEL_MM);
        $alto = $this->clampMm($input['alto_mm'] ?? 40, self::MIN_LABEL_MM, self::MAX_LABEL_MM);
        $radio = $this->clampMm($input['radio_mm'] ?? 0, 0, min($ancho, $alto) / 2);

        return [
            'nombre' => Str::limit(trim((string) ($input['nombre'] ?? 'Etiqueta')), 120, ''),
            'ancho_mm' => $ancho,
            'alto_mm' => $alto,
            'radio_mm' => $radio,
            'diseno' => $this->normalizeDiseno(is_array($input['diseno'] ?? null) ? $input['diseno'] : [], $ancho, $alto),
            'hoja' => $this->normalizeHoja(is_array($input['hoja'] ?? null) ? $input['hoja'] : []),
        ];
    }

    /**
     * @param  array<mixed>  $diseno
     * @return array{fondo: string, borde: array{visible: bool, color: string, grosor_mm: float}, qr: array<string, mixed>, elements: list<array<string, mixed>>}
     */
    public function normalizeDiseno(array $diseno, float $ancho, float $alto): array
    {
        $borde = is_array($diseno['borde'] ?? null) ? $diseno['borde'] : [];
        $qr = is_array($diseno['qr'] ?? null) ? $diseno['qr'] : [];

        $qrStyle = QrStyle::normalize(array_merge($qr, ['logo' => null]));
        unset($qrStyle['logo']);
        $qrStyle['logo_fuente'] = in_array($qr['logo_fuente'] ?? null, ['ninguno', 'empresa', 'sistema'], true) ? $qr['logo_fuente'] : 'ninguno';

        $elements = [];
        $ids = [];
        foreach (array_slice(is_array($diseno['elements'] ?? null) ? array_values($diseno['elements']) : [], 0, self::MAX_ELEMENTS) as $raw) {
            if (! is_array($raw) || ! in_array($raw['tipo'] ?? null, self::ELEMENT_TYPES, true)) {
                continue;
            }
            $element = $this->normalizeElement($raw, $ancho, $alto);
            while (isset($ids[$element['id']])) {
                $element['id'] = $element['tipo'].'-'.Str::lower(Str::random(6));
            }
            $ids[$element['id']] = true;
            $elements[] = $element;
        }

        return [
            'fondo' => $this->hex($diseno['fondo'] ?? null) ?? '#ffffff',
            'borde' => [
                'visible' => (bool) ($borde['visible'] ?? false),
                'color' => $this->hex($borde['color'] ?? null) ?? '#0f172a',
                'grosor_mm' => $this->clampMm($borde['grosor_mm'] ?? 0.3, 0.1, 2),
            ],
            'qr' => $qrStyle,
            'elements' => $elements,
        ];
    }

    /**
     * @param  array<mixed>  $raw
     * @return array<string, mixed>
     */
    public function normalizeElement(array $raw, float $ancho, float $alto): array
    {
        $tipo = (string) $raw['tipo'];
        $id = is_string($raw['id'] ?? null) && preg_match('/^[A-Za-z0-9_-]{1,40}$/', $raw['id']) === 1
            ? $raw['id']
            : $tipo.'-'.Str::lower(Str::random(6));

        $minSide = $tipo === 'linea' ? 0.1 : 1.0;
        $w = $this->clampMm($raw['w'] ?? 10, $minSide, self::MAX_LABEL_MM);
        $h = $this->clampMm($raw['h'] ?? 10, $minSide, self::MAX_LABEL_MM);
        if ($tipo === 'qr') {
            $w = $h = min($w, $h);
        }

        $element = [
            'id' => $id,
            'tipo' => $tipo,
            'nombre' => is_string($raw['nombre'] ?? null) ? Str::limit(trim($raw['nombre']), 60, '') : null,
            'x' => $this->clampMm($raw['x'] ?? 0, -$w + 1, $ancho - 0.5),
            'y' => $this->clampMm($raw['y'] ?? 0, -$h + 0.1, $alto - 0.1),
            'w' => $w,
            'h' => $h,
            'rotacion' => in_array((int) ($raw['rotacion'] ?? 0), [0, 90, 180, 270], true) ? (int) ($raw['rotacion'] ?? 0) : 0,
            'visible' => (bool) ($raw['visible'] ?? true),
            'bloqueado' => (bool) ($raw['bloqueado'] ?? false),
        ];

        return match ($tipo) {
            'texto' => $element + [
                'contenido' => Str::limit((string) ($raw['contenido'] ?? ''), 300, ''),
                'tamano_pt' => round($this->clamp($raw['tamano_pt'] ?? 8, 3, 72), 1),
                'peso' => in_array((int) ($raw['peso'] ?? 400), self::WEIGHTS, true) ? (int) ($raw['peso'] ?? 400) : 400,
                'alineacion' => in_array($raw['alineacion'] ?? null, ['left', 'center', 'right'], true) ? $raw['alineacion'] : 'left',
                'alineacion_v' => in_array($raw['alineacion_v'] ?? null, ['top', 'middle', 'bottom'], true) ? $raw['alineacion_v'] : 'middle',
                'color' => $this->hex($raw['color'] ?? null) ?? '#0f172a',
                'fondo' => $this->hex($raw['fondo'] ?? null),
                'mayusculas' => (bool) ($raw['mayusculas'] ?? false),
                'interlineado' => round($this->clamp($raw['interlineado'] ?? 1.1, 0.8, 2), 2),
                'espaciado' => round($this->clamp($raw['espaciado'] ?? 0, -0.05, 0.4), 3),
                'familia' => array_key_exists((string) ($raw['familia'] ?? ''), self::FONTS) ? (string) $raw['familia'] : 'sans',
                'max_lineas' => (int) $this->clamp($raw['max_lineas'] ?? 1, 1, 6),
                'ajustar' => (bool) ($raw['ajustar'] ?? true),
            ],
            'logo' => $element + [
                'fuente' => in_array($raw['fuente'] ?? null, ['empresa', 'sistema', 'personalizado'], true) ? $raw['fuente'] : 'empresa',
                'src' => $this->dataUriImage($raw['src'] ?? null),
            ],
            'rect' => $element + [
                'color' => $this->hex($raw['color'] ?? null) ?? '#0f172a',
                'grosor_mm' => $this->clampMm($raw['grosor_mm'] ?? 0.3, 0, 5),
                'relleno' => $this->hex($raw['relleno'] ?? null),
                'radio_mm' => $this->clampMm($raw['radio_mm'] ?? 0, 0, 30),
            ],
            'linea' => $element + [
                'color' => $this->hex($raw['color'] ?? null) ?? '#0f172a',
                'grosor_mm' => $this->clampMm($raw['grosor_mm'] ?? 0.3, 0.1, 5),
            ],
            default => $element,
        };
    }

    /**
     * @param  array<mixed>  $hoja
     * @return array{papel: string, ancho_mm: float, alto_mm: float, margen_superior: float, margen_derecho: float, margen_inferior: float, margen_izquierdo: float, separacion_x: float, separacion_y: float, columnas: int|null, filas: int|null, mostrar_guias: bool, desfase_x: float, desfase_y: float}
     */
    public function normalizeHoja(array $hoja): array
    {
        $papel = array_key_exists((string) ($hoja['papel'] ?? ''), self::PAPERS) ? (string) $hoja['papel'] : 'letter';
        $preset = self::PAPERS[$papel];

        $ancho = $papel === 'custom' ? $this->clampMm($hoja['ancho_mm'] ?? $preset['ancho_mm'], 20, 500) : $preset['ancho_mm'];
        $alto = $papel === 'custom' ? $this->clampMm($hoja['alto_mm'] ?? $preset['alto_mm'], 20, 1000) : $preset['alto_mm'];

        $fixed = static function (mixed $value): ?int {
            if ($value === null || $value === '' || (int) $value <= 0) {
                return null;
            }

            return min(30, (int) $value);
        };

        return [
            'papel' => $papel,
            'ancho_mm' => $ancho,
            'alto_mm' => $alto,
            'margen_superior' => $this->clampMm($hoja['margen_superior'] ?? 5, 0, 60),
            'margen_derecho' => $this->clampMm($hoja['margen_derecho'] ?? 5, 0, 60),
            'margen_inferior' => $this->clampMm($hoja['margen_inferior'] ?? 5, 0, 60),
            'margen_izquierdo' => $this->clampMm($hoja['margen_izquierdo'] ?? 5, 0, 60),
            'separacion_x' => $this->clampMm($hoja['separacion_x'] ?? 2, 0, 40),
            'separacion_y' => $this->clampMm($hoja['separacion_y'] ?? 2, 0, 40),
            'columnas' => $fixed($hoja['columnas'] ?? null),
            'filas' => $fixed($hoja['filas'] ?? null),
            'mostrar_guias' => (bool) ($hoja['mostrar_guias'] ?? false),
            'desfase_x' => $this->clampMm($hoja['desfase_x'] ?? 0, -10, 10),
            'desfase_y' => $this->clampMm($hoja['desfase_y'] ?? 0, -10, 10),
        ];
    }

    /**
     * Forma en la que se envía una plantilla al frontend (normalizada, con
     * la retícula ya calculada).
     *
     * @return array<string, mixed>
     */
    public function present(PlantillaEtiqueta $p): array
    {
        $tpl = $this->normalizeTemplate($p->toSnapshot());
        $layout = $this->layout($tpl['hoja'], $tpl['ancho_mm'], $tpl['alto_mm']);

        return [
            'id' => $p->id,
            'nombre' => $p->nombre,
            'descripcion' => $p->descripcion,
            'ancho_mm' => $tpl['ancho_mm'],
            'alto_mm' => $tpl['alto_mm'],
            'radio_mm' => $tpl['radio_mm'],
            'diseno' => $tpl['diseno'],
            'hoja' => $tpl['hoja'],
            'es_predeterminada' => $p->es_predeterminada,
            'activo' => $p->activo,
            'updated_at' => $p->updated_at?->toIso8601String(),
            'layout' => ['columns' => $layout['columns'], 'rows' => $layout['rows'], 'per_page' => $layout['per_page']],
        ];
    }

    // ---------------------------------------------------------------------
    // Retícula de la hoja
    // ---------------------------------------------------------------------

    /**
     * Cuántas etiquetas caben y dónde va cada una (esquina superior izquierda,
     * en mm desde la esquina del papel, ya con el desfase de calibración).
     *
     * Columnas = ⌊(ancho útil + separación) / (ancho etiqueta + separación)⌋.
     * Si la plantilla fija columnas/filas se usan, pero nunca más de las que
     * caben físicamente.
     *
     * @param  array<string, mixed>  $hoja  hoja normalizada
     * @return array{paper_w: float, paper_h: float, columns: int, rows: int, per_page: int, fit_columns: int, fit_rows: int, fits: bool, clamped: bool, used_w: float, used_h: float, slots: list<array{x: float, y: float}>}
     */
    public function layout(array $hoja, float $ancho, float $alto): array
    {
        $paperW = (float) $hoja['ancho_mm'];
        $paperH = (float) $hoja['alto_mm'];
        $gapX = (float) $hoja['separacion_x'];
        $gapY = (float) $hoja['separacion_y'];
        $availW = $paperW - (float) $hoja['margen_izquierdo'] - (float) $hoja['margen_derecho'];
        $availH = $paperH - (float) $hoja['margen_superior'] - (float) $hoja['margen_inferior'];

        // Pequeña tolerancia para que 3 × 63.5 + 2 × 2.5 = 195.5 quepa en 195.5.
        $eps = 0.01;
        $fitCols = $availW + $eps >= $ancho ? (int) floor(($availW + $gapX + $eps) / ($ancho + $gapX)) : 0;
        $fitRows = $availH + $eps >= $alto ? (int) floor(($availH + $gapY + $eps) / ($alto + $gapY)) : 0;

        $cols = $hoja['columnas'] !== null ? min((int) $hoja['columnas'], $fitCols) : $fitCols;
        $rows = $hoja['filas'] !== null ? min((int) $hoja['filas'], $fitRows) : $fitRows;
        $clamped = ($hoja['columnas'] !== null && (int) $hoja['columnas'] > $fitCols)
            || ($hoja['filas'] !== null && (int) $hoja['filas'] > $fitRows);

        $slots = [];
        for ($r = 0; $r < $rows; $r++) {
            for ($c = 0; $c < $cols; $c++) {
                $slots[] = [
                    'x' => round((float) $hoja['margen_izquierdo'] + $c * ($ancho + $gapX) + (float) $hoja['desfase_x'], 2),
                    'y' => round((float) $hoja['margen_superior'] + $r * ($alto + $gapY) + (float) $hoja['desfase_y'], 2),
                ];
            }
        }

        return [
            'paper_w' => $paperW,
            'paper_h' => $paperH,
            'columns' => $cols,
            'rows' => $rows,
            'per_page' => $cols * $rows,
            'fit_columns' => $fitCols,
            'fit_rows' => $fitRows,
            'fits' => $cols > 0 && $rows > 0,
            'clamped' => $clamped,
            'used_w' => $cols > 0 ? round($cols * $ancho + ($cols - 1) * $gapX, 2) : 0.0,
            'used_h' => $rows > 0 ? round($rows * $alto + ($rows - 1) * $gapY, 2) : 0.0,
            'slots' => $slots,
        ];
    }

    // ---------------------------------------------------------------------
    // Marcadores
    // ---------------------------------------------------------------------

    /**
     * @return array<string, string>
     */
    public function assetData(Asset $asset): array
    {
        $url = $this->qr->publicUrl($asset);

        return [
            'codigo' => (string) $asset->internal_code,
            'nombre' => (string) $asset->name,
            'tipo' => (string) ($asset->assetType->name ?? ''),
            'marca' => (string) ($asset->brand->name ?? ''),
            'modelo' => (string) ($asset->model ?? ''),
            'serie' => (string) ($asset->serial_number ?? ''),
            'empresa' => (string) ($asset->company->name ?? ''),
            'clave_empresa' => (string) ($asset->company->code ?? ''),
            'sucursal' => (string) ($asset->branch->name ?? ''),
            'area' => (string) ($asset->department->name ?? ''),
            'responsable' => (string) ($asset->currentResponsible->full_name ?? ''),
            'url_corta' => (string) preg_replace('#^https?://#', '', $url),
            'url' => $url,
            'fecha' => now()->format('d/m/Y'),
        ];
    }

    /**
     * Datos de ejemplo para vistas previas sin activo real.
     *
     * @return array<string, string>
     */
    public function sampleData(): array
    {
        return [
            'codigo' => 'CML-EC-0042',
            'nombre' => 'Laptop Dell Latitude 5440',
            'tipo' => 'Equipo de cómputo',
            'marca' => 'Dell',
            'modelo' => 'Latitude 5440',
            'serie' => '5CD1234XYZ',
            'empresa' => 'MR. LANA',
            'clave_empresa' => 'CML',
            'sucursal' => 'Corporativo',
            'area' => 'Sistemas',
            'responsable' => 'Ana López Martínez',
            'url_corta' => 'inventario.mrlana.mx/a/01JD8X',
            'url' => 'https://inventario.mrlana.mx/a/01JD8XQ0000000000000000000',
            'fecha' => now()->format('d/m/Y'),
        ];
    }

    /**
     * Sustituye los marcadores. Si el texto tiene marcadores y todos quedan
     * vacíos («Serie {serie}» sin serie) se omite completo, y se limpian los
     * separadores que quedan colgando («Corporativo · »).
     *
     * @param  array<string, string>  $data
     */
    public function resolvePlaceholders(string $text, array $data): string
    {
        $found = 0;
        $filled = 0;
        $result = (string) preg_replace_callback('/\{([a-z_]+)\}/', static function (array $m) use ($data, &$found, &$filled): string {
            if (! array_key_exists($m[1], $data)) {
                return $m[0];
            }
            $found++;
            $value = trim($data[$m[1]]);
            if ($value !== '') {
                $filled++;
            }

            return $value;
        }, $text);

        if ($found > 0 && $filled === 0) {
            return '';
        }
        if ($found > $filled) {
            $sep = '[·•|\/,–—]';
            $result = (string) preg_replace('/\s*'.$sep.'\s*(?='.$sep.')/u', '', $result);
            $result = (string) preg_replace('/^\s*'.$sep.'\s*|\s*'.$sep.'\s*$/u', '', $result);
        }

        return trim((string) preg_replace('/\s{2,}/u', ' ', $result));
    }

    // ---------------------------------------------------------------------
    // Ajuste de texto
    // ---------------------------------------------------------------------

    /**
     * Estima el mayor tamaño (pt) con el que el texto cabe en la caja. Es una
     * aproximación por ancho promedio de carácter: el HTML la refina después
     * con un script que mide de verdad (Chromium), y dompdf la usa tal cual.
     */
    public function fitFontPt(string $text, float $w, float $h, float $pt, float $lineHeight, int $maxLines, string $family, int $weight, bool $uppercase, float $letterSpacing = 0): float
    {
        $text = trim($text);
        if ($text === '' || $w <= 0 || $h <= 0) {
            return $pt;
        }

        $factor = (self::FONTS[$family]['width'] ?? 0.55) * ($weight >= 600 ? 1.06 : 1.0) * ($uppercase ? 1.12 : 1.0) + $letterSpacing;
        $words = preg_split('/\s+/u', $uppercase ? mb_strtoupper($text) : $text) ?: [$text];

        for ($size = $pt; $size > 3; $size -= 0.25) {
            $mm = $size * 0.3528;
            $lines = min($maxLines, (int) floor(($h + 0.01) / ($mm * $lineHeight)));
            if ($lines < 1) {
                continue;
            }
            $charsPerLine = max(1, (int) floor($w / ($mm * $factor)));
            if ($this->wrapCount($words, $charsPerLine) <= $lines) {
                return round($size, 2);
            }
        }

        return 3.0;
    }

    /**
     * @param  list<string>  $words
     */
    private function wrapCount(array $words, int $perLine): int
    {
        $lines = 1;
        $current = 0;
        foreach ($words as $word) {
            $len = mb_strlen($word);
            if ($len > $perLine) {
                return PHP_INT_MAX; // una palabra no cabe: hay que reducir
            }
            if ($current === 0) {
                $current = $len;
            } elseif ($current + 1 + $len <= $perLine) {
                $current += 1 + $len;
            } else {
                $lines++;
                $current = $len;
            }
        }

        return $lines;
    }

    // ---------------------------------------------------------------------
    // Utilidades
    // ---------------------------------------------------------------------

    public function clampMm(mixed $value, float $min, float $max): float
    {
        return round($this->clamp($value, $min, $max), 1);
    }

    private function clamp(mixed $value, float $min, float $max): float
    {
        $number = is_numeric($value) ? (float) $value : $min;

        return max($min, min($max, $number));
    }

    private function hex(mixed $value): ?string
    {
        return is_string($value) && preg_match('/^#(?:[0-9a-fA-F]{3}|[0-9a-fA-F]{6}|[0-9a-fA-F]{8})$/', $value) === 1 ? strtolower($value) : null;
    }

    /**
     * Sólo imágenes embebidas (data URI base64) de hasta ~300 KB: la
     * plantilla no debe depender de archivos externos ni de URLs remotas.
     */
    private function dataUriImage(mixed $value): ?string
    {
        if (! is_string($value) || strlen($value) > 400_000) {
            return null;
        }

        return preg_match('#^data:image/(png|jpeg|webp|svg\+xml);base64,[A-Za-z0-9+/=]+$#', $value) === 1 ? $value : null;
    }
}
