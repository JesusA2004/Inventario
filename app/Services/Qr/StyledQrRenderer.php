<?php

namespace App\Services\Qr;

use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Encoder\ByteMatrix;
use BaconQrCode\Encoder\Encoder;

/**
 * Dibuja un QR como SVG vectorial con estilos de diseño: forma de módulos,
 * forma de los "ojos" (patrones de posición), colores y logotipo central.
 *
 * Endroid sólo ofrece módulos cuadrados; aquí se toma la matriz cruda de
 * BaconQrCode y se dibuja cada módulo a mano. La lectura no se ve afectada
 * porque la geometría (centro de cada módulo y zona silenciosa) se conserva.
 */
class StyledQrRenderer
{
    public const MODULE_STYLES = ['square', 'rounded', 'dots', 'diamond', 'fluid', 'bars'];

    public const EYE_FRAME_STYLES = ['square', 'rounded', 'circle', 'leaf'];

    public const EYE_BALL_STYLES = ['square', 'rounded', 'circle', 'diamond', 'leaf'];

    /**
     * @param  array<string, mixed>  $style
     */
    public function svg(string $data, array $style = []): string
    {
        $style = QrStyle::normalize($style);
        $hasLogo = $style['logo'] !== null;

        // Cualquier forma no cuadrada (módulos u ojos) altera los bordes que el
        // lector usa para ubicar los patrones; con corrección H hay margen de sobra.
        $ec = $hasLogo || $style['module'] !== 'square' || $style['eye_frame'] !== 'square' || $style['eye_ball'] !== 'square'
            ? ErrorCorrectionLevel::H()
            : ErrorCorrectionLevel::Q();

        $matrix = Encoder::encode($data, $ec, Encoder::DEFAULT_BYTE_MODE_ENCODING)->getMatrix();
        $n = $matrix->getWidth();
        $q = (int) $style['quiet_zone'];
        $total = $n + 2 * $q;

        $logoModules = 0;
        if ($hasLogo) {
            // Hasta ~22% del lado: con corrección H se toleran ~30% de módulos perdidos.
            $logoModules = (int) floor($n * (float) $style['logo_size']);
            $logoModules += ($n - $logoModules) % 2; // centrado exacto
        }
        $logoStart = intdiv($n - $logoModules, 2);

        $isFinder = static fn (int $x, int $y): bool => ($x < 7 && $y < 7) || ($x >= $n - 7 && $y < 7) || ($x < 7 && $y >= $n - 7);
        $inLogo = static fn (int $x, int $y): bool => $logoModules > 0
            && $x >= $logoStart - 1 && $x <= $logoStart + $logoModules
            && $y >= $logoStart - 1 && $y <= $logoStart + $logoModules;

        $on = static fn (int $x, int $y): bool => $x >= 0 && $y >= 0 && $x < $n && $y < $n && $matrix->get($x, $y) === 1;

        $paths = [];
        for ($y = 0; $y < $n; $y++) {
            for ($x = 0; $x < $n; $x++) {
                if (! $on($x, $y) || $isFinder($x, $y) || $inLogo($x, $y)) {
                    continue;
                }
                $paths[] = $this->module($style['module'], $x + $q, $y + $q, $x, $y, $on, $isFinder);
            }
        }

        $fg = $this->color($style['foreground']);
        $eyeFrame = $this->color($style['eye_color'] ?? $style['foreground']);
        $eyeBall = $this->color($style['eye_ball_color'] ?? $style['eye_color'] ?? $style['foreground']);

        $eyes = '';
        foreach ([[0, 0], [$n - 7, 0], [0, $n - 7]] as [$ex, $ey]) {
            $eyes .= $this->eye($ex + $q, $ey + $q, $style['eye_frame'], $style['eye_ball'], $eyeFrame, $eyeBall);
        }

        $bg = $style['background'] === 'transparent'
            ? ''
            : sprintf('<rect width="%d" height="%d" fill="%s"/>', $total, $total, $this->color($style['background']));

        $logo = '';
        if ($hasLogo) {
            $pad = 0.6;
            $logo = sprintf(
                '<image href="%s" x="%s" y="%s" width="%s" height="%s" preserveAspectRatio="xMidYMid meet"/>',
                htmlspecialchars((string) $style['logo'], ENT_QUOTES),
                $logoStart + $q + $pad,
                $logoStart + $q + $pad,
                $logoModules - 2 * $pad,
                $logoModules - 2 * $pad,
            );
        }

        return sprintf(
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 %1$d %1$d" shape-rendering="%5$s" width="100%%" height="100%%">%2$s<path fill="%3$s" d="%4$s"/><g shape-rendering="geometricPrecision">%6$s</g>%7$s</svg>',
            $total,
            $bg,
            $fg,
            implode('', $paths),
            $style['module'] === 'square' ? 'crispEdges' : 'geometricPrecision',
            $eyes,
            $logo,
        );
    }

    /** Matriz cruda (útil para pruebas de legibilidad). */
    public function matrix(string $data): ByteMatrix
    {
        return Encoder::encode($data, ErrorCorrectionLevel::H(), Encoder::DEFAULT_BYTE_MODE_ENCODING)->getMatrix();
    }

    /**
     * @param  callable(int,int):bool  $on
     * @param  callable(int,int):bool  $isFinder
     */
    private function module(string $style, int $px, int $py, int $x, int $y, callable $on, callable $isFinder): string
    {
        return match ($style) {
            'dots' => $this->circle($px + 0.5, $py + 0.5, 0.45),
            'diamond' => sprintf('M%s %sL%s %sL%s %sL%s %sZ', $px + 0.5, $py, $px + 1, $py + 0.5, $px + 0.5, $py + 1, $px, $py + 0.5),
            'rounded' => $this->roundedRect($px + 0.06, $py + 0.06, 0.88, 0.88, 0.3, [true, true, true, true]),
            'bars' => $this->roundedRect(
                $px + 0.12,
                $py,
                0.76,
                1,
                0.38,
                [! $on($x, $y - 1) || $isFinder($x, $y - 1), ! $on($x, $y - 1) || $isFinder($x, $y - 1), ! $on($x, $y + 1) || $isFinder($x, $y + 1), ! $on($x, $y + 1) || $isFinder($x, $y + 1)],
            ),
            'fluid' => $this->fluid($px, $py, $x, $y, $on, $isFinder),
            default => sprintf('M%d %dh1v1h-1Z', $px, $py),
        };
    }

    /**
     * Módulo "fluido": redondea sólo las esquinas sin vecinos, de modo que los
     * módulos contiguos se funden en trazos continuos.
     *
     * @param  callable(int,int):bool  $on
     * @param  callable(int,int):bool  $isFinder
     */
    private function fluid(int $px, int $py, int $x, int $y, callable $on, callable $isFinder): string
    {
        $has = static fn (int $a, int $b): bool => $on($a, $b) && ! $isFinder($a, $b);
        $t = $has($x, $y - 1);
        $b = $has($x, $y + 1);
        $l = $has($x - 1, $y);
        $r = $has($x + 1, $y);

        // [sup-izq, sup-der, inf-der, inf-izq]
        return $this->roundedRect($px, $py, 1, 1, 0.5, [! $t && ! $l, ! $t && ! $r, ! $b && ! $r, ! $b && ! $l]);
    }

    private function eye(int $x, int $y, string $frame, string $ball, string $frameColor, string $ballColor): string
    {
        $outer = match ($frame) {
            'rounded' => $this->roundedRect($x, $y, 7, 7, 2, [true, true, true, true]).$this->roundedRect($x + 1, $y + 1, 5, 5, 1.3, [true, true, true, true], true),
            'circle' => $this->roundedRect($x, $y, 7, 7, 2.4, [true, true, true, true]).$this->roundedRect($x + 1, $y + 1, 5, 5, 1.5, [true, true, true, true], true),
            'leaf' => $this->roundedRect($x, $y, 7, 7, 2.2, [true, false, true, false]).$this->roundedRect($x + 1, $y + 1, 5, 5, 1.4, [true, false, true, false], true),
            default => sprintf('M%1$d %2$dh7v7h-7ZM%3$d %4$dv5h5v-5Z', $x, $y, $x + 1, $y + 1),
        };

        $inner = match ($ball) {
            'rounded' => $this->roundedRect($x + 2, $y + 2, 3, 3, 0.9, [true, true, true, true]),
            'circle' => $this->circle($x + 3.5, $y + 3.5, 1.5),
            'diamond' => sprintf('M%s %sL%s %sL%s %sL%s %sZ', $x + 3.5, $y + 1.6, $x + 5.4, $y + 3.5, $x + 3.5, $y + 5.4, $x + 1.6, $y + 3.5),
            'leaf' => $this->roundedRect($x + 2, $y + 2, 3, 3, 1.4, [true, false, true, false]),
            default => sprintf('M%d %dh3v3h-3Z', $x + 2, $y + 2),
        };

        // Las formas de hoja no se giran por ojo: con la rotación, ZXing dejaba de
        // reconocer algunos patrones de posición (verificado con zxing-cpp en las
        // 240 combinaciones de estilo a 110-400 px). Así los tres ojos quedan
        // con la misma orientación, que además se ve más ordenado en etiquetas.
        return sprintf(
            '<g><path fill="%s" fill-rule="evenodd" d="%s"/><path fill="%s" d="%s"/></g>',
            $frameColor,
            $outer,
            $ballColor,
            $inner,
        );
    }

    private function circle(float $cx, float $cy, float $r, bool $reverse = false): string
    {
        $sweep = $reverse ? 0 : 1;

        return sprintf(
            'M%s %sa%s %s 0 1 %d %s 0a%s %s 0 1 %d %s 0Z',
            $cx - $r, $cy, $r, $r, $sweep, 2 * $r, $r, $r, $sweep, -2 * $r,
        );
    }

    /**
     * @param  array{0:bool,1:bool,2:bool,3:bool}  $corners  sup-izq, sup-der, inf-der, inf-izq
     */
    private function roundedRect(float $x, float $y, float $w, float $h, float $r, array $corners, bool $reverse = false): string
    {
        [$tl, $tr, $br, $bl] = array_map(static fn (bool $c): float => $c ? $r : 0.0, $corners);
        $f = static fn (float $v): string => rtrim(rtrim(number_format($v, 3, '.', ''), '0'), '.');

        if (! $reverse) {
            return 'M'.$f($x + $tl).' '.$f($y)
                .'H'.$f($x + $w - $tr).($tr ? 'A'.$f($tr).' '.$f($tr).' 0 0 1 '.$f($x + $w).' '.$f($y + $tr) : '')
                .'V'.$f($y + $h - $br).($br ? 'A'.$f($br).' '.$f($br).' 0 0 1 '.$f($x + $w - $br).' '.$f($y + $h) : '')
                .'H'.$f($x + $bl).($bl ? 'A'.$f($bl).' '.$f($bl).' 0 0 1 '.$f($x).' '.$f($y + $h - $bl) : '')
                .'V'.$f($y + $tl).($tl ? 'A'.$f($tl).' '.$f($tl).' 0 0 1 '.$f($x + $tl).' '.$f($y) : '')
                .'Z';
        }

        // Sentido contrario: sirve como hueco con fill-rule evenodd.
        return 'M'.$f($x + $tl).' '.$f($y)
            .($tl ? 'A'.$f($tl).' '.$f($tl).' 0 0 0 '.$f($x).' '.$f($y + $tl) : '')
            .'V'.$f($y + $h - $bl).($bl ? 'A'.$f($bl).' '.$f($bl).' 0 0 0 '.$f($x + $bl).' '.$f($y + $h) : '')
            .'H'.$f($x + $w - $br).($br ? 'A'.$f($br).' '.$f($br).' 0 0 0 '.$f($x + $w).' '.$f($y + $h - $br) : '')
            .'V'.$f($y + $tr).($tr ? 'A'.$f($tr).' '.$f($tr).' 0 0 0 '.$f($x + $w - $tr).' '.$f($y) : '')
            .'Z';
    }

    private function color(string $value): string
    {
        return preg_match('/^#[0-9a-fA-F]{3,8}$/', $value) === 1 ? $value : '#0f172a';
    }
}
