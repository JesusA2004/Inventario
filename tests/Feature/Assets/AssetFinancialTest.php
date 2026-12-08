<?php

use App\Models\Asset;
use App\Models\AssetType;
use App\Models\Branch;
use App\Models\Company;
use App\Models\Proveedor;
use App\Models\User;
use App\Services\Depreciacion\DepreciacionService;
use App\Services\Depreciacion\EstadoGarantia;
use Carbon\CarbonImmutable;
use Database\Seeders\RolesAndPermissionsSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    $this->withoutVite();

    $this->admin = User::factory()->create();
    $this->admin->assignRole('superadministrador');

    $this->company = Company::create(['name' => 'MR LANA', 'code' => 'CML', 'active' => true]);
    $this->branch = Branch::create(['company_id' => $this->company->id, 'name' => 'Corporativo', 'code' => 'CORP', 'active' => true]);
    $this->assetType = AssetType::create(['name' => 'Laptop', 'code' => 'LAP', 'active' => true]);
});

function payloadFinanciero(array $extra = []): array
{
    return [
        'company_id' => test()->company->id,
        'branch_id' => test()->branch->id,
        'asset_type_id' => test()->assetType->id,
        'name' => 'Laptop Dell',
        'internal_code' => 'CML-LAP-900',
        'status' => 'activo',
        'in_inventory' => true,
        'acquired_at' => '2026-01-15',
        'purchase_date' => '2026-01-10',
        'generate_responsibility' => false,
        ...$extra,
    ];
}

test('depreciación en línea recta mes a mes', function () {
    $service = new DepreciacionService;
    $inicio = CarbonImmutable::parse('2025-01-15');

    // 36,000 sin residual a 36 meses = 1,000 por mes.
    $a = $service->linearecta(36000, 0, 36, $inicio, CarbonImmutable::parse('2025-07-15'));
    expect($a['meses'])->toBe(6)
        ->and($a['acumulada'])->toEqual(6000)
        ->and($a['libros'])->toEqual(30000)
        ->and($a['porcentaje'])->toEqual(16.7)
        ->and($a['mensual'])->toEqual(1000);

    // Un día antes del aniversario el mes no está completo.
    expect($service->linearecta(36000, 0, 36, $inicio, CarbonImmutable::parse('2025-07-14'))['meses'])->toBe(5);

    // Con valor residual: base depreciable 30,000 → al final queda el residual.
    $fin = $service->linearecta(36000, 6000, 36, $inicio, CarbonImmutable::parse('2030-01-01'));
    expect($fin['meses'])->toBe(36)
        ->and($fin['libros'])->toEqual(6000)
        ->and($fin['acumulada'])->toEqual(30000)
        ->and($fin['porcentaje'])->toEqual(100);

    // Antes de la fecha de compra no hay depreciación.
    expect($service->linearecta(1000, 0, 12, $inicio, CarbonImmutable::parse('2024-12-01'))['libros'])->toEqual(1000);

    // Montos que no dividen exacto terminan exactamente en el residual.
    $raro = $service->linearecta(1000, 0, 3, $inicio, CarbonImmutable::parse('2025-04-15'));
    expect($raro['libros'])->toEqual(0);
    expect($service->linearecta(1000, 0, 3, $inicio, CarbonImmutable::parse('2025-02-15'))['libros'])->toEqual(666.67);
});

test('meses completos considera fin de mes', function () {
    $service = new DepreciacionService;

    expect($service->mesesCompletos(CarbonImmutable::parse('2025-01-31'), CarbonImmutable::parse('2025-02-28')))->toBe(1)
        ->and($service->mesesCompletos(CarbonImmutable::parse('2025-01-31'), CarbonImmutable::parse('2025-02-27')))->toBe(0)
        ->and($service->mesesCompletos(CarbonImmutable::parse('2025-03-10'), CarbonImmutable::parse('2026-03-10')))->toBe(12);
});

test('la depreciación usa la vida útil del tipo de activo si el activo no tiene una', function () {
    $this->assetType->forceFill(['vida_util_meses' => 24])->save();

    $asset = Asset::factory()->create([
        'company_id' => $this->company->id,
        'branch_id' => $this->branch->id,
        'asset_type_id' => $this->assetType->id,
        'valor_adquisicion' => 24000,
        'purchase_date' => now()->subMonths(12)->toDateString(),
    ]);

    $resultado = (new DepreciacionService)->calcular($asset->fresh());

    expect($resultado['calculable'])->toBeTrue()
        ->and($resultado['vida_util_heredada'])->toBeTrue()
        ->and($resultado['meses_transcurridos'])->toBe(12)
        ->and($resultado['valor_en_libros'])->toEqual(12000)
        ->and($resultado['meses_restantes'])->toBe(12)
        ->and($resultado['serie'])->not->toBeEmpty();

    $sinValor = Asset::factory()->create([
        'company_id' => $this->company->id, 'branch_id' => $this->branch->id, 'asset_type_id' => $this->assetType->id,
    ]);
    expect((new DepreciacionService)->calcular($sinValor)['calculable'])->toBeFalse();
});

test('estado de garantía', function () {
    $hoy = CarbonImmutable::parse('2026-06-01');

    expect(EstadoGarantia::para(null, $hoy))->toBe(EstadoGarantia::SinGarantia)
        ->and(EstadoGarantia::para(CarbonImmutable::parse('2026-05-31'), $hoy))->toBe(EstadoGarantia::Vencida)
        ->and(EstadoGarantia::para(CarbonImmutable::parse('2026-06-01'), $hoy))->toBe(EstadoGarantia::PorVencer)
        ->and(EstadoGarantia::para(CarbonImmutable::parse('2026-07-31'), $hoy))->toBe(EstadoGarantia::PorVencer)
        ->and(EstadoGarantia::para(CarbonImmutable::parse('2026-08-01'), $hoy))->toBe(EstadoGarantia::Vigente)
        ->and(EstadoGarantia::resumen(CarbonImmutable::parse('2026-06-11'), $hoy)['dias_restantes'])->toBe(10);
});

test('se puede crear y editar un activo con datos financieros', function () {
    $proveedor = Proveedor::create(['nombre' => 'Compucentro', 'activo' => true]);

    $this->actingAs($this->admin)->post('/activos', payloadFinanciero([
        'valor_adquisicion' => '18500.50',
        'moneda' => 'MXN',
        'proveedor_id' => $proveedor->id,
        'numero_factura' => 'A-1234',
        'garantia_hasta' => '2027-01-10',
        'vida_util_meses' => 36,
        'valor_residual' => '1500',
    ]))->assertSessionHasNoErrors()->assertRedirect();

    $asset = Asset::where('internal_code', 'CML-LAP-900')->firstOrFail();

    expect((float) $asset->valor_adquisicion)->toBe(18500.5)
        ->and($asset->proveedor_id)->toBe($proveedor->id)
        ->and($asset->numero_factura)->toBe('A-1234')
        ->and($asset->garantia_hasta->toDateString())->toBe('2027-01-10')
        ->and($asset->vida_util_meses)->toBe(36)
        ->and($asset->metodo_depreciacion)->toBe('linea_recta')
        ->and($asset->moneda)->toBe('MXN');

    $this->actingAs($this->admin)->put("/activos/{$asset->public_id}", payloadFinanciero([
        'valor_adquisicion' => '20000',
        'moneda' => 'USD',
        'vida_util_meses' => 48,
        'proveedor_id' => null,
    ]))->assertSessionHasNoErrors();

    $asset->refresh();
    expect((float) $asset->valor_adquisicion)->toBe(20000.0)
        ->and($asset->moneda)->toBe('USD')
        ->and($asset->vida_util_meses)->toBe(48)
        ->and($asset->proveedor_id)->toBeNull();

    $this->actingAs($this->admin)->get("/activos/{$asset->public_id}")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('activos/Show')
            ->where('financiero.valor_adquisicion', 20000)
            ->where('financiero.moneda', 'USD')
            ->where('financiero.depreciacion.calculable', true)
            ->has('mantenimientos'));
});

test('un activo sin datos financieros se sigue guardando con valores por omisión', function () {
    $this->actingAs($this->admin)->post('/activos', payloadFinanciero())->assertSessionHasNoErrors();

    $asset = Asset::where('internal_code', 'CML-LAP-900')->firstOrFail();
    expect($asset->moneda)->toBe('MXN')
        ->and($asset->valor_adquisicion)->toBeNull();
});

test('valida los datos financieros', function () {
    $this->actingAs($this->admin)->post('/activos', payloadFinanciero([
        'valor_adquisicion' => 1000,
        'valor_residual' => 2000,
        'moneda' => 'JPY',
        'vida_util_meses' => 0,
        'garantia_hasta' => '2025-01-01',
    ]))->assertSessionHasErrors(['valor_residual', 'moneda', 'vida_util_meses', 'garantia_hasta']);
});

test('el catálogo de proveedores permite crear rápido y buscar', function () {
    $this->actingAs($this->admin)->postJson('/proveedores', ['nombre' => 'Soporte Integral', 'rfc' => 'sin010101ab1'])
        ->assertCreated()
        ->assertJsonPath('nombre', 'Soporte Integral')
        ->assertJsonPath('rfc', 'SIN010101AB1');

    $this->actingAs($this->admin)->getJson('/proveedores/buscar?q=Soporte')->assertOk()->assertJsonCount(1);

    $this->actingAs($this->admin)->postJson('/proveedores', ['nombre' => 'X', 'rfc' => 'malo'])->assertUnprocessable();

    $rondas = User::factory()->create();
    $rondas->assignRole('rondas');
    $this->actingAs($rondas)->postJson('/proveedores', ['nombre' => 'Y'])->assertForbidden();
});
