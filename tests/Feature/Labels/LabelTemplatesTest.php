<?php

use App\Models\PlantillaEtiqueta;
use App\Services\Labels\DefaultLabelTemplates;
use App\Services\Labels\LabelTemplateService;
use Database\Seeders\PlantillasEtiquetaSeeder;

require_once __DIR__.'/LabelTestHelpers.php';

beforeEach(function () {
    $this->setup = labelsSetup();
});

function templatePayload(array $overrides = []): array
{
    $base = DefaultLabelTemplates::all()[0];

    return array_merge([
        'nombre' => 'Mi plantilla',
        'descripcion' => 'Prueba',
        'ancho_mm' => 60,
        'alto_mm' => 40,
        'radio_mm' => 2,
        'diseno' => $base['diseno'],
        'hoja' => $base['hoja'],
        'activo' => true,
    ], $overrides);
}

test('the seeder creates the factory templates with exactly one default', function () {
    expect(PlantillaEtiqueta::count())->toBe(count(DefaultLabelTemplates::all()))
        ->and(PlantillaEtiqueta::where('es_predeterminada', true)->count())->toBe(1);

    // Idempotente: correrlo otra vez no duplica nada.
    $this->seed(PlantillasEtiquetaSeeder::class);
    expect(PlantillaEtiqueta::count())->toBe(count(DefaultLabelTemplates::all()));
});

test('a designer can list, create, update, duplicate, set default and delete templates', function () {
    $user = userWith('disenar-etiquetas');

    $this->actingAs($user)->get('/etiquetas/plantillas')->assertOk()
        ->assertInertia(fn ($page) => $page->component('etiquetas/plantillas/Index')->has('plantillas', 5));
    $this->actingAs($user)->get('/etiquetas/plantillas/crear')->assertOk()
        ->assertInertia(fn ($page) => $page->component('etiquetas/plantillas/Disenador')->where('esNueva', true));

    $this->actingAs($user)->post('/etiquetas/plantillas', templatePayload())->assertRedirect();
    $plantilla = PlantillaEtiqueta::where('nombre', 'Mi plantilla')->firstOrFail();
    expect($plantilla->created_by)->toBe($user->id)
        ->and($plantilla->diseno['elements'])->not->toBeEmpty();

    $this->actingAs($user)->get("/etiquetas/plantillas/{$plantilla->id}/editar")->assertOk();

    $this->actingAs($user)->put("/etiquetas/plantillas/{$plantilla->id}", templatePayload(['nombre' => 'Renombrada', 'ancho_mm' => 70]))
        ->assertRedirect("/etiquetas/plantillas/{$plantilla->id}/editar");
    expect($plantilla->fresh()->nombre)->toBe('Renombrada')->and($plantilla->fresh()->ancho_mm)->toBe(70.0);

    $this->actingAs($user)->post("/etiquetas/plantillas/{$plantilla->id}/duplicar")->assertRedirect();
    expect(PlantillaEtiqueta::where('nombre', 'Renombrada (copia)')->where('es_predeterminada', false)->exists())->toBeTrue();

    $this->actingAs($user)->post("/etiquetas/plantillas/{$plantilla->id}/predeterminada")->assertRedirect();
    expect($plantilla->fresh()->es_predeterminada)->toBeTrue()
        ->and(PlantillaEtiqueta::where('es_predeterminada', true)->count())->toBe(1);

    // La predeterminada no se puede eliminar; otra sí.
    $this->actingAs($user)->delete("/etiquetas/plantillas/{$plantilla->id}");
    expect(PlantillaEtiqueta::find($plantilla->id))->not->toBeNull();

    $copy = PlantillaEtiqueta::where('nombre', 'Renombrada (copia)')->firstOrFail();
    $this->actingAs($user)->delete("/etiquetas/plantillas/{$copy->id}")->assertRedirect('/etiquetas/plantillas');
    expect(PlantillaEtiqueta::find($copy->id))->toBeNull();
});

test('users without the design permission cannot manage templates', function () {
    $user = userWith('ver-activos', 'imprimir-etiquetas');
    $plantilla = PlantillaEtiqueta::first();

    $this->actingAs($user)->get('/etiquetas/plantillas')->assertForbidden();
    $this->actingAs($user)->get('/etiquetas/plantillas/crear')->assertForbidden();
    $this->actingAs($user)->post('/etiquetas/plantillas', templatePayload())->assertForbidden();
    $this->actingAs($user)->put("/etiquetas/plantillas/{$plantilla->id}", templatePayload())->assertForbidden();
    $this->actingAs($user)->delete("/etiquetas/plantillas/{$plantilla->id}")->assertForbidden();

    // La vista previa del QR sí la necesita quien imprime.
    $this->actingAs($user)->post('/etiquetas/plantillas/vista-previa-qr', ['qr' => ['module' => 'dots']])
        ->assertOk()->assertHeader('Content-Type', 'image/svg+xml');

    $this->actingAs(userWith())->post('/etiquetas/plantillas/vista-previa-qr', [])->assertForbidden();
});

test('template json is clamped to sane limits on save', function () {
    $user = userWith('disenar-etiquetas');

    $diseno = [
        'fondo' => 'red; background:url(x)',
        'qr' => ['module' => 'hexagon', 'eye_frame' => 'leaf', 'foreground' => '#123456', 'quiet_zone' => 50],
        'elements' => [
            ['id' => 'a', 'tipo' => 'texto', 'x' => -500, 'y' => 999, 'w' => 900, 'h' => 0, 'contenido' => '{codigo}', 'tamano_pt' => 500, 'peso' => 950, 'familia' => 'comic', 'max_lineas' => 40, 'rotacion' => 45],
            ['id' => 'a', 'tipo' => 'qr', 'x' => 2, 'y' => 2, 'w' => 20, 'h' => 30],
            ['tipo' => 'script', 'x' => 1],
            ['tipo' => 'logo', 'fuente' => 'personalizado', 'src' => 'javascript:alert(1)'],
        ],
    ];
    $hoja = ['papel' => 'letter', 'ancho_mm' => 5, 'margen_superior' => -3, 'margen_izquierdo' => 900, 'separacion_x' => 100, 'columnas' => 99, 'desfase_x' => 40];

    $this->actingAs($user)->post('/etiquetas/plantillas', templatePayload([
        'nombre' => 'Clamp', 'ancho_mm' => 5, 'alto_mm' => 500, 'radio_mm' => 90, 'diseno' => $diseno, 'hoja' => $hoja,
    ]))->assertRedirect();

    $p = PlantillaEtiqueta::where('nombre', 'Clamp')->firstOrFail();
    $els = $p->diseno['elements'];

    expect($p->ancho_mm)->toBe(LabelTemplateService::MIN_LABEL_MM)
        ->and($p->alto_mm)->toBe(LabelTemplateService::MAX_LABEL_MM)
        ->and($p->radio_mm)->toBe(7.5)
        ->and($p->diseno['fondo'])->toBe('#ffffff')
        ->and($p->diseno['qr']['module'])->toBe('square')
        ->and($p->diseno['qr']['eye_frame'])->toBe('leaf')
        ->and($p->diseno['qr']['quiet_zone'])->toBe(6)
        ->and($els)->toHaveCount(3)
        ->and($els[0]['tamano_pt'])->toEqual(72)
        ->and($els[0]['peso'])->toBe(400)
        ->and($els[0]['familia'])->toBe('sans')
        ->and($els[0]['max_lineas'])->toBe(6)
        ->and($els[0]['rotacion'])->toBe(0)
        ->and($els[0]['w'])->toEqual(LabelTemplateService::MAX_LABEL_MM)
        ->and($els[0]['h'])->toEqual(1)
        ->and($els[1]['id'])->not->toBe('a')
        ->and($els[1]['w'])->toEqual($els[1]['h'])
        ->and($els[2]['src'])->toBeNull()
        ->and($p->hoja['ancho_mm'])->toBe(215.9)
        ->and($p->hoja['margen_superior'])->toEqual(0)
        ->and($p->hoja['margen_izquierdo'])->toEqual(60)
        ->and($p->hoja['separacion_x'])->toEqual(40)
        ->and($p->hoja['columnas'])->toBe(30)
        ->and($p->hoja['desfase_x'])->toEqual(10);
});

test('template validation rejects missing required data', function () {
    $this->actingAs(userWith('disenar-etiquetas'))
        ->post('/etiquetas/plantillas', ['nombre' => '', 'diseno' => 'x'])
        ->assertSessionHasErrors(['nombre', 'ancho_mm', 'alto_mm', 'diseno', 'hoja']);
});

test('the designer can preview an unsaved template as a full sheet', function () {
    $template = DefaultLabelTemplates::all()[1];

    $this->actingAs(userWith('disenar-etiquetas'))
        ->post('/etiquetas/plantillas/vista-previa', ['plantilla' => json_encode($template)])
        ->assertOk()
        ->assertSee('CML-EC-0042', false) // datos de ejemplo
        ->assertSee('@page { size: 215.9mm 279.4mm', false);
});
