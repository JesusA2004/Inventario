<?php

use App\Enums\AssetStatus;
use App\Enums\MovementType;
use App\Jobs\SincronizarColaboradorPeopleJob;
use App\Models\Asset;
use App\Models\AssetType;
use App\Models\Branch;
use App\Models\Company;
use App\Models\DevolucionPorBaja;
use App\Models\Integracion\EventoSalida;
use App\Models\Integracion\IntegracionEstado;
use App\Models\ResponsiblePerson;
use App\Models\User;
use App\Services\People\PeopleOutboxSender;
use App\Services\People\PeopleSyncService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

const PEOPLE_URL = 'https://people.test/api/integracion/v1';

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    config([
        'people.activa' => true,
        'people.api_url' => PEOPLE_URL,
        'people.api_token' => 'ppl_int_prueba',
        'people.webhook_secret' => 'secreto-compartido',
        'people.crear_catalogos' => true,
    ]);
    $this->assetType = AssetType::create(['name' => 'Laptop', 'code' => 'LAP', 'active' => true]);
    $this->admin = User::factory()->create();
    $this->admin->assignRole('superadministrador');
});

function peopleColaborador(int $id, string $nombre, bool $activo = true, int $sucursal = 3, array $extra = []): array
{
    return array_merge([
        'id' => $id,
        'numero_empleado' => 'E'.$id,
        'nombres' => $nombre,
        'apellidos' => '',
        'nombre_completo' => $nombre,
        'estatus' => ['valor' => $activo ? 'activo' : 'inactivo', 'etiqueta' => $activo ? 'Activo' : 'Inactivo'],
        'activo' => $activo,
        'fecha_baja' => $activo ? null : '2026-12-05',
        'empresa' => ['id' => 1, 'nombre' => 'Corporativo Mr. Lana'],
        'sucursal' => ['id' => $sucursal, 'clave' => 'COR01', 'nombre' => 'Corporativo'],
        'puesto' => ['id' => 9, 'nombre' => 'Analista de sistemas'],
        'departamento' => ['id' => 4, 'nombre' => 'Sistemas'],
        'actualizado_en' => '2026-12-08T09:00:00-06:00',
    ], $extra);
}

/**
 * Simula la API de People. Puede llamarse varias veces en una prueba: los
 * datos se leen del contenedor en cada petición.
 */
function fakePeople(array $colaboradores, array $resultadosEventos = []): void
{
    app()->instance('people.fake.colaboradores', $colaboradores);
    app()->instance('people.fake.resultados', $resultadosEventos);

    if (app()->bound('people.fake.registrado')) {
        return;
    }
    app()->instance('people.fake.registrado', true);

    Http::fake([
        PEOPLE_URL.'/empresas*' => Http::response(['data' => [['id' => 1, 'nombre' => 'Corporativo Mr. Lana', 'razon_social' => 'Corporativo Mr Lana SA de CV', 'activo' => true]]]),
        PEOPLE_URL.'/sucursales*' => Http::response(['data' => [
            ['id' => 3, 'clave' => 'COR01', 'nombre' => 'Corporativo', 'empresa' => ['id' => 1, 'nombre' => 'Corporativo Mr. Lana'], 'ciudad' => 'Córdoba', 'estado' => 'Veracruz', 'activo' => true],
        ]]),
        PEOPLE_URL.'/colaboradores/*' => fn (HttpRequest $r) => Http::response(['data' => collect(app('people.fake.colaboradores'))->firstWhere('id', (int) basename((string) parse_url($r->url(), PHP_URL_PATH)))]),
        PEOPLE_URL.'/colaboradores*' => fn () => Http::response(['data' => app('people.fake.colaboradores'), 'meta' => ['hay_mas' => false, 'siguiente_cursor' => null, 'server_time' => '2026-12-08T10:00:00-06:00']]),
        PEOPLE_URL.'/activos/eventos' => function (HttpRequest $r) {
            if (app()->bound('people.fake.caido')) {
                return Http::response(['message' => 'caído'], 503);
            }
            $res = app('people.fake.resultados');

            return Http::response(['contrato' => 'people-activos/1', 'data' => [
                'resultados' => collect($r['eventos'])->map(fn ($e) => ['id_evento' => $e['id_evento'], 'resultado' => $res[$e['tipo']] ?? 'aplicado'])->all(),
            ]]);
        },
        PEOPLE_URL.'/*' => Http::response(['message' => 'Token inválido', 'codigo' => 'no_autenticado'], 401),
    ]);
}

test('la sincronización trae empresa, sucursal y colaboradores desde People', function () {
    fakePeople([peopleColaborador(10, 'Ana Torres'), peopleColaborador(11, 'Luis Pérez')]);

    $registro = app(PeopleSyncService::class)->sincronizar('completa', 'manual');

    expect($registro->estado)->toBe('exitosa');
    $company = Company::where('people_empresa_id', 1)->first();
    expect($company)->not->toBeNull()
        ->and($company->name)->toBe('Corporativo Mr. Lana')
        ->and($company->code)->not->toBeEmpty();

    $branch = Branch::where('people_sucursal_id', 3)->first();
    expect($branch->company_id)->toBe($company->id)->and($branch->code)->toBe('COR01');

    $ana = ResponsiblePerson::where('people_colaborador_id', 10)->first();
    expect($ana->full_name)->toBe('Ana Torres')
        ->and($ana->branch_id)->toBe($branch->id)
        ->and($ana->position)->toBe('Analista de sistemas')
        ->and($ana->numero_empleado)->toBe('E10')
        ->and($ana->active)->toBeTrue();

    expect(IntegracionEstado::obtener(PeopleSyncService::MARCA_COLABORADORES))->toBe('2026-12-08T10:00:00-06:00');
});

test('vincula empresas y responsables locales existentes en lugar de duplicarlos', function () {
    $company = Company::create(['name' => 'CORPORATIVO MR LANA', 'code' => 'CML', 'active' => true]);
    $local = ResponsiblePerson::create(['company_id' => $company->id, 'full_name' => 'Ana Torres', 'active' => true]);
    fakePeople([peopleColaborador(10, 'Ana Torres')]);

    app(PeopleSyncService::class)->sincronizar('completa', 'manual');

    expect(Company::count())->toBe(1)
        ->and($company->fresh()->people_empresa_id)->toBe(1)
        ->and($local->fresh()->people_colaborador_id)->toBe(10)
        ->and(ResponsiblePerson::count())->toBe(1);
});

test('una baja en People devuelve los activos al stock de la empresa sin responsable', function () {
    fakePeople([peopleColaborador(10, 'Ana Torres')]);
    app(PeopleSyncService::class)->sincronizar('completa', 'manual');
    $ana = ResponsiblePerson::where('people_colaborador_id', 10)->first();

    $assets = Asset::factory()->count(2)->create([
        'company_id' => $ana->company_id, 'branch_id' => $ana->branch_id,
        'asset_type_id' => $this->assetType->id, 'current_responsible_id' => $ana->id,
    ]);

    fakePeople([peopleColaborador(10, 'Ana Torres', activo: false)]);
    app(PeopleSyncService::class)->sincronizar('incremental', 'programada');

    expect($ana->fresh()->active)->toBeFalse()
        ->and($ana->fresh()->fecha_baja->toDateString())->toBe('2026-12-05');

    foreach ($assets as $asset) {
        $fresh = $asset->fresh();
        expect($fresh->current_responsible_id)->toBeNull()
            ->and($fresh->status)->toBe(AssetStatus::Almacenado)
            ->and($fresh->movements()->where('type', MovementType::Devolucion)->exists())->toBeTrue();
    }

    $devolucion = DevolucionPorBaja::first();
    expect($devolucion->estado)->toBe('pendiente')
        ->and($devolucion->activos)->toHaveCount(2)
        ->and($devolucion->folio)->toStartWith('DVB-');

    // Se avisó a People de cada devolución.
    expect(EventoSalida::where('tipo', 'devolucion')->where('colaborador_id', 10)->count())->toBe(2);

    // Una segunda sincronización no duplica la devolución.
    app(PeopleSyncService::class)->sincronizar('completa', 'programada');
    expect(DevolucionPorBaja::count())->toBe(1);
});

test('asignar un activo a un colaborador de People genera el evento y se envía', function () {
    fakePeople([peopleColaborador(10, 'Ana Torres'), peopleColaborador(11, 'Luis Pérez')]);
    app(PeopleSyncService::class)->sincronizar('completa', 'manual');
    $ana = ResponsiblePerson::where('people_colaborador_id', 10)->first();
    $luis = ResponsiblePerson::where('people_colaborador_id', 11)->first();

    $asset = Asset::factory()->create(['company_id' => $ana->company_id, 'branch_id' => $ana->branch_id, 'asset_type_id' => $this->assetType->id]);

    $asset->update(['current_responsible_id' => $ana->id]);
    $asset->update(['current_responsible_id' => $luis->id]);
    $asset->update(['serial_number' => 'SN-NUEVA']);

    $eventos = EventoSalida::orderBy('id')->get();
    expect($eventos->pluck('tipo')->all())->toBe(['asignacion', 'transferencia', 'actualizacion'])
        ->and($eventos[1]->payload['colaborador_anterior_id'])->toBe(10)
        ->and($eventos[1]->payload['activo']['id'])->toBe($asset->public_id)
        ->and($eventos[1]->payload['activo']['sucursal']['people_id'])->toBe(3)
        ->and($eventos[1]->payload['activo']['url'])->toContain($asset->public_id);

    // La cola en pruebas es síncrona: el job ya los envió al confirmar cada cambio.
    app(PeopleOutboxSender::class)->enviarPendientes();

    expect(EventoSalida::where('estado', 'enviado')->count())->toBe(3)
        ->and(EventoSalida::pluck('resultado')->unique()->all())->toBe(['aplicado']);
    Http::assertSent(fn (HttpRequest $req) => str_ends_with($req->url(), '/activos/eventos') && $req->hasHeader('Authorization', 'Bearer ppl_int_prueba'));
});

test('los eventos que People no puede aplicar quedan para revisión y los fallos de red se reintentan', function () {
    fakePeople([peopleColaborador(10, 'Ana Torres')], ['asignacion' => 'sin_colaborador']);
    app(PeopleSyncService::class)->sincronizar('completa', 'manual');
    $ana = ResponsiblePerson::where('people_colaborador_id', 10)->first();
    $asset = Asset::factory()->create(['company_id' => $ana->company_id, 'branch_id' => $ana->branch_id, 'asset_type_id' => $this->assetType->id]);
    $asset->update(['current_responsible_id' => $ana->id]);

    app(PeopleOutboxSender::class)->enviarPendientes();
    $evento = EventoSalida::first();
    expect($evento->estado)->toBe('error')->and($evento->resultado)->toBe('sin_colaborador');

    // Falla de red: se reprograma, no se pierde.
    $evento->update(['estado' => 'pendiente', 'proximo_intento_en' => null]);
    app()->instance('people.fake.caido', true);
    app(PeopleOutboxSender::class)->enviarPendientes();

    $evento->refresh();
    expect($evento->estado)->toBe('pendiente')
        ->and($evento->proximo_intento_en)->not->toBeNull()
        ->and($evento->ultimo_error)->toContain('503');
});

test('responsables locales no generan eventos hacia People', function () {
    $company = Company::create(['name' => 'Otra', 'code' => 'OTR', 'active' => true]);
    $branch = Branch::create(['company_id' => $company->id, 'name' => 'Matriz', 'code' => 'MTZ', 'active' => true]);
    $local = ResponsiblePerson::create(['company_id' => $company->id, 'full_name' => 'Externo', 'active' => true]);
    $asset = Asset::factory()->create(['company_id' => $company->id, 'branch_id' => $branch->id, 'asset_type_id' => $this->assetType->id]);

    $asset->update(['current_responsible_id' => $local->id]);

    expect(EventoSalida::count())->toBe(0);
});

test('el webhook firmado programa la sincronización del colaborador y rechaza firmas inválidas', function () {
    Queue::fake();
    $cuerpo = json_encode(['evento' => 'colaborador.baja', 'id_evento' => 'evt-1', 'colaborador_id' => 10, 'ocurrido_en' => now()->toIso8601String()]);
    $ts = (string) time();
    $firma = 'sha256='.hash_hmac('sha256', $ts.'.'.$cuerpo, 'secreto-compartido');

    $this->call('POST', '/api/integraciones/people/webhook', [], [], [], [
        'CONTENT_TYPE' => 'application/json', 'HTTP_X_PEOPLE_TIMESTAMP' => $ts, 'HTTP_X_PEOPLE_FIRMA' => 'sha256=mala',
    ], $cuerpo)->assertStatus(401);

    $this->call('POST', '/api/integraciones/people/webhook', [], [], [], [
        'CONTENT_TYPE' => 'application/json', 'HTTP_X_PEOPLE_TIMESTAMP' => (string) (time() - 3600), 'HTTP_X_PEOPLE_FIRMA' => $firma,
    ], $cuerpo)->assertStatus(401);

    $this->call('POST', '/api/integraciones/people/webhook', [], [], [], [
        'CONTENT_TYPE' => 'application/json', 'HTTP_X_PEOPLE_TIMESTAMP' => $ts, 'HTTP_X_PEOPLE_FIRMA' => $firma,
    ], $cuerpo)->assertStatus(202)->assertJson(['duplicado' => false]);

    // Reenvío del mismo evento: idempotente.
    $this->call('POST', '/api/integraciones/people/webhook', [], [], [], [
        'CONTENT_TYPE' => 'application/json', 'HTTP_X_PEOPLE_TIMESTAMP' => $ts, 'HTTP_X_PEOPLE_FIRMA' => $firma,
    ], $cuerpo)->assertStatus(202)->assertJson(['duplicado' => true]);

    Queue::assertPushed(SincronizarColaboradorPeopleJob::class, 1);
});

test('confirmar la recepción física cierra la devolución por baja', function () {
    fakePeople([peopleColaborador(10, 'Ana Torres')]);
    app(PeopleSyncService::class)->sincronizar('completa', 'manual');
    $ana = ResponsiblePerson::where('people_colaborador_id', 10)->first();
    [$a1, $a2] = Asset::factory()->count(2)->create([
        'company_id' => $ana->company_id, 'branch_id' => $ana->branch_id,
        'asset_type_id' => $this->assetType->id, 'current_responsible_id' => $ana->id,
    ]);
    fakePeople([peopleColaborador(10, 'Ana Torres', activo: false)]);
    app(PeopleSyncService::class)->sincronizar('completa', 'programada');
    $devolucion = DevolucionPorBaja::first();

    $this->actingAs($this->admin)->post("/integraciones/people/devoluciones/{$devolucion->id}/recepcion", [
        'activos' => [
            ['asset_id' => $a1->id, 'recibido' => true, 'condicion' => 'bueno'],
            ['asset_id' => $a2->id, 'recibido' => false, 'nota' => 'No lo entregó'],
        ],
    ])->assertRedirect();

    expect($devolucion->fresh()->estado)->toBe('con_faltantes')
        ->and($devolucion->fresh()->recibida_por)->toBe($this->admin->id);
});

test('el monitor exige permiso y muestra el estado', function () {
    $consulta = User::factory()->create();
    $consulta->assignRole('consulta');
    $this->actingAs($consulta)->get('/integraciones/people')->assertForbidden();

    $this->withoutVite()->actingAs($this->admin)->get('/integraciones/people')
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('integraciones/People')->where('config.activa', true));
});

test('la sincronización fallida queda registrada sin lanzar error', function () {
    Http::fake([PEOPLE_URL.'/*' => Http::response(['message' => 'Token inválido', 'codigo' => 'no_autenticado'], 401)]);

    $registro = app(PeopleSyncService::class)->sincronizar('completa', 'manual');

    expect($registro->estado)->toBe('fallida')->and($registro->error)->toContain('401');
});
