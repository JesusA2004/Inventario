<?php

use App\Enums\MovementType;
use App\Models\Asset;
use App\Models\AssetType;
use App\Models\Branch;
use App\Models\Company;
use App\Models\ResponsiblePerson;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $this->company = Company::create(['name' => 'MR LANA', 'code' => 'CML', 'active' => true]);
    $this->branch = Branch::create(['company_id' => $this->company->id, 'name' => 'Corporativo', 'code' => 'CORP', 'active' => true]);
    $this->assetType = AssetType::create(['name' => 'Laptop', 'code' => 'LAP', 'active' => true]);

    $this->responsible = ResponsiblePerson::create([
        'company_id' => $this->company->id,
        'full_name' => 'Angélica Libreros Sandoval',
        'active' => true,
    ]);

    $this->user = User::factory()->create();
    $this->user->assignRole('superadministrador');
});

function updateResponsiblePayload(ResponsiblePerson $responsible, bool $active): array
{
    return [
        'company_id' => $responsible->company_id,
        'branch_id' => $responsible->branch_id,
        'department_id' => $responsible->department_id,
        'full_name' => $responsible->full_name,
        'position' => $responsible->position,
        'email' => $responsible->email,
        'phone' => $responsible->phone,
        'active' => $active,
    ];
}

// La baja de un responsable ya no se hace desde la app: llega desde People y
// la procesa la sincronización (ver PeopleIntegrationTest, "una baja en
// People devuelve los activos al stock"). Aquí se comprueba que la pantalla
// vieja ya no puede dar de baja ni, por lo tanto, mover activos.
test('a responsible cannot be deactivated from the app anymore', function () {
    $assets = Asset::factory()->count(2)->create([
        'company_id' => $this->company->id,
        'branch_id' => $this->branch->id,
        'asset_type_id' => $this->assetType->id,
        'current_responsible_id' => $this->responsible->id,
    ]);

    $this->actingAs($this->user)
        ->put("/responsables/{$this->responsible->id}", updateResponsiblePayload($this->responsible, false))
        ->assertMethodNotAllowed();

    expect($this->responsible->fresh()->active)->toBeTrue();

    foreach ($assets as $asset) {
        expect($asset->fresh()->current_responsible_id)->toBe($this->responsible->id)
            ->and($asset->fresh()->movements()->where('type', MovementType::CambioResponsable)->exists())->toBeFalse();
    }
});

test('a responsible cannot be reactivated from the app either', function () {
    $this->responsible->update(['active' => false]);

    $this->actingAs($this->user)
        ->put("/responsables/{$this->responsible->id}", updateResponsiblePayload($this->responsible, true))
        ->assertMethodNotAllowed();

    expect($this->responsible->fresh()->active)->toBeFalse();
});
