<?php

namespace App\Services\Labels;

/**
 * Exporta una etiqueta como SVG vectorial en milímetros reales (viewBox en
 * mm), lista para abrir en Illustrator/Inkscape o mandar a una imprenta.
 *
 * Los textos se parten en líneas con la misma estimación de ancho que usa el
 * ajuste del servidor: el resultado es fiel pero no idéntico al de Chromium.
 */
class SvgLabelExporter
{
    /**
     * @param  array{nombre: string, ancho_mm: float, alto_mm: float, radio_mm: float, diseno: array<string, mixed>, hoja: array<string, mixed>}  $tpl
     * @param  array{elements: list<array<string, mixed>>, data: array<string, string>}  $label
     */
    public function export(array $tpl, array $label): string
    {
        $n = static fn (float $v): string => rtrim(rtrim(number_format($v, 3, '.', ''), '0'), '.') ?: '0';
        $e = static fn (string $v): string => htmlspecialchars($v, ENT_QUOTES | ENT_XML1);
        $w = (float) $tpl['ancho_mm'];
        $h = (float) $tpl['alto_mm'];
        $r = (float) $tpl['radio_mm'];
        $diseno = $tpl['diseno'];

        $body = [];
        $body[] = sprintf('<defs><clipPath id="corte"><rect width="%s" height="%s" rx="%s"/></clipPath></defs>', $n($w), $n($h), $n($r));
        $body[] = sprintf('<rect width="%s" height="%s" rx="%s" fill="%s"/>', $n($w), $n($h), $n($r), $e((string) $diseno['fondo']));
        $body[] = '<g clip-path="url(#corte)">';

        foreach ($label['elements'] as $el) {
            $x = (float) $el['x'];
            $y = (float) $el['y'];
            $ew = (float) $el['w'];
            $eh = (float) $el['h'];
            $rot = (int) $el['rotacion'];
            $transform = $rot ? sprintf(' transform="rotate(%d %s %s)"', $rot, $n($x + $ew / 2), $n($y + $eh / 2)) : '';
            // Para 90/270 la caja lógica (antes de girar) intercambia ancho y alto.
            [$bx, $by, $bw, $bh] = in_array($rot, [90, 270], true)
                ? [$x + ($ew - $eh) / 2, $y + ($eh - $ew) / 2, $eh, $ew]
                : [$x, $y, $ew, $eh];

            switch ($el['tipo']) {
                case 'qr':
                    $svg = (string) $el['svg'];
                    $svg = preg_replace('/^<svg /', sprintf('<svg x="%s" y="%s" ', $n($bx), $n($by)), $svg, 1) ?? $svg;
                    $svg = str_replace('width="100%" height="100%"', sprintf('width="%s" height="%s"', $n($bw), $n($bh)), $svg);
                    $body[] = "<g{$transform}>{$svg}</g>";
                    break;

                case 'logo':
                    if ($el['img']) {
                        $body[] = sprintf('<image href="%s" x="%s" y="%s" width="%s" height="%s" preserveAspectRatio="xMidYMid meet"%s/>', $e((string) $el['img']), $n($bx), $n($by), $n($bw), $n($bh), $transform);
                    }
                    break;

                case 'rect':
                    $t = (float) $el['grosor_mm'];
                    $body[] = sprintf(
                        '<rect x="%s" y="%s" width="%s" height="%s" rx="%s" fill="%s" stroke="%s" stroke-width="%s"%s/>',
                        $n($bx + $t / 2), $n($by + $t / 2), $n(max(0.01, $bw - $t)), $n(max(0.01, $bh - $t)), $n((float) $el['radio_mm']),
                        $e((string) ($el['relleno'] ?? 'none')), $t > 0 ? $e((string) $el['color']) : 'none', $n($t), $transform,
                    );
                    break;

                case 'linea':
                    $t = (float) $el['grosor_mm'];
                    $body[] = $ew >= $eh
                        ? sprintf('<rect x="%s" y="%s" width="%s" height="%s" fill="%s"/>', $n($x), $n($y + ($eh - $t) / 2), $n($ew), $n($t), $e((string) $el['color']))
                        : sprintf('<rect x="%s" y="%s" width="%s" height="%s" fill="%s"/>', $n($x + ($ew - $t) / 2), $n($y), $n($t), $n($eh), $e((string) $el['color']));
                    break;

                case 'texto':
                    $body[] = $this->text($el, $bx, $by, $bw, $bh, $transform, $n, $e);
                    break;
            }
        }

        $body[] = '</g>';
        if ($diseno['borde']['visible']) {
            $t = (float) $diseno['borde']['grosor_mm'];
            $body[] = sprintf('<rect x="%s" y="%s" width="%s" height="%s" rx="%s" fill="none" stroke="%s" stroke-width="%s"/>', $n($t / 2), $n($t / 2), $n($w - $t), $n($h - $t), $n(max(0, $r - $t / 2)), $e((string) $diseno['borde']['color']), $n($t));
        }

        return sprintf(
            '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<svg xmlns="http://www.w3.org/2000/svg" width="%1$smm" height="%2$smm" viewBox="0 0 %1$s %2$s">%3$s</svg>'."\n",
            $n($w),
            $n($h),
            implode('', $body),
        );
    }

    /**
     * @param  array<string, mixed>  $el
     * @param  callable(float): string  $n
     * @param  callable(string): string  $e
     */
    private function text(array $el, float $x, float $y, float $w, float $h, string $transform, callable $n, callable $e): string
    {
        $text = trim((string) $el['texto']);
        if ($text === '') {
            return '';
        }

        $size = (float) $el['pt_fit'] * 0.3528; // mm
        $lh = $size * (float) $el['interlineado'];
        $font = LabelTemplateService::FONTS[$el['familia']] ?? LabelTemplateService::FONTS['sans'];
        $perLine = max(1, (int) floor($w / ($size * ($font['width'] * ((int) $el['peso'] >= 600 ? 1.06 : 1.0) + (float) $el['espaciado']))));
        $lines = array_slice($this->wrap($text, $perLine), 0, (int) $el['max_lineas']);

        $total = count($lines) * $lh;
        $top = match ($el['alineacion_v']) {
            'top' => $y,
            'bottom' => $y + $h - $total,
            default => $y + ($h - $total) / 2,
        };
        [$anchor, $tx] = match ($el['alineacion']) {
            'center' => ['middle', $x + $w / 2],
            'right' => ['end', $x + $w],
            default => ['start', $x],
        };

        $tspans = '';
        foreach ($lines as $i => $line) {
            // Línea base aproximada: 80 % del tamaño dentro de cada renglón.
            $tspans .= sprintf('<tspan x="%s" y="%s">%s</tspan>', $n($tx), $n($top + $i * $lh + ($lh - $size) / 2 + $size * 0.8), $e($line));
        }

        return sprintf(
            '<text font-family="%s" font-size="%s" font-weight="%d" fill="%s" text-anchor="%s" letter-spacing="%sem"%s>%s</text>',
            $e($font['stack']),
            $n($size),
            (int) $el['peso'],
            $e((string) $el['color']),
            $anchor,
            $n((float) $el['espaciado']),
            $transform,
            $tspans,
        );
    }

    /**
     * @return list<string>
     */
    private function wrap(string $text, int $perLine): array
    {
        $lines = [];
        $current = '';
        foreach (preg_split('/\s+/u', $text) ?: [] as $word) {
            if ($current === '') {
                $current = $word;
            } elseif (mb_strlen($current) + 1 + mb_strlen($word) <= $perLine) {
                $current .= ' '.$word;
            } else {
                $lines[] = $current;
                $current = $word;
            }
        }
        if ($current !== '') {
            $lines[] = $current;
        }

        return $lines;
    }
}
