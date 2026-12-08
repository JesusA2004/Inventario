<?php

use App\Enums\MovimientoConsumibleTipo;
use App\Models\Almacen;
use App\Models\Company;
use App\Models\Consumible;
use App\Models\ConsumibleExistencia;
use App\Models\MovimientoConsumible;
use App\Models\User;
use App\Services\Consumibles\InventarioConsumiblesService;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    $this->company = Company::create(['name' => 'MR LANA', 'code' => 'CML', 'active' => true]);
    $this->almacen = Almacen::create(['company_id' => $this->company->id, 'nombre' => 'Bodega central', 'clave' => 'BOD', 'activo' => true]);
    $this->almacenB = Almacen::create(['company_id' => $this->company->id, 'nombre' => 'Sucursal norte', 'clave' => 'NTE', 'activo' => true]);
    $this->consumible = Consumible::create([
        'company_id' => $this->company->id,
        'sku' => 'HOJ-CARTA',
        'nombre' => 'Caja de hojas carta',
        'unidad' => 'caja',
        'stock_minimo' => 5,
        'activo' => true,
    ]);
    $this->service = app(InventarioConsumiblesService::class);
    $this->actingAs(User::factory()->create());
});

function existenciaDe(Consumible $consumible, Almacen $almacen): float
{
    return (float) ConsumibleExistencia::query()
        ->where('consumible_id', $consumible->id)
        ->where('almacen_id', $almacen->id)
        ->value('cantidad');
}

test('una entrada suma existencias y registra el saldo resultante', function () {
    $movimiento = $this->service->entrada($this->consumible, $this->almacen, 50, 120, ['referencia' => 'FAC-001']);

    expect(existenciaDe($this->consumible, $this->almacen))->toBe(50.0)
        ->and($movimiento->tipo)->toBe(MovimientoConsumibleTipo::Entrada)
        ->and((float) $movimiento->saldo_resultante)->toBe(50.0)
        ->and($movimiento->referencia)->toBe('FAC-001')
        ->and((float) $this->consumible->fresh()->costo_promedio)->toBe(120.0);
});

test('las entradas actualizan el costo promedio ponderado con el stock de todos los almacenes', function () {
    $this->service->entrada($this->consumible, $this->almacen, 10, 100);
    $this->service->entrada($this->consumible, $this->almacenB, 30, 140);

    // (10 * 100 + 30 * 140) / 40 = 130
    expect((float) $this->consumible->fresh()->costo_promedio)->toBe(130.0);

    $this->service->salida($this->consumible, $this->almacen, 10);
    // La salida no cambia el costo promedio.
    expect((float) $this->consumible->fresh()->costo_promedio)->toBe(130.0);

    // 30 en existencia a 130 + 10 a 90 = (3900 + 900) / 40 = 120
    $this->service->entrada($this->consumible, $this->almacen, 10, 90);
    expect((float) $this->consumible->fresh()->costo_promedio)->toBe(120.0);
});

test('una entrada sin costo conserva el costo promedio', function () {
    $this->service->entrada($this->consumible, $this->almacen, 10, 50);
    $this->service->entrada($this->consumible, $this->almacen, 10);

    expect((float) $this->consumible->fresh()->costo_promedio)->toBe(50.0)
        ->and(existenciaDe($this->consumible, $this->almacen))->toBe(20.0);
});

test('una salida resta existencias y nunca permite saldo negativo', function () {
    $this->service->entrada($this->consumible, $this->almacen, 5, 10);
    $this->service->salida($this->consumible, $this->almacen, 3);

    expect(existenciaDe($this->consumible, $this->almacen))->toBe(2.0);

    expect(fn () => $this->service->salida($this->consumible, $this->almacen, 2.5))
        ->toThrow(ValidationException::class);

    expect(existenciaDe($this->consumible, $this->almacen))->toBe(2.0)
        ->and(MovimientoConsumible::count())->toBe(2);
});

test('una salida en un almacén sin existencia falla aunque haya stock en otro almacén', function () {
    $this->service->entrada($this->consumible, $this->almacenB, 100);

    expect(fn () => $this->service->salida($this->consumible, $this->almacen, 1))
        ->toThrow(ValidationException::class, 'Existencia insuficiente');
});

test('las cantidades deben ser positivas', function ($cantidad) {
    expect(fn () => $this->service->entrada($this->consumible, $this->almacen, $cantidad))
        ->toThrow(ValidationException::class);
})->with([0, -1, '0.0004']);

test('los ajustes requieren motivo y respetan la existencia', function () {
    $this->service->entrada($this->consumible, $this->almacen, 10);

    expect(fn () => $this->service->ajuste($this->consumible, $this->almacen, 1, 'negativo', ''))
        ->toThrow(ValidationException::class);

    $this->service->ajuste($this->consumible, $this->almacen, 2, 'negativo', 'Merma por humedad');
    $this->service->ajuste($this->consumible, $this->almacen, 0.5, 'positivo', 'Conteo encontró media caja');

    expect(existenciaDe($this->consumible, $this->almacen))->toBe(8.5);

    expect(fn () => $this->service->ajuste($this->consumible, $this->almacen, 9, 'negativo', 'Error de captura'))
        ->toThrow(ValidationException::class);
});

test('el ajuste por conteo físico registra solo la diferencia', function () {
    $this->service->entrada($this->consumible, $this->almacen, 10);

    $movimiento = $this->service->ajustarAConteo($this->consumible, $this->almacen, 7, 'Conteo físico mensual');

    expect($movimiento->tipo)->toBe(MovimientoConsumibleTipo::AjusteNegativo)
        ->and((float) $movimiento->cantidad)->toBe(3.0)
        ->and(existenciaDe($this->consumible, $this->almacen))->toBe(7.0);

    expect(fn () => $this->service->ajustarAConteo($this->consumible, $this->almacen, 7, 'Conteo físico mensual'))
        ->toThrow(ValidationException::class, 'no hay nada que ajustar');
});

test('la transferencia mueve existencias entre almacenes con dos movimientos ligados', function () {
    $this->service->entrada($this->consumible, $this->almacen, 20, 10);

    $resultado = $this->service->transferir($this->consumible, $this->almacen, $this->almacenB, 8, ['referencia' => 'TR-1']);

    expect(existenciaDe($this->consumible, $this->almacen))->toBe(12.0)
        ->and(existenciaDe($this->consumible, $this->almacenB))->toBe(8.0)
        ->and($resultado['salida']->transferencia_uuid)->not->toBeNull()
        ->and($resultado['salida']->transferencia_uuid)->toBe($resultado['entrada']->transferencia_uuid)
        ->and($resultado['salida']->tipo)->toBe(MovimientoConsumibleTipo::TransferenciaSalida)
        ->and($resultado['entrada']->tipo)->toBe(MovimientoConsumibleTipo::TransferenciaEntrada)
        ->and((float) $this->consumible->fresh()->costo_promedio)->toBe(10.0);
});

test('una transferencia sin existencia suficiente no deja movimientos a medias', function () {
    $this->service->entrada($this->consumible, $this->almacen, 5);

    expect(fn () => $this->service->transferir($this->consumible, $this->almacen, $this->almacenB, 6))
        ->toThrow(ValidationException::class);

    expect(MovimientoConsumible::count())->toBe(1)
        ->and(existenciaDe($this->consumible, $this->almacen))->toBe(5.0)
        ->and(existenciaDe($this->consumible, $this->almacenB))->toBe(0.0);
});

test('no se puede transferir al mismo almacén ni a otra empresa', function () {
    $this->service->entrada($this->consumible, $this->almacen, 5);
    $otraEmpresa = Company::create(['name' => 'Otra', 'code' => 'OTR', 'active' => true]);
    $ajeno = Almacen::create(['company_id' => $otraEmpresa->id, 'nombre' => 'Ajeno', 'clave' => 'AJE', 'activo' => true]);

    expect(fn () => $this->service->transferir($this->consumible, $this->almacen, $this->almacen, 1))
        ->toThrow(ValidationException::class);
    expect(fn () => $this->service->transferir($this->consumible, $this->almacen, $ajeno, 1))
        ->toThrow(ValidationException::class);
});

test('una clave de idempotencia repetida no duplica el movimiento', function () {
    $primero = $this->service->entrada($this->consumible, $this->almacen, 10, 5, [], 'clave-123');
    $segundo = $this->service->entrada($this->consumible, $this->almacen, 10, 5, [], 'clave-123');

    expect($segundo->id)->toBe($primero->id)
        ->and(MovimientoConsumible::count())->toBe(1)
        ->and(existenciaDe($this->consumible, $this->almacen))->toBe(10.0);

    $t1 = $this->service->transferir($this->consumible, $this->almacen, $this->almacenB, 4, [], 'tr-abc');
    $t2 = $this->service->transferir($this->consumible, $this->almacen, $this->almacenB, 4, [], 'tr-abc');

    expect($t2['salida']->id)->toBe($t1['salida']->id)
        ->and($t2['entrada']->id)->toBe($t1['entrada']->id)
        ->and(existenciaDe($this->consumible, $this->almacenB))->toBe(4.0);
});

test('los movimientos son inmutables', function () {
    $movimiento = $this->service->entrada($this->consumible, $this->almacen, 1);

    expect(fn () => $movimiento->delete())->toThrow(LogicException::class);
    expect(fn () => $movimiento->update(['cantidad' => 100]))->toThrow(LogicException::class);
    expect(MovimientoConsumible::find($movimiento->id))->not->toBeNull();
});

test('detecta bajo stock contra el mínimo configurado', function () {
    $this->service->entrada($this->consumible, $this->almacen, 6);
    expect(Consumible::query()->bajoStock()->count())->toBe(0);

    $this->service->salida($this->consumible, $this->almacen, 1);
    expect(Consumible::query()->bajoStock()->pluck('id')->all())->toBe([$this->consumible->id])
        ->and($this->consumible->fresh()->esBajoStock())->toBeTrue();
});

test('el kardex lista los movimientos del más reciente al más antiguo', function () {
    $this->service->entrada($this->consumible, $this->almacen, 10);
    $this->service->salida($this->consumible, $this->almacen, 4);

    $kardex = $this->service->kardex($this->consumible)->get();

    expect($kardex)->toHaveCount(2)
        ->and($kardex->first()->tipo)->toBe(MovimientoConsumibleTipo::Salida)
        ->and((float) $kardex->first()->saldo_resultante)->toBe(6.0);
});
