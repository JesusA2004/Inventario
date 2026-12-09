<?php

use App\Models\Asset;
use App\Models\AssetType;
use App\Models\Branch;
use App\Models\Company;
use App\Models\Department;
use App\Models\ResponsiblePerson;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $this->admin = User::factory()->create();
    $this->admin->assignRole('superadministrador');

    $this->viewer = User::factory()->create();
    $this->viewer->assignRole('consulta');

    // Propios.
    $this->company = Company::create(['name' => 'Bodega Propia', 'code' => 'BOD', 'active' => true]);
    $this->branch = Branch::create(['company_id' => $this->company->id, 'name' => 'Almacén Centro', 'code' => 'ALM', 'active' => true]);
    $this->department = Department::create(['company_id' => $this->company->id, 'name' => 'Mantenimiento', 'active' => true]);
    $this->person = ResponsiblePerson::create(['company_id' => $this->company->id, 'full_name' => 'Externo Propio', 'active' => true]);

    // De People.
    $this->peopleCompany = Company::create(['name' => 'Corporativo', 'code' => 'COR', 'active' => true, 'people_empresa_id' => 7]);
    $this->peopleBranch = Branch::create(['company_id' => $this->peopleCompany->id, 'name' => 'Matriz', 'code' => 'MAT', 'active' => true, 'people_sucursal_id' => 70]);
    $this->peopleDepartment = Department::create(['company_id' => $this->peopleCompany->id, 'name' => 'Sistemas', 'active' => true]);
    $this->peoplePerson = ResponsiblePerson::create([
        'company_id' => $this->peopleCompany->id,
        'branch_id' => $this->peopleBranch->id,
        'department_id' => $this->peopleDepartment->id,
        'full_name' => 'Colaboradora People',
        'people_colaborador_id' => 700,
        'active' => true,
    ]);
});

function assetIn(Company $company, Branch $branch, array $extra = []): Asset
{
    $type = AssetType::firstOrCreate(['code' => 'LAP'], ['name' => 'Laptop', 'active' => true]);

    return Asset::factory()->create([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'asset_type_id' => $type->id,
        ...$extra,
    ]);
}

// ------------------------------------------------------------------ listado

test('the page marks each row as own or from People and shares the manage flag', function () {
    $this->actingAs($this->admin)->get('/organizacion')
        ->assertInertia(fn (Assert $page) => $page
            ->where('canManage', true)
            ->has('options.companies', 2)
            ->where('items.data.0.name', 'Bodega Propia')
            ->where('items.data.0.from_people', false)
            ->where('items.data.1.from_people', true));

    $this->actingAs($this->admin)->get('/organizacion?tab=areas')
        ->assertInertia(fn (Assert $page) => $page
            ->where('items.data.0.name', 'Mantenimiento')
            ->where('items.data.0.from_people', false)
            ->where('items.data.1.name', 'Sistemas')
            ->where('items.data.1.from_people', true));

    $this->actingAs($this->viewer)->get('/organizacion?tab=personas')
        ->assertInertia(fn (Assert $page) => $page
            ->where('canManage', false)
            ->where('options', null)
            ->where('items.data.0.from_people', true)
            ->where('items.data.1.from_people', false));
});

// ------------------------------------------------------------------- crear

test('own records can be created', function () {
    $this->actingAs($this->admin)
        ->post('/organizacion/empresas', ['name' => 'Nueva SA', 'code' => 'nva', 'active' => true])
        ->assertSessionHasNoErrors()->assertRedirect();
    $this->actingAs($this->admin)
        ->post('/organizacion/sucursales', ['company_id' => $this->company->id, 'name' => 'Norte', 'code' => 'NTE', 'active' => true])
        ->assertSessionHasNoErrors()->assertRedirect();
    $this->actingAs($this->admin)
        ->post('/organizacion/areas', ['company_id' => $this->company->id, 'name' => 'Compras', 'active' => true])
        ->assertSessionHasNoErrors()->assertRedirect();
    $this->actingAs($this->admin)
        ->post('/organizacion/personas', ['company_id' => $this->company->id, 'full_name' => 'Proveedor Externo', 'active' => true])
        ->assertSessionHasNoErrors()->assertRedirect();

    expect(Company::where('code', 'NVA')->first()?->isFromPeople())->toBeFalse()
        ->and(Branch::where('code', 'NTE')->exists())->toBeTrue()
        ->and(Department::where('name', 'Compras')->exists())->toBeTrue()
        ->and(ResponsiblePerson::where('full_name', 'Proveedor Externo')->first()?->isFromPeople())->toBeFalse();
});

// ------------------------------------------------------------------ editar

test('own records can be edited', function () {
    $this->actingAs($this->admin)
        ->put("/organizacion/empresas/{$this->company->id}", ['name' => 'Bodega Renombrada', 'code' => 'BOD', 'active' => true])
        ->assertSessionHasNoErrors()->assertRedirect();
    $this->actingAs($this->admin)
        ->put("/organizacion/sucursales/{$this->branch->id}", ['company_id' => $this->company->id, 'name' => 'Almacén Sur', 'code' => 'ALM', 'city' => 'Cuautla', 'active' => true])
        ->assertSessionHasNoErrors()->assertRedirect();
    $this->actingAs($this->admin)
        ->put("/organizacion/areas/{$this->department->id}", ['company_id' => $this->company->id, 'name' => 'Servicios', 'active' => false])
        ->assertSessionHasNoErrors()->assertRedirect();
    $this->actingAs($this->admin)
        ->put("/organizacion/personas/{$this->person->id}", ['company_id' => $this->company->id, 'full_name' => 'Externo Editado', 'position' => 'Técnico', 'active' => true])
        ->assertSessionHasNoErrors()->assertRedirect();

    expect($this->company->fresh()->name)->toBe('Bodega Renombrada')
        ->and($this->branch->fresh()->only(['name', 'city']))->toBe(['name' => 'Almacén Sur', 'city' => 'Cuautla'])
        ->and($this->department->fresh()->only(['name', 'active']))->toBe(['name' => 'Servicios', 'active' => false])
        ->and($this->person->fresh()->only(['full_name', 'position']))->toBe(['full_name' => 'Externo Editado', 'position' => 'Técnico']);
});

test('records that come from People cannot be edited', function () {
    $this->actingAs($this->admin)
        ->put("/organizacion/empresas/{$this->peopleCompany->id}", ['name' => 'Hackeada', 'code' => 'COR', 'active' => false])
        ->assertForbidden();
    $this->actingAs($this->admin)
        ->put("/organizacion/sucursales/{$this->peopleBranch->id}", ['company_id' => $this->peopleCompany->id, 'name' => 'Hackeada', 'code' => 'MAT', 'active' => false])
        ->assertForbidden();
    $this->actingAs($this->admin)
        ->put("/organizacion/areas/{$this->peopleDepartment->id}", ['company_id' => $this->peopleCompany->id, 'name' => 'Hackeada', 'active' => false])
        ->assertForbidden();
    $this->actingAs($this->admin)
        ->put("/organizacion/personas/{$this->peoplePerson->id}", ['company_id' => $this->peopleCompany->id, 'full_name' => 'Hackeada', 'email' => 'x@example.com', 'active' => false])
        ->assertForbidden();

    expect($this->peopleCompany->fresh()->name)->toBe('Corporativo')
        ->and($this->peopleBranch->fresh()->name)->toBe('Matriz')
        ->and($this->peopleDepartment->fresh()->name)->toBe('Sistemas')
        ->and($this->peoplePerson->fresh()->only(['full_name', 'email', 'active']))
        ->toBe(['full_name' => 'Colaboradora People', 'email' => null, 'active' => true]);
});

test('an own branch in use cannot be moved to another company', function () {
    assetIn($this->company, $this->branch);

    $this->actingAs($this->admin)
        ->put("/organizacion/sucursales/{$this->branch->id}", ['company_id' => $this->peopleCompany->id, 'name' => 'Almacén Centro', 'code' => 'ALM', 'active' => true])
        ->assertSessionHasErrors(['company_id' => 'No se puede cambiar de empresa: tiene 1 activo.']);

    expect($this->branch->fresh()->company_id)->toBe($this->company->id);
});

// ---------------------------------------------------------------- eliminar

test('own records that nothing uses can be deleted', function () {
    $this->actingAs($this->admin)->delete("/organizacion/personas/{$this->person->id}")->assertSessionHasNoErrors()->assertRedirect();
    $this->actingAs($this->admin)->delete("/organizacion/areas/{$this->department->id}")->assertSessionHasNoErrors()->assertRedirect();
    $this->actingAs($this->admin)->delete("/organizacion/sucursales/{$this->branch->id}")->assertSessionHasNoErrors()->assertRedirect();
    $this->actingAs($this->admin)->delete("/organizacion/empresas/{$this->company->id}")->assertSessionHasNoErrors()->assertRedirect();

    expect(ResponsiblePerson::find($this->person->id))->toBeNull()
        ->and(Department::find($this->department->id))->toBeNull()
        ->and(Branch::find($this->branch->id))->toBeNull()
        ->and(Company::find($this->company->id))->toBeNull();
});

test('records that come from People cannot be deleted', function () {
    // Sin nada que las use, para que el rechazo sea por el origen.
    $emptyCompany = Company::create(['name' => 'Vacía People', 'code' => 'VAC', 'active' => true, 'people_empresa_id' => 8]);
    $emptyBranch = Branch::create(['company_id' => $emptyCompany->id, 'name' => 'Vacía', 'code' => 'VAC', 'active' => true, 'people_sucursal_id' => 80]);

    $this->actingAs($this->admin)->delete("/organizacion/empresas/{$emptyCompany->id}")->assertForbidden();
    $this->actingAs($this->admin)->delete("/organizacion/sucursales/{$emptyBranch->id}")->assertForbidden();
    $this->actingAs($this->admin)->delete("/organizacion/areas/{$this->peopleDepartment->id}")->assertForbidden();
    $this->actingAs($this->admin)->delete("/organizacion/personas/{$this->peoplePerson->id}")->assertForbidden();

    expect(Company::find($emptyCompany->id))->not->toBeNull()
        ->and(Branch::find($emptyBranch->id))->not->toBeNull()
        ->and(Department::find($this->peopleDepartment->id))->not->toBeNull()
        ->and(ResponsiblePerson::find($this->peoplePerson->id))->not->toBeNull();
});

test('own records in use are not deleted and the reason is explained', function () {
    assetIn($this->company, $this->branch, ['department_id' => $this->department->id, 'current_responsible_id' => $this->person->id]);
    assetIn($this->company, $this->branch, ['current_responsible_id' => $this->person->id]);
    $this->person->update(['department_id' => $this->department->id]);

    $this->actingAs($this->admin)->delete("/organizacion/empresas/{$this->company->id}")
        ->assertSessionHasErrors(['registro' => 'Tiene 2 activos, 1 sucursal, 1 área y 1 persona. Reasígnalos antes de eliminarla.']);
    $this->actingAs($this->admin)->delete("/organizacion/sucursales/{$this->branch->id}")
        ->assertSessionHasErrors(['registro' => 'Tiene 2 activos. Reasígnalos antes de eliminarla.']);
    $this->actingAs($this->admin)->delete("/organizacion/areas/{$this->department->id}")
        ->assertSessionHasErrors(['registro' => 'Tiene 1 activo y 1 persona. Reasígnalos antes de eliminarla.']);
    $this->actingAs($this->admin)->delete("/organizacion/personas/{$this->person->id}")
        ->assertSessionHasErrors(['registro' => 'Tiene 2 activos asignados. Reasígnalos antes de eliminarla.']);

    expect(Company::find($this->company->id))->not->toBeNull()
        ->and(Branch::find($this->branch->id))->not->toBeNull()
        ->and(Department::find($this->department->id))->not->toBeNull()
        ->and(ResponsiblePerson::find($this->person->id))->not->toBeNull()
        ->and(Asset::query()->count())->toBe(2);
});

// ---------------------------------------------------------------- permisos

test('without the manage permission every write is forbidden', function (string $method, string $url) {
    $url = str_replace(
        ['{company}', '{branch}', '{department}', '{person}'],
        [$this->company->id, $this->branch->id, $this->department->id, $this->person->id],
        $url,
    );

    $this->actingAs($this->viewer)->{$method}($url, [])->assertForbidden();

    expect(Company::query()->count())->toBe(2)
        ->and(Branch::query()->count())->toBe(2)
        ->and(Department::query()->count())->toBe(2)
        ->and(ResponsiblePerson::query()->count())->toBe(2);
})->with([
    ['post', '/organizacion/empresas'],
    ['put', '/organizacion/empresas/{company}'],
    ['delete', '/organizacion/empresas/{company}'],
    ['post', '/organizacion/sucursales'],
    ['put', '/organizacion/sucursales/{branch}'],
    ['delete', '/organizacion/sucursales/{branch}'],
    ['post', '/organizacion/areas'],
    ['put', '/organizacion/areas/{department}'],
    ['delete', '/organizacion/areas/{department}'],
    ['post', '/organizacion/personas'],
    ['put', '/organizacion/personas/{person}'],
    ['delete', '/organizacion/personas/{person}'],
]);
