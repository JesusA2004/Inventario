<?php

use App\Models\AssetType;
use App\Models\Branch;
use App\Models\Brand;
use App\Models\Company;
use App\Models\Department;
use App\Models\ResponsiblePerson;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

test('catalog index pages render for a superadmin', function (string $url) {
    $user = User::factory()->create();
    $user->assignRole('superadministrador');

    $this->actingAs($user)->get($url)->assertOk();
})->with([
    '/marcas',
    '/tipos-activo',
]);

// Empresas, sucursales, áreas y responsables vienen de People y se consultan
// en /organizacion; sus listados viejos sólo redirigen.
test('the People-owned catalog lists redirect to Organización', function (string $url, string $tab) {
    $user = User::factory()->create();
    $user->assignRole('superadministrador');

    $this->actingAs($user)->get($url)->assertRedirect("/organizacion?tab={$tab}");
})->with([
    ['/empresas', 'empresas'],
    ['/sucursales', 'sucursales'],
    ['/areas', 'areas'],
    ['/responsables', 'personas'],
]);

test('companies cannot be created, edited or deleted from the app', function () {
    $user = User::factory()->create();
    $user->assignRole('superadministrador');

    $company = Company::create(['name' => 'MR LANA', 'code' => 'CML', 'active' => true]);

    $this->actingAs($user)->post('/empresas', ['name' => 'Otra', 'code' => 'OTR', 'active' => true])
        ->assertMethodNotAllowed();
    $this->actingAs($user)->put("/empresas/{$company->id}", ['name' => 'Cambiada', 'code' => 'CML', 'active' => false])
        ->assertNotFound();
    $this->actingAs($user)->delete("/empresas/{$company->id}")->assertNotFound();

    expect(Company::query()->count())->toBe(1)
        ->and($company->fresh()->name)->toBe('MR LANA')
        ->and($company->fresh()->active)->toBeTrue();
});

test('a branch can still be quick-created but not edited or deleted', function () {
    $user = User::factory()->create();
    $user->assignRole('superadministrador');

    $company = Company::create(['name' => 'MR LANA', 'code' => 'CML', 'active' => true]);

    // Alta rápida desde el formulario de activos (responde JSON).
    $this->actingAs($user)->postJson('/sucursales', [
        'company_id' => $company->id,
        'name' => 'Corporativo',
        'code' => 'CORP',
        'active' => true,
    ])->assertOk()->assertJsonPath('name', 'Corporativo');

    $branch = Branch::query()->where('code', 'CORP')->firstOrFail();

    $this->actingAs($user)->put("/sucursales/{$branch->id}", [
        'company_id' => $company->id,
        'name' => 'Corporativo Norte',
        'code' => 'CORP',
        'active' => true,
    ])->assertNotFound();
    $this->actingAs($user)->delete("/sucursales/{$branch->id}")->assertNotFound();

    expect($branch->fresh()->name)->toBe('Corporativo');
});

test('a department can still be quick-created but not edited or deleted', function () {
    $user = User::factory()->create();
    $user->assignRole('superadministrador');

    $company = Company::create(['name' => 'MR LANA', 'code' => 'CML', 'active' => true]);

    $this->actingAs($user)->postJson('/areas', [
        'company_id' => $company->id,
        'name' => 'Sistemas',
        'code' => 'SIS',
        'active' => true,
    ])->assertOk()->assertJsonPath('name', 'Sistemas');

    $department = Department::query()->where('code', 'SIS')->firstOrFail();

    $this->actingAs($user)->put("/areas/{$department->id}", [
        'company_id' => $company->id,
        'name' => 'Sistemas y Redes',
        'code' => 'SIS',
        'active' => true,
    ])->assertNotFound();
    $this->actingAs($user)->delete("/areas/{$department->id}")->assertNotFound();

    expect($department->fresh()->name)->toBe('Sistemas');
});

test('a brand can be created, updated and deleted, and duplicate names are rejected', function () {
    $user = User::factory()->create();
    $user->assignRole('superadministrador');

    $this->actingAs($user)->post('/marcas', ['name' => 'Dell', 'active' => true])->assertRedirect();

    $brand = Brand::query()->where('name', 'Dell')->firstOrFail();

    $this->actingAs($user)->post('/marcas', ['name' => 'Dell', 'active' => true])
        ->assertSessionHasErrors('name');

    $this->actingAs($user)->put("/marcas/{$brand->id}", ['name' => 'Dell Technologies', 'active' => true])->assertRedirect();

    expect($brand->fresh()->name)->toBe('Dell Technologies');

    $this->actingAs($user)->delete("/marcas/{$brand->id}")->assertRedirect();

    expect(Brand::query()->find($brand->id))->toBeNull();
});

test('an asset type can be created, updated and deleted', function () {
    $user = User::factory()->create();
    $user->assignRole('superadministrador');

    $this->actingAs($user)->post('/tipos-activo', ['name' => 'Laptop', 'code' => 'LAP', 'active' => true])->assertRedirect();

    $assetType = AssetType::query()->where('code', 'LAP')->firstOrFail();

    $this->actingAs($user)->put("/tipos-activo/{$assetType->id}", ['name' => 'Laptop / Notebook', 'code' => 'LAP', 'active' => true])->assertRedirect();

    expect($assetType->fresh()->name)->toBe('Laptop / Notebook');

    $this->actingAs($user)->delete("/tipos-activo/{$assetType->id}")->assertRedirect();

    expect(AssetType::query()->find($assetType->id))->toBeNull();
});

test('a responsible person can still be quick-created but not edited or deleted', function () {
    $user = User::factory()->create();
    $user->assignRole('superadministrador');

    $company = Company::create(['name' => 'MR LANA', 'code' => 'CML', 'active' => true]);

    $this->actingAs($user)->postJson('/responsables', [
        'company_id' => $company->id,
        'full_name' => 'Jesús Arizmendi',
        'active' => true,
    ])->assertOk()->assertJsonPath('full_name', 'Jesús Arizmendi');

    $responsible = ResponsiblePerson::query()->where('full_name', 'Jesús Arizmendi')->firstOrFail();

    $this->actingAs($user)->put("/responsables/{$responsible->id}", [
        'company_id' => $company->id,
        'full_name' => 'Jesús Arizmendi Maya',
        'active' => true,
    ])->assertMethodNotAllowed();
    $this->actingAs($user)->delete("/responsables/{$responsible->id}")->assertMethodNotAllowed();

    // La ficha de solo lectura sigue disponible.
    $this->actingAs($user)->get("/responsables/{$responsible->id}")->assertOk();

    expect($responsible->fresh()->full_name)->toBe('Jesús Arizmendi');
});
