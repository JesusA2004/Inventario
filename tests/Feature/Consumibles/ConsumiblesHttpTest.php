<?php

use App\Models\Almacen;
use App\Models\Company;
use App\Models\Consumible;
use App\Models\ConsumibleExistencia;
use App\Models\MovimientoConsumible;
use App\Models\ResponsiblePerson;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    $this->withoutVite();

    $this->admin = User::factory()->create();
    $this->admin->assignRole('superadministrador');

    $this->company = Company::create(['name' => 'MR LANA', 'code' => 'CML', 'active' => true]);
    $this->almacen = Almacen::create(['company_id' => $this->company->id, 'nombre' => 'Bodega central', 'clave' => 'BOD', 'activo' => true]);
    $this->almacenB = Almacen::create(['company_id' => $this->company->id, 'nombre' => 'Sucursal norte', 'clave' => 'NTE', 'activo' => true]);
    $this->consumible = Consumible::create([
        'company_id' => $this->company->id,
        'sku' => 'TONER-85A',
        'nombre' => 'Tóner HP 85A',
        'unidad' => 'pieza',
        'stock_minimo' => 2,
        'activo' => true,
    ]);
});

function stockHttp(Consumible $consumible, Almacen $almacen): float
{
    return (float) ConsumibleExistencia::query()->where('consumible_id', $consumible->id)->where('almacen_id', $almacen->id)->value('cantidad');
}

test('las páginas de consumibles se muestran a quien puede verlas', function () {
    $this->actingAs($this->admin)->get('/consumibles')->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('consumibles/Index')->has('consumibles.data', 1));
    $this->actingAs($this->admin)->get("/consumibles/{$this->consumible->public_id}")->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('consumibles/Show')->where('consumible.sku', 'TONER-85A'));
    $this->actingAs($this->admin)->get('/consumibles/crear')->assertOk()->assertInertia(fn (Assert $page) => $page->component('consumibles/Create'));
    $this->actingAs($this->admin)->get("/consumibles/{$this->consumible->public_id}/editar")->assertOk()->assertInertia(fn (Assert $page) => $page->component('consumibles/Edit'));
    $this->actingAs($this->admin)->get('/consumibles/movimientos')->assertOk()->assertInertia(fn (Assert $page) => $page->component('consumibles/Movimientos'));
    $this->actingAs($this->admin)->get('/consumibles/almacenes')->assertOk()->assertInertia(fn (Assert $page) => $page->component('consumibles/Almacenes'));
});

test('crear un consumible con existencia inicial registra la entrada', function () {
    $this->actingAs($this->admin)->post('/consumibles', [
        'company_id' => $this->company->id,
        'sku' => 'hoj-oficio',
        'nombre' => 'Caja de hojas oficio',
        'unidad' => 'caja',
        'stock_minimo' => 3,
        'activo' => true,
        'existencia_inicial' => 12,
        'almacen_inicial_id' => $this->almacen->id,
        'costo_inicial' => 450,
    ])->assertRedirect();

    $nuevo = Consumible::where('sku', 'HOJ-OFICIO')->firstOrFail();

    expect(stockHttp($nuevo, $this->almacen))->toBe(12.0)
        ->and((float) $nuevo->costo_promedio)->toBe(450.0);
});

test('el sku es único por empresa', function () {
    $this->actingAs($this->admin)->post('/consumibles', [
        'company_id' => $this->company->id,
        'sku' => 'TONER-85A',
        'nombre' => 'Duplicado',
        'unidad' => 'pieza',
        'stock_minimo' => 0,
    ])->assertSessionHasErrors('sku');

    $otra = Company::create(['name' => 'Otra', 'code' => 'OTR', 'active' => true]);

    $this->actingAs($this->admin)->post('/consumibles', [
        'company_id' => $otra->id,
        'sku' => 'TONER-85A',
        'nombre' => 'Mismo SKU en otra empresa',
        'unidad' => 'pieza',
        'stock_minimo' => 0,
    ])->assertSessionHasNoErrors();
});

test('entrada, salida, ajuste y transferencia por http', function () {
    $base = "/consumibles/{$this->consumible->public_id}";
    $responsable = ResponsiblePerson::create(['company_id' => $this->company->id, 'full_name' => 'Ana Pérez', 'active' => true]);

    $this->actingAs($this->admin)->post("{$base}/entradas", ['almacen_id' => $this->almacen->id, 'cantidad' => 10, 'costo_unitario' => 900])->assertSessionHasNoErrors();
    $this->actingAs($this->admin)->post("{$base}/salidas", ['almacen_id' => $this->almacen->id, 'cantidad' => 3, 'responsable_id' => $responsable->id])->assertSessionHasNoErrors();
    $this->actingAs($this->admin)->post("{$base}/ajustes", ['almacen_id' => $this->almacen->id, 'modo' => 'diferencia', 'direccion' => 'negativo', 'cantidad' => 1, 'motivo' => 'Tóner dañado'])->assertSessionHasNoErrors();
    $this->actingAs($this->admin)->post("{$base}/transferencias", ['almacen_id' => $this->almacen->id, 'almacen_destino_id' => $this->almacenB->id, 'cantidad' => 2])->assertSessionHasNoErrors();

    expect(stockHttp($this->consumible, $this->almacen))->toBe(4.0)
        ->and(stockHttp($this->consumible, $this->almacenB))->toBe(2.0)
        ->and(MovimientoConsumible::count())->toBe(5)
        ->and(MovimientoConsumible::where('tipo', 'salida')->first()->responsable_id)->toBe($responsable->id);
});

test('una salida mayor a la existencia regresa error de validación', function () {
    $base = "/consumibles/{$this->consumible->public_id}";
    $this->actingAs($this->admin)->post("{$base}/entradas", ['almacen_id' => $this->almacen->id, 'cantidad' => 1]);

    $this->actingAs($this->admin)->post("{$base}/salidas", ['almacen_id' => $this->almacen->id, 'cantidad' => 2])
        ->assertSessionHasErrors('cantidad');

    expect(stockHttp($this->consumible, $this->almacen))->toBe(1.0);
});

test('un ajuste sin motivo se rechaza', function () {
    $this->actingAs($this->admin)->post("/consumibles/{$this->consumible->public_id}/ajustes", [
        'almacen_id' => $this->almacen->id, 'modo' => 'diferencia', 'direccion' => 'positivo', 'cantidad' => 1,
    ])->assertSessionHasErrors('motivo');
});

test('el doble envío con la misma clave de idempotencia registra un solo movimiento', function () {
    $payload = ['almacen_id' => $this->almacen->id, 'cantidad' => 5, 'clave_idempotencia' => 'form-uuid-1'];

    $this->actingAs($this->admin)->post("/consumibles/{$this->consumible->public_id}/entradas", $payload)->assertSessionHasNoErrors();
    $this->actingAs($this->admin)->post("/consumibles/{$this->consumible->public_id}/entradas", $payload)->assertSessionHasNoErrors();

    expect(MovimientoConsumible::count())->toBe(1)
        ->and(stockHttp($this->consumible, $this->almacen))->toBe(5.0);
});

test('no existen rutas para editar o borrar movimientos ni consumibles', function () {
    $this->actingAs($this->admin)->post("/consumibles/{$this->consumible->public_id}/entradas", ['almacen_id' => $this->almacen->id, 'cantidad' => 5]);
    $movimiento = MovimientoConsumible::firstOrFail();

    // 404 (no hay ruta) o 405 (la ruta existe pero no acepta ese verbo): en
    // ningún caso se puede modificar el kárdex por HTTP.
    expect($this->actingAs($this->admin)->delete("/consumibles/movimientos/{$movimiento->id}")->status())->toBeIn([404, 405]);
    expect($this->actingAs($this->admin)->put("/consumibles/movimientos/{$movimiento->id}", [])->status())->toBeIn([404, 405]);
    expect($this->actingAs($this->admin)->patch("/consumibles/{$this->consumible->public_id}/entradas", [])->status())->toBeIn([404, 405]);
    $this->actingAs($this->admin)->delete("/consumibles/{$this->consumible->public_id}")->assertStatus(405);

    expect(MovimientoConsumible::count())->toBe(1);
});

test('los permisos separan consultar de gestionar consumibles', function () {
    $consulta = User::factory()->create();
    $consulta->assignRole('consulta');

    $this->actingAs($consulta)->get('/consumibles')->assertOk();
    $this->actingAs($consulta)->get('/consumibles/exportar')->assertOk();
    $this->actingAs($consulta)->get('/consumibles/crear')->assertForbidden();
    $this->actingAs($consulta)->post("/consumibles/{$this->consumible->public_id}/entradas", ['almacen_id' => $this->almacen->id, 'cantidad' => 5])->assertForbidden();
    $this->actingAs($consulta)->post('/consumibles/almacenes', ['company_id' => $this->company->id, 'nombre' => 'X', 'clave' => 'X'])->assertForbidden();

    $sinPermisos = User::factory()->create();
    $sinPermisos->assignRole('rondas');
    $this->actingAs($sinPermisos)->get('/consumibles')->assertForbidden();

    expect(MovimientoConsumible::count())->toBe(0);
});

test('el filtro de bajo stock y las exportaciones funcionan', function () {
    $this->actingAs($this->admin)->post("/consumibles/{$this->consumible->public_id}/entradas", ['almacen_id' => $this->almacen->id, 'cantidad' => 1]);

    $this->actingAs($this->admin)->get('/consumibles?estado=bajo_stock')->assertOk()
        ->assertInertia(fn (Assert $page) => $page->has('consumibles.data', 1)->where('consumibles.data.0.bajo_stock', true)->where('resumen.bajo_stock', 1));

    $this->actingAs($this->admin)->get('/consumibles/exportar')->assertOk()->assertDownload();
    $this->actingAs($this->admin)->get("/consumibles/{$this->consumible->public_id}/kardex/exportar")->assertOk()->assertDownload();
});

test('los almacenes se crean con clave única por empresa', function () {
    $this->actingAs($this->admin)->post('/consumibles/almacenes', ['company_id' => $this->company->id, 'nombre' => 'Papelería', 'clave' => 'pap'])->assertSessionHasNoErrors();
    $this->actingAs($this->admin)->post('/consumibles/almacenes', ['company_id' => $this->company->id, 'nombre' => 'Papelería 2', 'clave' => 'PAP'])->assertSessionHasErrors('clave');

    expect(Almacen::where('clave', 'PAP')->count())->toBe(1);
});
