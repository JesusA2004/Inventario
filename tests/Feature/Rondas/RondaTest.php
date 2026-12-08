<?php

use App\Enums\MovementType;
use App\Enums\RondaActivoEstado;
use App\Enums\RondaEscaneoResultado;
use App\Enums\RondaEstado;
use App\Enums\RondaRecurrencia;
use App\Models\Asset;
use App\Models\AssetMovement;
use App\Models\AssetType;
use App\Models\Branch;
use App\Models\Company;
use App\Models\Department;
use App\Models\Ronda;
use App\Models\RondaActivo;
use App\Models\RondaEscaneo;
use App\Models\User;
use App\Services\Rondas\RondaService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Carbon;

beforeEach(function () {
    $this->withoutVite();
    $this->seed(RolesAndPermissionsSeeder::class);
    config(['pdf.engine' => 'dompdf']);

    $this->company = Company::create(['name' => 'MR LANA', 'code' => 'CML', 'active' => true]);
    $this->branch = Branch::create(['company_id' => $this->company->id, 'name' => 'Corporativo', 'code' => 'CORP', 'active' => true]);
    $this->otherBranch = Branch::create(['company_id' => $this->company->id, 'name' => 'Norte', 'code' => 'NTE', 'active' => true]);
    $this->department = Department::create(['company_id' => $this->company->id, 'name' => 'Sistemas', 'code' => 'SIS', 'active' => true]);
    $this->laptop = AssetType::create(['name' => 'Laptop', 'code' => 'LAP', 'active' => true]);
    $this->monitor = AssetType::create(['name' => 'Monitor', 'code' => 'MON', 'active' => true]);

    $base = ['company_id' => $this->company->id, 'branch_id' => $this->branch->id];

    $this->laptops = Asset::factory()->count(3)->create([...$base, 'asset_type_id' => $this->laptop->id, 'department_id' => $this->department->id]);
    $this->monitors = Asset::factory()->count(2)->create([...$base, 'asset_type_id' => $this->monitor->id]);
    // Fuera del alcance: no está en inventario y otro está en otra sucursal.
    Asset::factory()->create([...$base, 'asset_type_id' => $this->laptop->id, 'in_inventory' => false]);
    $this->foreignAsset = Asset::factory()->create([
        'company_id' => $this->company->id,
        'branch_id' => $this->otherBranch->id,
        'asset_type_id' => $this->laptop->id,
    ]);

    $this->admin = User::factory()->create();
    $this->admin->assignRole('sistemas');

    $this->rondero = User::factory()->create();
    $this->rondero->assignRole('rondas');

    $this->otroRondero = User::factory()->create();
    $this->otroRondero->assignRole('rondas');
});

function crearRonda(array $extra = []): Ronda
{
    $test = test();

    return app(RondaService::class)->crear([
        'company_id' => $test->company->id,
        'branch_id' => $test->branch->id,
        'responsable_id' => $test->rondero->id,
        'programada_para' => today()->toDateString(),
        'recurrencia' => 'ninguna',
        ...$extra,
    ], $test->admin);
}

test('crear una ronda toma la foto de los activos esperados del alcance', function () {
    $this->actingAs($this->admin)->post('/rondas', [
        'company_id' => $this->company->id,
        'branch_id' => $this->branch->id,
        'responsable_id' => $this->rondero->id,
        'programada_para' => today()->toDateString(),
        'recurrencia' => 'semanal',
    ])->assertRedirect();

    $ronda = Ronda::query()->firstOrFail();

    expect($ronda->folio)->toBe('RON-'.str_pad((string) $ronda->id, 6, '0', STR_PAD_LEFT))
        ->and($ronda->estado)->toBe(RondaEstado::Programada)
        ->and($ronda->recurrencia)->toBe(RondaRecurrencia::Semanal)
        ->and($ronda->total_esperados)->toBe(5)
        ->and($ronda->activos()->where('estado', RondaActivoEstado::Pendiente)->count())->toBe(5)
        ->and($ronda->created_by)->toBe($this->admin->id);
});

test('el alcance se puede limitar por área y por tipo de activo', function () {
    expect(crearRonda(['department_id' => $this->department->id])->total_esperados)->toBe(3)
        ->and(crearRonda(['asset_type_ids' => [$this->monitor->id]])->total_esperados)->toBe(2);

    $this->actingAs($this->admin)
        ->getJson("/rondas/conteo-esperado?company_id={$this->company->id}&branch_id={$this->branch->id}&tipos={$this->laptop->id}")
        ->assertOk()
        ->assertJsonPath('total', 3);
});

test('la sucursal debe pertenecer a la empresa', function () {
    $otra = Company::create(['name' => 'Otra', 'code' => 'OTR', 'active' => true]);

    $this->actingAs($this->admin)->post('/rondas', [
        'company_id' => $otra->id,
        'branch_id' => $this->branch->id,
        'responsable_id' => $this->rondero->id,
        'programada_para' => today()->toDateString(),
        'recurrencia' => 'ninguna',
    ])->assertSessionHasErrors('branch_id');
});

test('escanear un activo esperado lo verifica y deja rastro de quién lo escaneó', function () {
    $ronda = crearRonda();
    $asset = $this->laptops->first();

    $this->actingAs($this->rondero)
        ->postJson("/rondas/{$ronda->id}/escanear", [
            'valor' => "https://inventario.test/a/{$asset->public_id}",
            'lat' => 19.4326,
            'lng' => -99.1332,
            'precision' => 12.5,
        ])
        ->assertOk()
        ->assertJsonPath('resultado', 'verificado')
        ->assertJsonPath('ronda.totales.escaneados', 1)
        ->assertJsonPath('activo.escaneado_por', $this->rondero->name);

    $ronda->refresh();
    $item = $ronda->activos()->where('asset_id', $asset->id)->firstOrFail();

    expect($ronda->estado)->toBe(RondaEstado::EnCurso)
        ->and($ronda->iniciada_en)->not->toBeNull()
        ->and($item->estado)->toBe(RondaActivoEstado::Verificado)
        ->and($item->escaneado_por)->toBe($this->rondero->id)
        ->and($item->lat)->toBe(19.4326);

    $log = RondaEscaneo::query()->sole();
    expect($log->user_id)->toBe($this->rondero->id)
        ->and($log->asset_id)->toBe($asset->id)
        ->and($log->resultado)->toBe(RondaEscaneoResultado::Verificado);

    $movement = AssetMovement::query()->where('asset_id', $asset->id)->sole();
    expect($movement->type)->toBe(MovementType::Revision)
        ->and($movement->comment)->toBe("Verificado en ronda {$ronda->folio}")
        ->and($asset->fresh()->last_reviewed_at?->toDateString())->toBe(today()->toDateString());
});

test('escanear de nuevo el mismo activo es idempotente y se registra como duplicado', function () {
    $ronda = crearRonda();
    $asset = $this->laptops->first();

    $this->actingAs($this->rondero)->postJson("/rondas/{$ronda->id}/escanear", ['valor' => $asset->public_id])
        ->assertJsonPath('resultado', 'verificado');
    $this->actingAs($this->rondero)->postJson("/rondas/{$ronda->id}/escanear", ['valor' => $asset->public_id])
        ->assertOk()
        ->assertJsonPath('resultado', 'duplicado')
        ->assertJsonPath('ronda.totales.escaneados', 1);

    expect(RondaEscaneo::query()->pluck('resultado')->map->value->all())->toBe(['verificado', 'duplicado'])
        ->and(AssetMovement::query()->where('asset_id', $asset->id)->count())->toBe(1);
});

test('un activo fuera del alcance se agrega como fuera de ruta', function () {
    $ronda = crearRonda();

    $this->actingAs($this->rondero)->postJson("/rondas/{$ronda->id}/escanear", ['valor' => $this->foreignAsset->public_id])
        ->assertOk()
        ->assertJsonPath('resultado', 'fuera_de_ruta')
        ->assertJsonPath('ronda.totales.fuera_de_ruta', 1)
        ->assertJsonPath('ronda.totales.escaneados', 0);

    $item = RondaActivo::query()->where('asset_id', $this->foreignAsset->id)->sole();
    expect($item->esperado)->toBeFalse()
        ->and($item->estado)->toBe(RondaActivoEstado::FueraDeRuta)
        ->and(RondaEscaneo::query()->sole()->resultado)->toBe(RondaEscaneoResultado::FueraDeRuta);
});

test('un código desconocido se registra como no reconocido sin error', function () {
    $ronda = crearRonda();

    $this->actingAs($this->rondero)->postJson("/rondas/{$ronda->id}/escanear", ['valor' => 'texto cualquiera ¿?'])
        ->assertOk()
        ->assertJsonPath('resultado', 'no_reconocido');

    $log = RondaEscaneo::query()->sole();
    expect($log->user_id)->toBe($this->rondero->id)
        ->and($log->asset_id)->toBeNull()
        ->and($log->valor_leido)->toBe('texto cualquiera ¿?');
});

test('la captura manual acepta el código interno', function () {
    $ronda = crearRonda();
    $asset = $this->monitors->first();

    $this->actingAs($this->rondero)->postJson("/rondas/{$ronda->id}/escanear", [
        'valor' => $asset->internal_code,
        'origen' => 'manual',
    ])->assertJsonPath('resultado', 'verificado');

    expect(RondaEscaneo::query()->sole()->origen)->toBe('manual');
});

test('en una ronda cerrada la lectura se registra como ronda cerrada', function () {
    $ronda = crearRonda();
    app(RondaService::class)->completar($ronda);

    $this->actingAs($this->rondero)->postJson("/rondas/{$ronda->id}/escanear", ['valor' => $this->laptops->first()->public_id])
        ->assertOk()
        ->assertJsonPath('resultado', 'ronda_cerrada');

    expect(RondaEscaneo::query()->sole()->resultado)->toBe(RondaEscaneoResultado::RondaCerrada);
});

test('solo el responsable asignado puede escanear en su ronda', function () {
    $ronda = crearRonda();
    $asset = $this->laptops->first();

    $this->actingAs($this->otroRondero)->postJson("/rondas/{$ronda->id}/escanear", ['valor' => $asset->public_id])
        ->assertForbidden();
    $this->actingAs($this->otroRondero)->get("/rondas/{$ronda->id}/ejecutar")->assertForbidden();

    $consulta = User::factory()->create();
    $consulta->assignRole('consulta');
    $this->actingAs($consulta)->postJson("/rondas/{$ronda->id}/escanear", ['valor' => $asset->public_id])
        ->assertForbidden();

    // Quien gestiona rondas sí puede apoyar en la ejecución.
    $this->actingAs($this->admin)->postJson("/rondas/{$ronda->id}/escanear", ['valor' => $asset->public_id])
        ->assertOk()
        ->assertJsonPath('resultado', 'verificado');

    expect(RondaEscaneo::query()->count())->toBe(1);
});

test('quien solo realiza rondas ve únicamente las suyas', function () {
    $mia = crearRonda();
    $ajena = crearRonda(['responsable_id' => $this->otroRondero->id]);

    $this->actingAs($this->rondero)->get('/rondas')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('rondas/Index')
            ->has('rondas.data', 1)
            ->where('rondas.data.0.id', $mia->id)
            ->has('misRondasHoy', 1));

    $this->actingAs($this->rondero)->get("/rondas/{$ajena->id}")->assertForbidden();
    $this->actingAs($this->rondero)->get("/rondas/{$mia->id}")->assertOk();
});

test('las marcas manuales exigen comentario para incidencias y quedan en la bitácora', function () {
    $ronda = crearRonda();
    $item = $ronda->activos()->firstOrFail();

    $this->actingAs($this->rondero)->postJson("/rondas/{$ronda->id}/activos/{$item->id}/marcar", ['estado' => 'con_incidencia'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('comentario');

    $this->actingAs($this->rondero)->postJson("/rondas/{$ronda->id}/activos/{$item->id}/marcar", [
        'estado' => 'con_incidencia',
        'comentario' => 'Pantalla estrellada',
    ])->assertOk()->assertJsonPath('activo.estado.value', 'con_incidencia');

    expect(RondaEscaneo::query()->sole()->resultado)->toBe(RondaEscaneoResultado::MarcadoIncidencia)
        ->and($ronda->fresh()->total_escaneados)->toBe(1);
});

test('un activo de otra ronda no se puede marcar desde esta', function () {
    $ronda = crearRonda();
    $otra = crearRonda();
    $itemAjeno = $otra->activos()->firstOrFail();

    $this->actingAs($this->rondero)->postJson("/rondas/{$ronda->id}/activos/{$itemAjeno->id}/marcar", ['estado' => 'no_localizado'])
        ->assertNotFound();
});

test('la condición dañada convierte la verificación en incidencia', function () {
    $ronda = crearRonda();
    $asset = $this->laptops->first();

    $this->actingAs($this->rondero)->postJson("/rondas/{$ronda->id}/escanear", ['valor' => $asset->public_id]);
    $item = $ronda->activos()->where('asset_id', $asset->id)->firstOrFail();

    $this->actingAs($this->rondero)->postJson("/rondas/{$ronda->id}/activos/{$item->id}/condicion", [
        'condicion' => 'danado',
        'comentario' => 'Bisagra rota',
    ])->assertOk()
        ->assertJsonPath('activo.estado.value', 'con_incidencia')
        ->assertJsonPath('activo.condicion.value', 'danado');
});

test('completar marca los pendientes como no localizados y programa la siguiente ronda de la serie', function () {
    Carbon::setTestNow('2026-12-08 10:00:00');

    $ronda = crearRonda(['recurrencia' => 'semanal', 'fecha_limite' => '2026-12-09', 'hora_inicio_programada' => '09:30']);
    $asset = $this->laptops->first();

    $this->actingAs($this->rondero)->postJson("/rondas/{$ronda->id}/escanear", ['valor' => $asset->public_id]);
    $this->actingAs($this->rondero)->post("/rondas/{$ronda->id}/completar")->assertRedirect("/rondas/{$ronda->id}");

    $ronda->refresh();
    expect($ronda->estado)->toBe(RondaEstado::Completada)
        ->and($ronda->completada_en)->not->toBeNull()
        ->and($ronda->total_escaneados)->toBe(1)
        ->and($ronda->total_no_localizados)->toBe(4)
        ->and($ronda->activos()->where('estado', RondaActivoEstado::Pendiente)->count())->toBe(0);

    $siguiente = Ronda::query()->where('ronda_origen_id', $ronda->id)->sole();
    expect($siguiente->programada_para->toDateString())->toBe('2026-12-15')
        ->and($siguiente->fecha_limite?->toDateString())->toBe('2026-12-16')
        ->and($siguiente->responsable_id)->toBe($this->rondero->id)
        ->and($siguiente->estado)->toBe(RondaEstado::Programada)
        ->and($siguiente->total_esperados)->toBe(5)
        ->and($siguiente->recurrencia)->toBe(RondaRecurrencia::Semanal);

    // Completar no se puede repetir y no duplica la serie.
    $this->actingAs($this->rondero)->post("/rondas/{$ronda->id}/completar");
    expect(Ronda::query()->count())->toBe(2);

    Carbon::setTestNow();
});

test('el comando marca como vencidas las rondas fuera de plazo', function () {
    Carbon::setTestNow('2026-12-08 10:00:00');

    $vencidaSinLimite = crearRonda(['programada_para' => '2026-12-08']);
    $vencidaConLimite = crearRonda(['programada_para' => '2026-12-08', 'fecha_limite' => '2026-12-10']);
    $vigente = crearRonda(['programada_para' => '2026-12-08', 'fecha_limite' => '2026-12-12']);
    $completada = crearRonda(['programada_para' => '2026-12-08']);
    app(RondaService::class)->completar($completada);
    $recurrente = crearRonda(['programada_para' => '2026-12-08', 'recurrencia' => 'diaria']);

    Carbon::setTestNow('2026-12-11 00:15:00');

    $this->artisan('rondas:marcar-vencidas')->assertSuccessful();

    expect($vencidaSinLimite->fresh()->estado)->toBe(RondaEstado::Vencida)
        ->and($vencidaConLimite->fresh()->estado)->toBe(RondaEstado::Vencida)
        ->and($vigente->fresh()->estado)->toBe(RondaEstado::Programada)
        ->and($completada->fresh()->estado)->toBe(RondaEstado::Completada)
        ->and($recurrente->fresh()->estado)->toBe(RondaEstado::Vencida);

    // La serie diaria continúa desde hoy, sin crear rondas que nacen vencidas.
    $siguiente = Ronda::query()->where('ronda_origen_id', $recurrente->id)->sole();
    expect($siguiente->programada_para->toDateString())->toBe('2026-12-11');

    // Una ronda vencida todavía se puede ejecutar (tarde).
    $this->actingAs($this->rondero)->postJson("/rondas/{$vencidaSinLimite->id}/escanear", ['valor' => $this->laptops->first()->public_id])
        ->assertJsonPath('resultado', 'verificado');

    Carbon::setTestNow();
});

test('cancelar exige motivo y permiso de gestión', function () {
    $ronda = crearRonda();

    $this->actingAs($this->rondero)->post("/rondas/{$ronda->id}/cancelar", ['motivo' => 'No aplica'])->assertForbidden();
    $this->actingAs($this->admin)->post("/rondas/{$ronda->id}/cancelar", [])->assertSessionHasErrors('motivo');
    $this->actingAs($this->admin)->post("/rondas/{$ronda->id}/cancelar", ['motivo' => 'Sucursal cerrada por inventario'])->assertRedirect();

    $ronda->refresh();
    expect($ronda->estado)->toBe(RondaEstado::Cancelada)
        ->and($ronda->motivo_cancelacion)->toBe('Sucursal cerrada por inventario');
});

test('el reporte PDF se descarga', function () {
    $ronda = crearRonda();
    $this->actingAs($this->rondero)->postJson("/rondas/{$ronda->id}/escanear", ['valor' => $this->laptops->first()->public_id]);
    $this->actingAs($this->rondero)->postJson("/rondas/{$ronda->id}/escanear", ['valor' => 'XYZ-NO-EXISTE']);

    $response = $this->actingAs($this->admin)->get("/rondas/{$ronda->id}/pdf");

    $response->assertOk()->assertHeader('Content-Type', 'application/pdf');
    expect(substr((string) $response->getContent(), 0, 4))->toBe('%PDF');
});

test('el rol de consulta puede ver rondas pero no crearlas', function () {
    $consulta = User::factory()->create();
    $consulta->assignRole('consulta');
    $ronda = crearRonda();

    $this->actingAs($consulta)->get('/rondas')->assertOk();
    $this->actingAs($consulta)->get("/rondas/{$ronda->id}")->assertOk();
    $this->actingAs($consulta)->get('/rondas/crear')->assertForbidden();
    $this->actingAs($consulta)->post('/rondas', [
        'company_id' => $this->company->id,
        'branch_id' => $this->branch->id,
        'responsable_id' => $this->rondero->id,
        'programada_para' => today()->toDateString(),
        'recurrencia' => 'ninguna',
    ])->assertForbidden();

    expect(Ronda::query()->count())->toBe(1);
});

test('las páginas principales cargan', function () {
    $ronda = crearRonda();

    $this->actingAs($this->admin)->get('/rondas/crear')->assertOk()
        ->assertInertia(fn ($page) => $page->component('rondas/Create')->has('responsables'));
    $this->actingAs($this->admin)->get('/rondas?vista=calendario&mes=2026-12')->assertOk()
        ->assertInertia(fn ($page) => $page->component('rondas/Index')->has('calendario', 1));
    $this->actingAs($this->rondero)->get("/rondas/{$ronda->id}/ejecutar")->assertOk()
        ->assertInertia(fn ($page) => $page->component('rondas/Ejecutar')->has('activos', 5));
    $this->actingAs($this->admin)->get("/rondas/{$ronda->id}")->assertOk()
        ->assertInertia(fn ($page) => $page->component('rondas/Show')->has('activos', 5));
});
