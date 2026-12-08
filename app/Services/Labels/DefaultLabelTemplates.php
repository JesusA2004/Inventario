<?php

namespace App\Services\Labels;

/**
 * Plantillas de fábrica. Las usa el seeder y el editor (como punto de
 * partida de "Nueva plantilla"). Las medidas de hoja están pensadas para
 * hojas adhesivas tamaño carta con márgenes chicos y la retícula centrada.
 */
final class DefaultLabelTemplates
{
    private const string NAVY = '#1b4791';

    private const string INK = '#0f172a';

    private const string MUTED = '#64748b';

    /**
     * @return list<array{nombre: string, descripcion: string, ancho_mm: float, alto_mm: float, radio_mm: float, es_predeterminada: bool, diseno: array<string, mixed>, hoja: array<string, mixed>}>
     */
    public static function all(): array
    {
        return [
            self::patrimonial(),
            self::compacta(),
            self::mini(),
            self::grande(),
            self::termica(),
        ];
    }

    /**
     * Propuesta del cliente: encabezado de marca, QR grande a la izquierda,
     * identificador destacado y pie con la leyenda de propiedad.
     *
     * @return array{nombre: string, descripcion: string, ancho_mm: float, alto_mm: float, radio_mm: float, es_predeterminada: bool, diseno: array<string, mixed>, hoja: array<string, mixed>}
     */
    private static function patrimonial(): array
    {
        return [
            'nombre' => 'Patrimonial 60 × 40',
            'descripcion' => 'Encabezado de marca, QR grande e identificador destacado. 18 por hoja carta.',
            'ancho_mm' => 60.0,
            'alto_mm' => 40.0,
            'radio_mm' => 2.0,
            'es_predeterminada' => true,
            'diseno' => [
                'fondo' => '#ffffff',
                'borde' => ['visible' => false, 'color' => self::INK, 'grosor_mm' => 0.3],
                'qr' => self::qr('rounded', 'rounded', 'rounded', self::INK, self::NAVY),
                'elements' => [
                    self::rect('banda', 0, 0, 60, 7.4, self::NAVY),
                    self::text('marca', 'MR. LANA', 3, 0.9, 25, 5.6, 9, 800, ['color' => '#ffffff', 'espaciado' => 0.04, 'familia' => 'sans']),
                    self::text('titulo', 'CONTROL PATRIMONIAL', 27, 0.9, 30.5, 5.6, 5.4, 600, ['color' => '#dbe4f3', 'alineacion' => 'right', 'espaciado' => 0.08]),
                    self::qrEl(2.2, 9.0, 24.6),
                    self::text('etiqueta-id', 'IDENTIFICADOR', 28.6, 9.4, 29, 2.6, 4.8, 700, ['color' => self::MUTED, 'espaciado' => 0.12]),
                    self::text('codigo', '{codigo}', 28.6, 12.0, 29, 6.2, 14, 800, ['familia' => 'condensada', 'color' => self::INK]),
                    self::line('separador', 28.6, 18.6, 29, 0.6, '#cbd5e1', 0.2),
                    self::text('nombre', '{nombre}', 28.6, 19.8, 29, 6.6, 7, 600, ['max_lineas' => 2, 'interlineado' => 1.12, 'alineacion_v' => 'top']),
                    self::text('tipo', '{tipo}', 28.6, 27.0, 29, 3.4, 5.4, 500, ['mayusculas' => true, 'color' => '#475569', 'espaciado' => 0.04]),
                    self::rect('pie', 0, 34.4, 60, 5.6, '#eef2f8'),
                    self::text('leyenda', 'Escanea para consultar', 2.6, 34.9, 24, 4.6, 5, 500, ['color' => '#475569']),
                    self::text('propiedad', 'PROPIEDAD DE {empresa}', 27, 34.9, 30.6, 4.6, 5, 700, ['color' => self::NAVY, 'alineacion' => 'right', 'mayusculas' => true, 'espaciado' => 0.03]),
                ],
            ],
            'hoja' => self::letter(60, 40, 3, 3),
        ];
    }

    /**
     * @return array{nombre: string, descripcion: string, ancho_mm: float, alto_mm: float, radio_mm: float, es_predeterminada: bool, diseno: array<string, mixed>, hoja: array<string, mixed>}
     */
    private static function compacta(): array
    {
        return [
            'nombre' => 'Compacta 40 × 25',
            'descripcion' => 'QR y código para accesorios y equipo mediano. 50 por hoja carta.',
            'ancho_mm' => 40.0,
            'alto_mm' => 25.0,
            'radio_mm' => 1.5,
            'es_predeterminada' => false,
            'diseno' => [
                'fondo' => '#ffffff',
                'borde' => ['visible' => false, 'color' => self::INK, 'grosor_mm' => 0.3],
                'qr' => self::qr('square', 'square', 'square', self::INK, null),
                'elements' => [
                    self::qrEl(1.2, 1.2, 22.6),
                    self::text('empresa', '{clave_empresa}', 24.4, 1.6, 14.4, 2.8, 5.6, 800, ['color' => self::NAVY, 'espaciado' => 0.06]),
                    self::text('codigo', '{codigo}', 24.4, 4.5, 14.4, 5.2, 10, 800, ['familia' => 'condensada']),
                    self::line('separador', 24.4, 10.0, 14.4, 0.6, '#cbd5e1', 0.2),
                    self::text('nombre', '{nombre}', 24.4, 11.1, 14.4, 6.4, 5.6, 600, ['max_lineas' => 2, 'interlineado' => 1.1, 'alineacion_v' => 'top']),
                    self::text('tipo', '{tipo}', 24.4, 19.8, 14.4, 3.6, 4.6, 600, ['mayusculas' => true, 'color' => self::MUTED, 'alineacion_v' => 'bottom', 'espaciado' => 0.03]),
                ],
            ],
            'hoja' => self::letter(40, 25, 1.5, 1.5),
        ];
    }

    /**
     * @return array{nombre: string, descripcion: string, ancho_mm: float, alto_mm: float, radio_mm: float, es_predeterminada: bool, diseno: array<string, mixed>, hoja: array<string, mixed>}
     */
    private static function mini(): array
    {
        return [
            'nombre' => 'Mini 25 × 25',
            'descripcion' => 'Sólo QR y código, para cargadores, mouse y piezas chicas. 70 por hoja carta.',
            'ancho_mm' => 25.0,
            'alto_mm' => 25.0,
            'radio_mm' => 1.5,
            'es_predeterminada' => false,
            'diseno' => [
                'fondo' => '#ffffff',
                'borde' => ['visible' => false, 'color' => self::INK, 'grosor_mm' => 0.3],
                'qr' => self::qr('square', 'square', 'square', self::INK, null),
                'elements' => [
                    self::qrEl(3.0, 0.8, 19.0),
                    self::text('codigo', '{codigo}', 1.0, 19.9, 23.0, 4.2, 7, 800, ['familia' => 'condensada', 'alineacion' => 'center']),
                ],
            ],
            'hoja' => self::letter(25, 25, 2, 2),
        ];
    }

    /**
     * @return array{nombre: string, descripcion: string, ancho_mm: float, alto_mm: float, radio_mm: float, es_predeterminada: bool, diseno: array<string, mixed>, hoja: array<string, mixed>}
     */
    private static function grande(): array
    {
        return [
            'nombre' => 'Activo grande 80 × 50',
            'descripcion' => 'Para laptops, monitores y mobiliario: incluye marca, modelo, serie y área. 10 por hoja carta.',
            'ancho_mm' => 80.0,
            'alto_mm' => 50.0,
            'radio_mm' => 2.5,
            'es_predeterminada' => false,
            'diseno' => [
                'fondo' => '#ffffff',
                'borde' => ['visible' => true, 'color' => self::NAVY, 'grosor_mm' => 0.35],
                'qr' => self::qr('fluid', 'rounded', 'rounded', self::INK, self::NAVY),
                'elements' => [
                    self::text('empresa', '{empresa}', 3.5, 2.6, 46, 4.6, 9, 800, ['color' => self::NAVY, 'mayusculas' => true, 'espaciado' => 0.03]),
                    self::text('titulo', 'Control patrimonial', 49, 2.6, 27.5, 4.6, 6, 600, ['color' => self::MUTED, 'alineacion' => 'right']),
                    self::line('separador-superior', 3.5, 7.6, 73, 0.6, '#dbe1ea', 0.25),
                    self::qrEl(2.6, 9.6, 33.0),
                    self::text('etiqueta-id', 'IDENTIFICADOR', 38.4, 10.2, 38, 2.8, 5.2, 700, ['color' => self::MUTED, 'espaciado' => 0.12]),
                    self::text('codigo', '{codigo}', 38.4, 13.0, 38, 7.6, 17, 800, ['familia' => 'condensada']),
                    self::text('nombre', '{nombre}', 38.4, 21.2, 38, 7.2, 8, 600, ['max_lineas' => 2, 'interlineado' => 1.1, 'alineacion_v' => 'top']),
                    self::text('marca-modelo', '{marca} · {modelo}', 38.4, 29.0, 38, 3.4, 6, 500, ['color' => '#334155']),
                    self::text('serie', 'Serie {serie}', 38.4, 32.6, 38, 3.4, 6, 500, ['color' => '#334155', 'familia' => 'mono']),
                    self::text('area', '{sucursal} · {area}', 38.4, 36.2, 38, 3.4, 6, 500, ['color' => '#334155']),
                    self::rect('pie', 0, 43.6, 80, 6.4, self::NAVY),
                    self::text('leyenda', 'Escanea el código para consultar', 3.5, 44.4, 40, 4.8, 5.6, 500, ['color' => '#dbe4f3']),
                    self::text('propiedad', 'PROPIEDAD DE {empresa}', 40, 44.4, 36.5, 4.8, 5.6, 700, ['color' => '#ffffff', 'alineacion' => 'right', 'mayusculas' => true]),
                ],
            ],
            'hoja' => self::letter(80, 50, 3, 3),
        ];
    }

    /**
     * Pensada para impresoras térmicas de rollo (una etiqueta por página,
     * sólo negro). También se exporta a ZPL.
     *
     * @return array{nombre: string, descripcion: string, ancho_mm: float, alto_mm: float, radio_mm: float, es_predeterminada: bool, diseno: array<string, mixed>, hoja: array<string, mixed>}
     */
    private static function termica(): array
    {
        return [
            'nombre' => 'Térmica 50 × 30',
            'descripcion' => 'Rollo para impresora térmica (Zebra y compatibles): una etiqueta por página, sólo negro.',
            'ancho_mm' => 50.0,
            'alto_mm' => 30.0,
            'radio_mm' => 1.0,
            'es_predeterminada' => false,
            'diseno' => [
                'fondo' => '#ffffff',
                'borde' => ['visible' => false, 'color' => '#000000', 'grosor_mm' => 0.3],
                'qr' => self::qr('square', 'square', 'square', '#000000', null),
                'elements' => [
                    self::qrEl(1.5, 2.0, 26.0),
                    self::text('empresa', '{empresa}', 28.6, 2.2, 20, 3.4, 6, 800, ['color' => '#000000', 'mayusculas' => true]),
                    self::text('codigo', '{codigo}', 28.6, 5.8, 20, 7.0, 13, 800, ['color' => '#000000', 'familia' => 'condensada']),
                    self::line('separador', 28.6, 13.4, 20, 0.6, '#000000', 0.25),
                    self::text('nombre', '{nombre}', 28.6, 14.6, 20, 9.6, 6.5, 600, ['color' => '#000000', 'max_lineas' => 3, 'alineacion_v' => 'top']),
                    self::text('tipo', '{tipo}', 28.6, 24.6, 20, 3.4, 5, 500, ['color' => '#000000', 'mayusculas' => true, 'alineacion_v' => 'bottom']),
                ],
            ],
            'hoja' => [
                'papel' => 'custom', 'ancho_mm' => 50, 'alto_mm' => 30,
                'margen_superior' => 0, 'margen_derecho' => 0, 'margen_inferior' => 0, 'margen_izquierdo' => 0,
                'separacion_x' => 0, 'separacion_y' => 0, 'columnas' => null, 'filas' => null,
                'mostrar_guias' => false, 'desfase_x' => 0, 'desfase_y' => 0,
            ],
        ];
    }

    /**
     * Hoja carta con la retícula centrada y los márgenes mínimos que caben.
     *
     * @return array<string, mixed>
     */
    public static function letter(float $w, float $h, float $gapX, float $gapY, float $minMargin = 4.5): array
    {
        $paperW = 215.9;
        $paperH = 279.4;
        $cols = (int) floor(($paperW - 2 * $minMargin + $gapX + 0.01) / ($w + $gapX));
        $rows = (int) floor(($paperH - 2 * $minMargin + $gapY + 0.01) / ($h + $gapY));
        $mx = floor((($paperW - ($cols * $w + ($cols - 1) * $gapX)) / 2) * 10 + 1e-6) / 10;
        $my = floor((($paperH - ($rows * $h + ($rows - 1) * $gapY)) / 2) * 10 + 1e-6) / 10;

        return [
            'papel' => 'letter', 'ancho_mm' => $paperW, 'alto_mm' => $paperH,
            'margen_superior' => $my, 'margen_derecho' => $mx, 'margen_inferior' => $my, 'margen_izquierdo' => $mx,
            'separacion_x' => $gapX, 'separacion_y' => $gapY, 'columnas' => null, 'filas' => null,
            'mostrar_guias' => true, 'desfase_x' => 0, 'desfase_y' => 0,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function qr(string $module, string $frame, string $ball, string $fg, ?string $eye): array
    {
        return [
            'module' => $module, 'eye_frame' => $frame, 'eye_ball' => $ball,
            'foreground' => $fg, 'background' => '#ffffff', 'eye_color' => $eye, 'eye_ball_color' => null,
            'quiet_zone' => 1, 'logo_fuente' => 'ninguno', 'logo_size' => 0.22,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function qrEl(float $x, float $y, float $size): array
    {
        return ['id' => 'qr', 'tipo' => 'qr', 'nombre' => 'Código QR', 'x' => $x, 'y' => $y, 'w' => $size, 'h' => $size, 'rotacion' => 0, 'visible' => true, 'bloqueado' => false];
    }

    /**
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    private static function text(string $id, string $content, float $x, float $y, float $w, float $h, float $pt, int $weight, array $extra = []): array
    {
        return array_merge([
            'id' => $id, 'tipo' => 'texto', 'nombre' => null, 'x' => $x, 'y' => $y, 'w' => $w, 'h' => $h, 'rotacion' => 0,
            'visible' => true, 'bloqueado' => false, 'contenido' => $content, 'tamano_pt' => $pt, 'peso' => $weight,
            'alineacion' => 'left', 'alineacion_v' => 'middle', 'color' => self::INK, 'fondo' => null, 'mayusculas' => false,
            'interlineado' => 1.1, 'espaciado' => 0, 'familia' => 'sans', 'max_lineas' => 1, 'ajustar' => true,
        ], $extra);
    }

    /**
     * @return array<string, mixed>
     */
    private static function rect(string $id, float $x, float $y, float $w, float $h, string $fill): array
    {
        return ['id' => $id, 'tipo' => 'rect', 'nombre' => null, 'x' => $x, 'y' => $y, 'w' => $w, 'h' => $h, 'rotacion' => 0, 'visible' => true, 'bloqueado' => true, 'color' => $fill, 'grosor_mm' => 0, 'relleno' => $fill, 'radio_mm' => 0];
    }

    /**
     * @return array<string, mixed>
     */
    private static function line(string $id, float $x, float $y, float $w, float $h, string $color, float $t): array
    {
        return ['id' => $id, 'tipo' => 'linea', 'nombre' => null, 'x' => $x, 'y' => $y, 'w' => $w, 'h' => $h, 'rotacion' => 0, 'visible' => true, 'bloqueado' => false, 'color' => $color, 'grosor_mm' => $t];
    }
}
