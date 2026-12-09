<?php

use App\Http\Controllers\Catalogs\BranchController;
use App\Http\Controllers\Catalogs\CompanyController;
use App\Http\Controllers\Catalogs\DepartmentController;
use App\Http\Controllers\Catalogs\ResponsiblePersonController;
use App\Http\Controllers\Organization\OrganizationController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', 'active'])->group(function () {
    Route::get('organizacion', [OrganizationController::class, 'index'])->name('organization.index');
    Route::get('organizacion/personas/{responsable}/activos', [OrganizationController::class, 'personAssets'])
        ->name('organization.people.assets');

    // Alta, edición y baja de los registros PROPIOS (los que no vienen de
    // People). Los controladores exigen `gestionar-catalogos` y rechazan con
    // 403 cualquier registro vinculado a People.
    Route::prefix('organizacion')->name('organization.')->group(function () {
        Route::post('empresas', [CompanyController::class, 'store'])->name('companies.store');
        Route::put('empresas/{company}', [CompanyController::class, 'update'])->name('companies.update');
        Route::delete('empresas/{company}', [CompanyController::class, 'destroy'])->name('companies.destroy');

        Route::post('sucursales', [BranchController::class, 'store'])->name('branches.store');
        Route::put('sucursales/{branch}', [BranchController::class, 'update'])->name('branches.update');
        Route::delete('sucursales/{branch}', [BranchController::class, 'destroy'])->name('branches.destroy');

        Route::post('areas', [DepartmentController::class, 'store'])->name('departments.store');
        Route::put('areas/{department}', [DepartmentController::class, 'update'])->name('departments.update');
        Route::delete('areas/{department}', [DepartmentController::class, 'destroy'])->name('departments.destroy');

        Route::post('personas', [ResponsiblePersonController::class, 'store'])->name('people.store');
        Route::put('personas/{responsable}', [ResponsiblePersonController::class, 'update'])->name('people.update');
        Route::delete('personas/{responsable}', [ResponsiblePersonController::class, 'destroy'])->name('people.destroy');
    });
});
