<?php

use App\Models\Asset;
use App\Models\AssetType;
use App\Models\Branch;
use App\Models\Company;
use App\Models\User;
use Database\Seeders\PlantillasEtiquetaSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;

/**
 * Prepara permisos, plantillas de fábrica y un par de activos.
 *
 * @return array{company: Company, assets: list<Asset>}
 */
function labelsSetup(int $assets = 2): array
{
    // Las páginas Inertia no necesitan el manifiesto de Vite en pruebas.
    test()->withoutVite();
    test()->seed(RolesAndPermissionsSeeder::class);
    test()->seed(PlantillasEtiquetaSeeder::class);

    $company = Company::create(['name' => 'MR LANA', 'code' => 'CML', 'active' => true]);
    $branch = Branch::create(['company_id' => $company->id, 'name' => 'Corporativo', 'code' => 'CORP', 'active' => true]);
    $type = AssetType::create(['name' => 'Equipo de cómputo', 'code' => 'EC', 'active' => true]);

    $list = [];
    for ($i = 1; $i <= $assets; $i++) {
        $list[] = Asset::factory()->create([
            'company_id' => $company->id,
            'branch_id' => $branch->id,
            'asset_type_id' => $type->id,
            'internal_code' => sprintf('CML-EC-%03d', $i),
            'name' => "Laptop de prueba {$i}",
        ]);
    }

    return ['company' => $company, 'assets' => $list];
}

function userWith(string ...$permissions): User
{
    $user = User::factory()->create();
    if ($permissions !== []) {
        $user->givePermissionTo($permissions);
    }

    return $user;
}
