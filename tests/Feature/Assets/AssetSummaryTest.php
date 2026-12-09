<?php

use App\Enums\AssetFileType;
use App\Enums\MovementType;
use App\Models\Asset;
use App\Models\AssetFile;
use App\Models\AssetMovement;
use App\Models\AssetType;
use App\Models\Branch;
use App\Models\Company;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $this->company = Company::create(['name' => 'MR LANA', 'code' => 'CML', 'active' => true]);
    $this->branch = Branch::create(['company_id' => $this->company->id, 'name' => 'Corporativo', 'code' => 'CORP', 'active' => true]);
    $this->assetType = AssetType::create(['name' => 'Equipo de cómputo', 'code' => 'EC', 'active' => true]);

    $this->asset = Asset::factory()->create([
        'company_id' => $this->company->id,
        'branch_id' => $this->branch->id,
        'asset_type_id' => $this->assetType->id,
        'name' => 'Laptop Dell',
        'garantia_hasta' => now()->addYear()->toDateString(),
    ]);
});

test('guests cannot read the asset summary', function () {
    $this->get("/activos/{$this->asset->public_id}/resumen")->assertRedirect('/login');
});

test('a user without permission to see assets gets a 403', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->getJson("/activos/{$this->asset->public_id}/resumen")
        ->assertForbidden();
});

test('the summary returns the data the side panel needs', function () {
    $user = User::factory()->create();
    $user->assignRole('consulta');

    foreach (['a.jpg', 'b.jpg'] as $name) {
        AssetFile::create([
            'asset_id' => $this->asset->id,
            'type' => AssetFileType::Foto,
            'disk' => 'public',
            'path' => "assets/{$name}",
            'original_name' => $name,
            'mime' => 'image/jpeg',
            'size' => 10,
        ]);
    }

    AssetMovement::create([
        'asset_id' => $this->asset->id,
        'user_id' => $user->id,
        'type' => MovementType::Alta,
        'comment' => 'Alta de activo en el inventario.',
    ]);

    $this->actingAs($user)
        ->getJson("/activos/{$this->asset->public_id}/resumen")
        ->assertOk()
        ->assertJsonPath('asset.public_id', $this->asset->public_id)
        ->assertJsonPath('asset.name', 'Laptop Dell')
        ->assertJsonPath('asset.branch.name', 'Corporativo')
        ->assertJsonPath('asset.assetType.name', 'Equipo de cómputo')
        ->assertJsonPath('warranty.value', 'vigente')
        ->assertJsonPath('last_movement.user', $user->name)
        ->assertJsonPath('active_loan', null)
        ->assertJsonCount(2, 'photos')
        ->assertJsonMissingPath('asset.movements')
        ->assertJsonMissingPath('asset.files');
});

test('the summary runs a fixed number of queries regardless of history size', function () {
    $user = User::factory()->create();
    $user->assignRole('superadministrador');

    $count = function () use ($user): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->actingAs($user)->getJson("/activos/{$this->asset->public_id}/resumen")->assertOk();
        DB::disableQueryLog();

        return count(DB::getQueryLog());
    };

    $addMovement = fn (int $i) => AssetMovement::create([
        'asset_id' => $this->asset->id,
        'user_id' => $user->id,
        'type' => MovementType::Alta,
        'comment' => "Movimiento {$i}",
    ]);

    $addMovement(0);
    $count(); // Calienta la caché de permisos para comparar sólo las consultas del resumen.
    $before = $count();

    foreach (range(1, 15) as $i) {
        $addMovement($i);
    }

    expect($count())->toBe($before);
});
