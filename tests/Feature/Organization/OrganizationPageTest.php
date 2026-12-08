<?php

use App\Enums\AssetStatus;
use App\Models\Asset;
use App\Models\AssetType;
use App\Models\Branch;
use App\Models\Company;
use App\Models\Department;
use App\Models\Integracion\IntegracionSincronizacion;
use App\Models\ResponsiblePerson;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $this->user = User::factory()->create();
    $this->user->assignRole('consulta');

    $this->company = Company::create(['name' => 'Corporativo Mr. Lana', 'code' => 'CML', 'active' => true]);
    $this->otherCompany = Company::create(['name' => 'Financiera Sur', 'code' => 'FSU', 'active' => true]);
    $this->branch = Branch::create(['company_id' => $this->company->id, 'name' => 'Matriz Cuernavaca', 'code' => 'MAT', 'active' => true]);
    Branch::create(['company_id' => $this->company->id, 'name' => 'Sucursal Jiutepec', 'code' => 'JIU', 'active' => true]);
    $this->department = Department::create(['company_id' => $this->company->id, 'name' => 'Sistemas', 'active' => true]);
    Department::create(['company_id' => $this->otherCompany->id, 'name' => 'Cobranza', 'active' => true]);

    $this->person = ResponsiblePerson::create([
        'company_id' => $this->company->id,
        'branch_id' => $this->branch->id,
        'department_id' => $this->department->id,
        'full_name' => 'Angélica Libreros Sandoval',
        'numero_empleado' => 'E-0142',
        'position' => 'Analista',
        'people_colaborador_id' => 142,
        'active' => true,
    ]);
    ResponsiblePerson::create([
        'company_id' => $this->company->id,
        'department_id' => $this->department->id,
        'full_name' => 'Rogelio Baja Antigua',
        'active' => false,
    ]);

    $type = AssetType::create(['name' => 'Laptop', 'code' => 'LAP', 'active' => true]);
    $base = ['company_id' => $this->company->id, 'branch_id' => $this->branch->id, 'asset_type_id' => $type->id];

    $this->assets = Asset::factory()->count(2)->create([...$base, 'current_responsible_id' => $this->person->id]);
    Asset::factory()->create($base);
    Asset::factory()->create([...$base, 'status' => AssetStatus::Baja]);
});

test('shows the counts and the companies tab by default', function () {
    IntegracionSincronizacion::create([
        'tipo' => 'completa', 'origen' => 'manual', 'estado' => 'exitosa',
        'iniciada_en' => now()->subHours(2), 'terminada_en' => now()->subHours(2),
    ]);

    $this->actingAs($this->user)
        ->get('/organizacion')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('organizacion/Index')
            ->where('tab', 'empresas')
            ->where('counts', ['empresas' => 2, 'sucursales' => 2, 'areas' => 2, 'personas' => 1])
            ->has('items.data', 2)
            ->where('items.data.0.name', 'Corporativo Mr. Lana')
            ->where('items.data.0.branches_count', 2)
            // El activo dado de baja no cuenta.
            ->where('items.data.0.assets_count', 3)
            ->whereNot('lastSync', null));
});

test('each tab returns its own rows with their counts', function () {
    $this->actingAs($this->user)
        ->get('/organizacion?tab=sucursales')
        ->assertInertia(fn (Assert $page) => $page
            ->where('tab', 'sucursales')
            ->has('items.data', 2)
            ->where('items.data.0.name', 'Matriz Cuernavaca')
            ->where('items.data.0.company', 'Corporativo Mr. Lana')
            ->where('items.data.0.assets_count', 3));

    $this->actingAs($this->user)
        ->get('/organizacion?tab=areas&q=sistemas')
        ->assertInertia(fn (Assert $page) => $page
            ->has('items.data', 1)
            ->where('items.data.0.name', 'Sistemas')
            ->where('items.data.0.people_count', 1));

    $this->actingAs($this->user)
        ->get('/organizacion?tab=personas')
        ->assertInertia(fn (Assert $page) => $page
            ->has('items.data', 2)
            ->where('items.data.0.name', 'Angélica Libreros Sandoval')
            ->where('items.data.0.employee_number', 'E-0142')
            ->where('items.data.0.branch', 'Matriz Cuernavaca')
            ->where('items.data.0.department', 'Sistemas')
            ->where('items.data.0.assets_count', 2)
            ->where('items.data.0.active', true)
            ->where('items.data.1.active', false));
});

test('search filters on the server', function () {
    $this->actingAs($this->user)
        ->get('/organizacion?tab=personas&q=E-0142')
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.q', 'E-0142')
            ->has('items.data', 1)
            ->where('items.data.0.name', 'Angélica Libreros Sandoval'));

    $this->actingAs($this->user)
        ->get('/organizacion?tab=sucursales&q=jiutepec')
        ->assertInertia(fn (Assert $page) => $page
            ->has('items.data', 1)
            ->where('items.data.0.name', 'Sucursal Jiutepec'));

    $this->actingAs($this->user)
        ->get('/organizacion?q=nada-parecido')
        ->assertInertia(fn (Assert $page) => $page->has('items.data', 0));
});

test('an unknown tab falls back to companies', function () {
    $this->actingAs($this->user)
        ->get('/organizacion?tab=otra')
        ->assertInertia(fn (Assert $page) => $page->where('tab', 'empresas'));
});

test('a person assets endpoint lists what they have in charge', function () {
    $response = $this->actingAs($this->user)
        ->getJson("/organizacion/personas/{$this->person->id}/activos")
        ->assertOk()
        ->assertJsonCount(2, 'assets');

    expect(collect($response->json('assets'))->pluck('public_id')->sort()->values()->all())
        ->toBe($this->assets->pluck('public_id')->sort()->values()->all());
});

test('viewing requires the ver-catalogos permission', function () {
    $this->get('/organizacion')->assertRedirect('/login');

    $rondero = User::factory()->create();
    $rondero->assignRole('rondas');

    $this->actingAs($rondero)->get('/organizacion')->assertForbidden();
    $this->actingAs($rondero)->getJson("/organizacion/personas/{$this->person->id}/activos")->assertForbidden();
});

test('the old catalog lists redirect to the matching tab', function (string $url, string $target) {
    $this->actingAs($this->user)->get($url)->assertRedirect($target);
})->with([
    ['/empresas', '/organizacion?tab=empresas'],
    ['/sucursales', '/organizacion?tab=sucursales'],
    ['/areas', '/organizacion?tab=areas'],
    ['/responsables', '/organizacion?tab=personas'],
    ['/responsables?q=Angelica', '/organizacion?tab=personas&q=Angelica'],
]);
