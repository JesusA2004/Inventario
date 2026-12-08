<?php

use App\Http\Controllers\Organization\OrganizationController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', 'active'])->group(function () {
    Route::get('organizacion', [OrganizationController::class, 'index'])->name('organization.index');
    Route::get('organizacion/personas/{responsable}/activos', [OrganizationController::class, 'personAssets'])
        ->name('organization.people.assets');
});
