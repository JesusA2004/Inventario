<?php

use App\Models\Asset;
use App\Models\AssetType;
use App\Models\Branch;
use App\Models\Company;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    $company = Company::create(['name' => 'MR LANA', 'code' => 'CML', 'active' => true]);
    $branch = Branch::create(['company_id' => $company->id, 'name' => 'Corporativo', 'code' => 'CORP', 'active' => true]);
    $type = AssetType::create(['name' => 'Laptop', 'code' => 'LAP', 'active' => true]);
    $this->asset = Asset::factory()->create(['company_id' => $company->id, 'branch_id' => $branch->id, 'asset_type_id' => $type->id]);
});

test('el expediente del activo se descarga en PDF', function () {
    $user = User::factory()->create();
    $user->assignRole('consulta');

    $this->actingAs($user)->get("/activos/{$this->asset->public_id}/expediente.pdf")
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');
});

test('el expediente exige permiso para ver activos', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get("/activos/{$this->asset->public_id}/expediente.pdf")->assertForbidden();
});
