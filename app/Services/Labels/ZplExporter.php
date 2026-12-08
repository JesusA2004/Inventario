<?php

namespace App\Services\Labels;

use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Encoder\Encoder;

/**
 * Exporta etiquetas a ZPL II para impresoras térmicas Zebra (y compatibles).
 *
 * Es una traducción básica y honesta del diseño: el QR se imprime con el
 * comando nativo ^BQ (módulos cuadrados, sin estilos ni logotipo), los textos
 * con la fuente escalable ^A0 y los rectángulos/líneas con ^GB. Los logotipos
 * no se envían (requieren convertir la imagen a ^GF).
 */
class ZplExporter
{
    /**
     * @param  array{nombre: string, ancho_mm: float, alto_mm: float, radio_mm: float, diseno: array<string, mixed>, hoja: array<string, mixed>}  $tpl
     * @param  list<array{elements: list<array<string, mixed>>, data: array<string, string>}>  $labels  ya resueltas (una por copia)
     */
    public function export(array $tpl, array $labels, int $dpi = 203): string
    {
        $dpmm = $dpi >= 300 ? 12 : 8;
        $d = static fn (float $mm): int => (int) round($mm * $dpmm);

        $out = [];
        foreach ($labels as $label) {
            $zpl = [
                '^XA',
                '^CI28',
                '^PW'.$d((float) $tpl['ancho_mm']),
                '^LL'.$d((float) $tpl['alto_mm']),
                '^LH0,0',
            ];

            foreach ($label['elements'] as $el) {
                $x = max(0, $d((float) $el['x']));
                $y = max(0, $d((float) $el['y']));
                $w = $d((float) $el['w']);
                $h = $d((float) $el['h']);
                $orient = match ((int) $el['rotacion']) {
                    90 => 'R',
                    180 => 'I',
                    270 => 'B',
                    default => 'N',
                };

                switch ($el['tipo']) {
                    case 'qr':
                        $url = $label['data']['url'];
                        $modules = Encoder::encode($url, ErrorCorrectionLevel::Q(), Encoder::DEFAULT_BYTE_MODE_ENCODING)->getMatrix()->getWidth();
                        $mag = max(1, min(10, intdiv(min($w, $h), $modules)));
                        $offset = intdiv(min($w, $h) - $mag * $modules, 2);
                        // ^BQ añade ~10 puntos arriba en la mayoría de los firmwares.
                        $zpl[] = sprintf('^FO%d,%d^BQN,2,%d^FH^FDQA,%s^FS', $x + $offset, max(0, $y + $offset - 10), $mag, $this->escape($url));
                        break;

                    case 'texto':
                        $text = (string) $el['texto'];
                        if (trim($text) === '') {
                            break;
                        }
                        $lines = (int) $el['max_lineas'];
                        $fontH = max(10, $d((float) $el['pt_fit'] * 0.3528));
                        [$boxW, $boxH] = in_array((int) $el['rotacion'], [90, 270], true) ? [$h, $w] : [$w, $h];
                        $usedH = (int) round($fontH * min($lines, max(1, (int) floor($boxH / max(1, $fontH)))));
                        $dy = match ($el['alineacion_v']) {
                            'middle' => max(0, intdiv($boxH - min($usedH, $boxH), 2)),
                            'bottom' => max(0, $boxH - $usedH),
                            default => 0,
                        };
                        $just = match ($el['alineacion']) {
                            'center' => 'C',
                            'right' => 'R',
                            default => 'L',
                        };
                        [$fx, $fy] = in_array((int) $el['rotacion'], [90, 270], true) ? [$x + $dy, $y] : [$x, $y + $dy];
                        $zpl[] = sprintf(
                            '^FO%d,%d^A0%s,%d,%d^FB%d,%d,0,%s,0^FH^FD%s^FS',
                            $fx,
                            $fy,
                            $orient,
                            $fontH,
                            (int) round($fontH * ((int) $el['peso'] >= 600 ? 0.92 : 0.85)),
                            max(1, $boxW),
                            max(1, $lines),
                            $just,
                            $this->escape($text),
                        );
                        break;

                    case 'rect':
                        $t = max(1, $d((float) $el['grosor_mm']));
                        if ($el['relleno'] !== null && $this->isDark((string) $el['relleno'])) {
                            $t = min($w, $h);
                        }
                        $zpl[] = sprintf('^FO%d,%d^GB%d,%d,%d,B,%d^FS', $x, $y, max($w, $t), max($h, $t), $t, (int) min(8, round((float) $el['radio_mm'] / max(0.1, min((float) $el['w'], (float) $el['h'])) * 16)));
                        break;

                    case 'linea':
                        $t = max(1, $d((float) $el['grosor_mm']));
                        $zpl[] = $w >= $h
                            ? sprintf('^FO%d,%d^GB%d,%d,%d,B,0^FS', $x, $y + intdiv($h - $t, 2), $w, $t, $t)
                            : sprintf('^FO%d,%d^GB%d,%d,%d,B,0^FS', $x + intdiv($w - $t, 2), $y, $t, $h, $t);
                        break;

                    case 'logo':
                        $zpl[] = '^FX Logotipo omitido: ZPL básico sin imágenes^FS';
                        break;
                }
            }

            $zpl[] = '^PQ1';
            $zpl[] = '^XZ';
            $out[] = implode("\n", $zpl);
        }

        return implode("\n", $out)."\n";
    }

    /**
     * Con ^FH los caracteres de control de ZPL se envían en hexadecimal.
     */
    private function escape(string $value): string
    {
        return strtr(str_replace(["\r", "\n"], ' ', $value), ['_' => '_5F', '^' => '_5E', '~' => '_7E']);
    }

    private function isDark(string $hex): bool
    {
        $hex = ltrim($hex, '#');
        if (strlen($hex) === 3) {
            $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
        }
        $r = hexdec(substr($hex, 0, 2));
        $g = hexdec(substr($hex, 2, 2));
        $b = hexdec(substr($hex, 4, 2));

        return (0.299 * $r + 0.587 * $g + 0.114 * $b) < 128;
    }
}
