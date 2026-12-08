<?php

use App\Enums\AssetStatus;
use App\Enums\MantenimientoEstado;
use App\Enums\MovementType;
use App\Models\Asset;
use App\Models\AssetType;
use App\Models\Branch;
use App\Models\Company;
use App\Models\Mantenimiento;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    $this->withoutVite();

    $this->admin = User::factory()->create();
    $this->admin->assignRole('superadministrador');

    $company = Company::create(['name' => 'MR LANA', 'code' => 'CML', 'active' => true]);
    $branch = Branch::create(['company_id' => $company->id, 'name' => 'Corporativo', 'code' => 'CORP', 'active' => true]);
    $type = AssetType::create(['name' => 'Laptop', 'code' => 'LAP', 'active' => true]);

    $this->asset = Asset::factory()->create([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'asset_type_id' => $type->id,
        'status' => AssetStatus::Almacenado,
    ]);
});

test('programar, iniciar y completar un mantenimiento restaura el estatus previo del activo', function () {
    $this->actingAs($this->admin)->post('/mantenimientos', [
        'asset_id' => $this->asset->id,
        'tipo' => 'preventivo',
        'programado_para' => now()->addDays(3)->toDateString(),
        'descripcion' => 'Limpieza interna',
    ])->assertSessionHasNoErrors();

    $mantenimiento = Mantenimiento::firstOrFail();
    expect($mantenimiento->estado)->toBe(MantenimientoEstado::Programado);

    $this->actingAs($this->admin)->post("/mantenimientos/{$mantenimiento->id}/iniciar")->assertSessionHasNoErrors();

    expect($this->asset->fresh()->status)->toBe(AssetStatus::EnRevision)
        ->and($mantenimiento->fresh()->estado_previo)->toBe(AssetStatus::Almacenado)
        ->and($this->asset->movements()->where('type', MovementType::Revision->value)->where('field', 'status')->exists())->toBeTrue();

    $this->actingAs($this->admin)->post("/mantenimientos/{$mantenimiento->id}/completar", [
        'realizado_en' => now()->toDateString(),
        'solucion' => 'Se limpió y cambió pasta térmica',
        'costo' => 350,
        'siguiente_mantenimiento' => now()->addMonths(6)->toDateString(),
    ])->assertSessionHasNoErrors();

    $mantenimiento->refresh();

    expect($mantenimiento->estado)->toBe(MantenimientoEstado::Completado)
        ->and($mantenimiento->completed_by)->toBe($this->admin->id)
        ->and((float) $mantenimiento->costo)->toBe(350.0)
        ->and($this->asset->fresh()->status)->toBe(AssetStatus::Almacenado)
        // Se programó automáticamente el siguiente.
        ->and(Mantenimiento::where('estado', 'programado')->count())->toBe(1);
});

test('cancelar un mantenimiento en proceso también restaura el estatus', function () {
    $mantenimiento = Mantenimiento::create([
        'asset_id' => $this->asset->id, 'tipo' => 'correctivo', 'estado' => 'programado', 'programado_para' => now()->toDateString(),
    ]);

    $this->actingAs($this->admin)->post("/mantenimientos/{$mantenimiento->id}/iniciar");
    $this->actingAs($this->admin)->post("/mantenimientos/{$mantenimiento->id}/cancelar", ['motivo' => 'El proveedor no se presentó'])->assertSessionHasNoErrors();

    expect($mantenimiento->fresh()->estado)->toBe(MantenimientoEstado::Cancelado)
        ->and($this->asset->fresh()->status)->toBe(AssetStatus::Almacenado);
});

test('no se restaura el estatus si alguien lo cambió manualmente durante el mantenimiento', function () {
    $mantenimiento = Mantenimiento::create([
        'asset_id' => $this->asset->id, 'tipo' => 'correctivo', 'estado' => 'programado', 'programado_para' => now()->toDateString(),
    ]);

    $this->actingAs($this->admin)->post("/mantenimientos/{$mantenimiento->id}/iniciar");
    $this->asset->fresh()->update(['status' => AssetStatus::Danado]);

    $this->actingAs($this->admin)->post("/mantenimientos/{$mantenimiento->id}/completar", [
        'realizado_en' => now()->toDateString(), 'solucion' => 'Sin reparación posible',
    ])->assertSessionHasNoErrors();

    expect($this->asset->fresh()->status)->toBe(AssetStatus::Danado);
});

test('un mantenimiento cerrado no se puede iniciar, completar ni editar', function () {
    $mantenimiento = Mantenimiento::create([
        'asset_id' => $this->asset->id, 'tipo' => 'preventivo', 'estado' => 'completado', 'programado_para' => now()->toDateString(),
    ]);

    $this->actingAs($this->admin)->post("/mantenimientos/{$mantenimiento->id}/iniciar")->assertSessionHasErrors('estado');
    $this->actingAs($this->admin)->post("/mantenimientos/{$mantenimiento->id}/completar", ['realizado_en' => now()->toDateString(), 'solucion' => 'x'])->assertSessionHasErrors('estado');
    $this->actingAs($this->admin)->put("/mantenimientos/{$mantenimiento->id}", ['tipo' => 'preventivo', 'programado_para' => now()->toDateString()])->assertSessionHasErrors('estado');
});

test('no se programa mantenimiento a un activo dado de baja', function () {
    $this->asset->update(['in_inventory' => false, 'status' => AssetStatus::Baja]);

    $this->actingAs($this->admin)->post('/mantenimientos', [
        'asset_id' => $this->asset->id, 'tipo' => 'preventivo', 'programado_para' => now()->toDateString(),
    ])->assertSessionHasErrors('asset_id');
});

test('la página de mantenimientos incluye calendario y garantías por vencer', function () {
    $this->asset->update(['garantia_hasta' => now()->addDays(20)->toDateString()]);
    Mantenimiento::create(['asset_id' => $this->asset->id, 'tipo' => 'preventivo', 'estado' => 'programado', 'programado_para' => now()->toDateString()]);

    $this->actingAs($this->admin)->get('/mantenimientos?mes='.now()->format('Y-m'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('mantenimientos/Index')
            ->has('mantenimientos.data', 1)
            ->has('garantiasPorVencer', 1)
            ->where('calendario.mes', now()->format('Y-m'))
            ->where('resumen.programados', 1));
});

test('los permisos de mantenimiento se respetan', function () {
    $consulta = User::factory()->create();
    $consulta->assignRole('consulta');

    $this->actingAs($consulta)->get('/mantenimientos')->assertOk();
    $this->actingAs($consulta)->post('/mantenimientos', [
        'asset_id' => $this->asset->id, 'tipo' => 'preventivo', 'programado_para' => now()->toDateString(),
    ])->assertForbidden();

    expect(Mantenimiento::count())->toBe(0);
});
