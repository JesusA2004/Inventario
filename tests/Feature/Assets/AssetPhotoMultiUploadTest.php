<?php

use App\Http\Requests\Assets\StoreAssetFileRequest;
use App\Models\Asset;
use App\Models\AssetType;
use App\Models\Branch;
use App\Models\Company;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
    Storage::fake('local');

    $this->seed(RolesAndPermissionsSeeder::class);

    $company = Company::create(['name' => 'MR LANA', 'code' => 'CML', 'active' => true]);
    $branch = Branch::create(['company_id' => $company->id, 'name' => 'Corporativo', 'code' => 'CORP', 'active' => true]);
    $assetType = AssetType::create(['name' => 'Laptop', 'code' => 'LAP', 'active' => true]);

    $this->asset = Asset::factory()->create([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'asset_type_id' => $assetType->id,
    ]);

    $this->url = "/activos/{$this->asset->public_id}/archivos";
});

function photoUploader(string $role = 'sistemas'): User
{
    $user = User::factory()->create();
    $user->assignRole($role);

    return $user;
}

test('several photos can be uploaded in one request', function () {
    $this->actingAs(photoUploader())->post($this->url, [
        'type' => 'foto',
        'files' => [
            UploadedFile::fake()->image('uno.jpg'),
            UploadedFile::fake()->image('dos.jpg'),
            UploadedFile::fake()->image('tres.jpg'),
        ],
    ])->assertRedirect()->assertSessionHasNoErrors();

    $photos = $this->asset->files()->where('type', 'foto')->get();

    expect($photos)->toHaveCount(3)
        ->and($photos->pluck('disk')->unique()->all())->toBe(['public']);

    $photos->each(fn ($photo) => Storage::disk('public')->assertExists($photo->path));
});

test('a json upload returns the stored photos', function () {
    $response = $this->actingAs(photoUploader())->postJson($this->url, [
        'type' => 'foto',
        'files' => [
            UploadedFile::fake()->image('uno.jpg'),
            UploadedFile::fake()->image('dos.jpg'),
        ],
    ]);

    $response->assertCreated()
        ->assertJsonCount(2, 'files')
        ->assertJsonStructure(['files' => [['id', 'type', 'url', 'original_name', 'created_at']]])
        ->assertJsonPath('files.0.type', 'foto')
        ->assertJsonPath('files.0.original_name', 'uno.jpg');

    expect($this->asset->files()->count())->toBe(2);
});

test('the single file field keeps working next to the multiple one', function () {
    $this->actingAs(photoUploader())->postJson($this->url, [
        'type' => 'foto',
        'file' => UploadedFile::fake()->image('sola.jpg'),
    ])->assertCreated()->assertJsonCount(1, 'files');

    expect($this->asset->files()->where('type', 'foto')->count())->toBe(1);
});

test('more than the maximum number of photos per request is rejected', function () {
    $files = array_map(
        fn (int $i) => UploadedFile::fake()->image("foto-{$i}.jpg", 10, 10),
        range(1, StoreAssetFileRequest::MAX_FILES + 1),
    );

    $this->actingAs(photoUploader())
        ->postJson($this->url, ['type' => 'foto', 'files' => $files])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('files');

    expect($this->asset->files()->count())->toBe(0);
});

test('a non image file inside the photo batch is rejected and nothing is stored', function () {
    $this->actingAs(photoUploader())->postJson($this->url, [
        'type' => 'foto',
        'files' => [
            UploadedFile::fake()->image('bien.jpg'),
            UploadedFile::fake()->create('shell.php', 10, 'application/x-php'),
        ],
    ])->assertUnprocessable()->assertJsonValidationErrors('files.1');

    expect($this->asset->files()->count())->toBe(0);
});

test('a photo over the size limit is rejected', function () {
    $this->actingAs(photoUploader())->postJson($this->url, [
        'type' => 'foto',
        'files' => [UploadedFile::fake()->image('enorme.jpg')->size(StoreAssetFileRequest::MAX_PHOTO_KB + 1)],
    ])->assertUnprocessable()->assertJsonValidationErrors('files.0');
});

test('an upload without any file is rejected', function () {
    $this->actingAs(photoUploader())
        ->postJson($this->url, ['type' => 'foto'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['file', 'files']);
});

test('users without permission to edit assets cannot upload photos', function (string $role) {
    $this->actingAs(photoUploader($role))->post($this->url, [
        'type' => 'foto',
        'files' => [UploadedFile::fake()->image('uno.jpg')],
    ])->assertForbidden();

    expect($this->asset->files()->count())->toBe(0);
})->with(['consulta', 'auditor', 'rondas']);

test('guests cannot upload photos', function () {
    $this->post($this->url, [
        'type' => 'foto',
        'files' => [UploadedFile::fake()->image('uno.jpg')],
    ])->assertRedirect('/login');

    expect($this->asset->files()->count())->toBe(0);
});

test('users without permission cannot delete photos', function () {
    $file = $this->asset->files()->create([
        'type' => 'foto',
        'disk' => 'public',
        'path' => 'assets/1/foto/test.jpg',
        'original_name' => 'test.jpg',
        'mime' => 'image/jpeg',
        'size' => 100,
    ]);

    $this->actingAs(photoUploader('consulta'))
        ->delete("{$this->url}/{$file->id}")
        ->assertForbidden();

    expect($this->asset->files()->count())->toBe(1);
});
