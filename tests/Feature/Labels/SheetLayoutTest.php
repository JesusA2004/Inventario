<?php

use App\Services\Labels\DefaultLabelTemplates;
use App\Services\Labels\LabelSheetRenderer;
use App\Services\Labels\LabelTemplateService;

function layoutFor(array $hoja, float $w, float $h): array
{
    $svc = app(LabelTemplateService::class);

    return $svc->layout($svc->normalizeHoja($hoja), $w, $h);
}

test('letter sheet with margins and gaps fits the expected grid', function () {
    // Carta 215.9 × 279.4. Útil: 215.9 - 2×5 = 205.9 de ancho, 279.4 - 2×8 = 263.4 de alto.
    $layout = layoutFor([
        'papel' => 'letter',
        'margen_superior' => 8, 'margen_inferior' => 8, 'margen_izquierdo' => 5, 'margen_derecho' => 5,
        'separacion_x' => 3, 'separacion_y' => 2,
    ], 60, 40);

    // ⌊(205.9 + 3) / 63⌋ = 3 columnas; ⌊(263.4 + 2) / 42⌋ = 6 filas.
    expect($layout['columns'])->toBe(3)
        ->and($layout['rows'])->toBe(6)
        ->and($layout['per_page'])->toBe(18)
        ->and($layout['fits'])->toBeTrue()
        ->and($layout['slots'][0])->toBe(['x' => 5.0, 'y' => 8.0])
        ->and($layout['slots'][1])->toBe(['x' => 68.0, 'y' => 8.0])
        ->and($layout['slots'][3])->toBe(['x' => 5.0, 'y' => 50.0])
        ->and($layout['used_w'])->toEqual(186);
});

test('an exact fit is accepted and fixed columns never exceed what fits', function () {
    // 3 × 63.5 + 2 × 2.5 = 195.5 = 215.9 - 2 × 10.2
    $exact = layoutFor(['papel' => 'letter', 'margen_izquierdo' => 10.2, 'margen_derecho' => 10.2, 'separacion_x' => 2.5], 63.5, 38.1);
    expect($exact['columns'])->toBe(3);

    $fixed = layoutFor(['papel' => 'letter', 'margen_izquierdo' => 5, 'margen_derecho' => 5, 'columnas' => 2], 40, 25);
    expect($fixed['columns'])->toBe(2)->and($fixed['clamped'])->toBeFalse();

    $tooMany = layoutFor(['papel' => 'letter', 'margen_izquierdo' => 5, 'margen_derecho' => 5, 'columnas' => 9], 40, 25);
    expect($tooMany['columns'])->toBe($tooMany['fit_columns'])->and($tooMany['clamped'])->toBeTrue();

    $none = layoutFor(['papel' => 'custom', 'ancho_mm' => 40, 'alto_mm' => 40, 'margen_izquierdo' => 10, 'margen_derecho' => 10], 30, 20);
    expect($none['fits'])->toBeFalse()->and($none['per_page'])->toBe(0);
});

test('calibration offset shifts every slot', function () {
    $layout = layoutFor(['papel' => 'a4', 'margen_superior' => 5, 'margen_izquierdo' => 5, 'desfase_x' => 1.5, 'desfase_y' => -0.5], 50, 30);
    expect($layout['slots'][0])->toBe(['x' => 6.5, 'y' => 4.5]);
});

test('the factory letter templates are centered and fill the sheet', function () {
    $svc = app(LabelTemplateService::class);
    $expected = ['Patrimonial 60 × 40' => 18, 'Compacta 40 × 25' => 50, 'Mini 25 × 25' => 70, 'Activo grande 80 × 50' => 10, 'Térmica 50 × 30' => 1];

    foreach (DefaultLabelTemplates::all() as $template) {
        $tpl = $svc->normalizeTemplate($template);
        $layout = $svc->layout($tpl['hoja'], $tpl['ancho_mm'], $tpl['alto_mm']);
        expect($layout['per_page'])->toBe($expected[$tpl['nombre']], $tpl['nombre']);
    }
});

test('start position leaves the first slots empty and overflows to a new sheet', function () {
    $svc = app(LabelTemplateService::class);
    $tpl = $svc->normalizeTemplate(DefaultLabelTemplates::all()[0]); // 18 por hoja
    $renderer = app(LabelSheetRenderer::class);

    $sheet = $renderer->build($tpl, null, ['posicion' => 18]);
    expect($sheet['pages'])->toHaveCount(1)
        ->and(collect($sheet['pages'][0])->filter(fn ($s) => $s['label'] !== null)->keys()->all())->toBe([17]);

    $assets = collect();
    $sheet = $renderer->build($tpl, null, ['posicion' => 99]); // se acota a la última posición
    expect($sheet['pages'][0][17]['label'])->not->toBeNull();
});

test('text fitting shrinks long text and keeps short text at its design size', function () {
    $svc = app(LabelTemplateService::class);

    expect($svc->fitFontPt('ABC', 30, 6, 12, 1.1, 1, 'sans', 400, false))->toEqual(12)
        ->and($svc->fitFontPt(str_repeat('MUY LARGO ', 8), 30, 6, 12, 1.1, 1, 'sans', 400, false))->toBeLessThan(6);
});

test('placeholders are resolved and empty ones are dropped cleanly', function () {
    $svc = app(LabelTemplateService::class);
    $data = ['sucursal' => 'Corporativo', 'area' => '', 'serie' => '', 'empresa' => 'MR LANA'];

    expect($svc->resolvePlaceholders('PROPIEDAD DE {empresa}', $data))->toBe('PROPIEDAD DE MR LANA')
        ->and($svc->resolvePlaceholders('{sucursal} · {area}', $data))->toBe('Corporativo')
        ->and($svc->resolvePlaceholders('Serie {serie}', $data))->toBe('')
        ->and($svc->resolvePlaceholders('{desconocido}', $data))->toBe('{desconocido}');
});
