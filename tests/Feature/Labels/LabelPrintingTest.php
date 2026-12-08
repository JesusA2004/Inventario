<?php

use App\Models\ImpresionEtiqueta;
use App\Models\PlantillaEtiqueta;
use App\Services\Qr\StyledQrRenderer;
use App\Services\QrCodeService;

require_once __DIR__.'/LabelTestHelpers.php';

beforeEach(function () {
    config(['pdf.engine' => 'dompdf']);
    $this->setup = labelsSetup(3);
    $this->assets = $this->setup['assets'];
    $this->plantilla = PlantillaEtiqueta::where('es_predeterminada', true)->firstOrFail();
    $this->ids = collect($this->assets)->pluck('public_id')->implode(',');
});

test('the print page renders every asset with its own QR and resolved placeholders', function () {
    $user = userWith('imprimir-etiquetas');

    $response = $this->actingAs($user)->get("/etiquetas/imprimir?plantilla={$this->plantilla->id}&activos={$this->ids}")
        ->assertOk()
        ->assertSee('@page { size: 215.9mm 279.4mm; margin: 0; }', false)
        ->assertSee('PROPIEDAD DE MR LANA')
        ->assertDontSee('{codigo}')
        ->assertDontSee('{empresa}');

    $html = $response->getContent();
    $qr = app(QrCodeService::class);

    foreach ($this->assets as $asset) {
        expect($html)->toContain($asset->internal_code)->toContain($asset->name);

        // Cada QR va embebido como SVG en base64 y codifica la URL pública
        // del activo; se verifica regenerando el SVG con el mismo estilo.
        $svg = app(StyledQrRenderer::class)->svg($qr->publicUrl($asset), $this->plantilla->diseno['qr']);
        expect($html)->toContain(base64_encode($svg));
    }

    // La página de impresión no registra nada hasta que se pulsa «Imprimir».
    expect(ImpresionEtiqueta::count())->toBe(0);
});

test('pressing print on the html page logs the impression with its start position', function () {
    $user = userWith('imprimir-etiquetas');

    $this->actingAs($user)->postJson('/etiquetas/impresiones', [
        'plantilla' => $this->plantilla->id,
        'activos' => $this->ids,
        'copias' => 2,
        'posicion' => 5,
        'formato' => 'html',
    ])->assertCreated();

    $log = ImpresionEtiqueta::sole();
    expect($log->user_id)->toBe($user->id)
        ->and($log->formato)->toBe('html')
        ->and($log->posicion_inicial)->toBe(5)
        ->and($log->copias)->toBe(2)
        ->and($log->cantidad)->toBe(6)
        ->and($log->activos)->toEqualCanonicalizing(collect($this->assets)->pluck('public_id')->all())
        ->and($log->plantilla_snapshot['nombre'])->toBe($this->plantilla->nombre);
});

test('the start position skips used slots on the first sheet', function () {
    $user = userWith('imprimir-etiquetas');
    $asset = $this->assets[0];

    $html = $this->actingAs($user)->get("/etiquetas/imprimir?plantilla={$this->plantilla->id}&activos={$asset->public_id}&posicion=4")
        ->assertOk()->getContent();

    // Patrimonial 60×40: 3 columnas, márgenes 14.9 / 12.2, separación 3.
    // La posición 4 es la primera de la segunda fila.
    expect(substr_count($html, 'class="label"'))->toBe(1)
        ->and($html)->toContain('class="label" style="left:14.9mm;top:55.2mm;')
        ->and(substr_count($html, 'Ya usada'))->toBe(3);
});

test('the pdf endpoint returns a pdf and logs it', function () {
    $user = userWith('imprimir-etiquetas');

    $response = $this->actingAs($user)->get("/etiquetas/imprimir/pdf?plantilla={$this->plantilla->id}&activos={$this->ids}&posicion=2");

    $response->assertOk()->assertHeader('Content-Type', 'application/pdf');
    expect(substr($response->getContent(), 0, 4))->toBe('%PDF');

    $log = ImpresionEtiqueta::sole();
    expect($log->formato)->toBe('pdf')->and($log->posicion_inicial)->toBe(2)->and($log->cantidad)->toBe(3);
});

test('single label mode makes one page per label sized like the label', function () {
    $user = userWith('imprimir-etiquetas');

    $html = $this->actingAs($user)->get("/etiquetas/imprimir?plantilla={$this->plantilla->id}&activos={$this->ids}&modo=etiqueta&copias=2")
        ->assertOk()
        ->assertSee('@page { size: 60mm 40mm; margin: 0; }', false)
        ->getContent();

    expect(substr_count($html, '<section class="page"'))->toBe(6);
});

test('the zpl export contains a native QR and the asset code', function () {
    $user = userWith('imprimir-etiquetas');
    $asset = $this->assets[0];

    $response = $this->actingAs($user)->get("/etiquetas/imprimir/zpl?plantilla={$this->plantilla->id}&activos={$asset->public_id}&dpi=203");
    $response->assertOk();
    $zpl = $response->getContent();

    expect($zpl)->toContain('^XA')
        ->toContain('^PW480') // 60 mm × 8 puntos/mm
        ->toContain('^BQN,2,')
        ->toContain(app(QrCodeService::class)->publicUrl($asset))
        ->toContain($asset->internal_code)
        ->toContain('^XZ');
    expect(ImpresionEtiqueta::sole()->formato)->toBe('zpl');
});

test('the svg export returns a vector label in millimetres', function () {
    $user = userWith('imprimir-etiquetas');
    $asset = $this->assets[0];

    $response = $this->actingAs($user)->get("/etiquetas/imprimir/svg?plantilla={$this->plantilla->id}&activos={$asset->public_id}");
    $response->assertOk()->assertHeader('Content-Type', 'image/svg+xml');

    expect($response->getContent())->toContain('width="60mm" height="40mm" viewBox="0 0 60 40"')
        ->toContain($asset->internal_code);

    $this->actingAs($user)->get("/etiquetas/imprimir/svg?plantilla={$this->plantilla->id}&activos={$this->ids}")
        ->assertOk()->assertHeader('Content-Type', 'application/zip');
});

test('a reprint keeps the original snapshot and the reason', function () {
    $user = userWith('imprimir-etiquetas');
    $this->actingAs($user)->get("/etiquetas/imprimir/pdf?plantilla={$this->plantilla->id}&activos={$this->ids}");
    $original = ImpresionEtiqueta::sole();

    // La plantilla cambia después de imprimir.
    $this->plantilla->update(['nombre' => 'Cambiada']);

    $this->actingAs($user)->get("/etiquetas/imprimir/pdf?reimpresion_de={$original->id}&activos={$this->assets[0]->public_id}&motivo=".urlencode('Etiqueta dañada'))
        ->assertOk();

    $reprint = ImpresionEtiqueta::latest('id')->first();
    expect($reprint->reimpresion_de_id)->toBe($original->id)
        ->and($reprint->motivo)->toBe('Etiqueta dañada')
        ->and($reprint->plantilla_snapshot['nombre'])->toBe($original->plantilla_snapshot['nombre']);

    $this->actingAs($user)->get('/etiquetas/bitacora')->assertOk()
        ->assertInertia(fn ($page) => $page->component('etiquetas/Bitacora')->has('impresiones.data', 2));
});

test('printing requires the print permission and at least one asset', function () {
    $viewer = userWith('ver-activos');
    $this->actingAs($viewer)->get("/etiquetas/imprimir?activos={$this->ids}")->assertForbidden();
    $this->actingAs($viewer)->get('/etiquetas/bitacora')->assertForbidden();

    $printer = userWith('imprimir-etiquetas');
    $this->actingAs($printer)->getJson('/etiquetas/imprimir/pdf')->assertUnprocessable()->assertJsonValidationErrors('activos');
});

test('the print center preselects assets from the query string', function () {
    $user = userWith('ver-activos', 'imprimir-etiquetas');
    $asset = $this->assets[1];

    $this->actingAs($user)->get("/etiquetas?activos={$asset->public_id}")
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('etiquetas/Index')
            ->has('preseleccion', 1)
            ->where('preseleccion.0.public_id', $asset->public_id)
            ->where('preseleccion.0.label_data.codigo', $asset->internal_code)
            ->has('plantillas', 5));
});
