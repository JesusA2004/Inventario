<?php

use App\Http\Controllers\Mantenimiento\MantenimientoController;
use App\Http\Controllers\Mantenimiento\ProveedorController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', 'active'])->group(function () {
    Route::get('mantenimientos', [MantenimientoController::class, 'index'])->name('mantenimientos.index');
    Route::post('mantenimientos', [MantenimientoController::class, 'store'])->name('mantenimientos.store');
    Route::put('mantenimientos/{mantenimiento}', [MantenimientoController::class, 'update'])->name('mantenimientos.update');
    Route::post('mantenimientos/{mantenimiento}/iniciar', [MantenimientoController::class, 'iniciar'])->name('mantenimientos.iniciar');
    Route::post('mantenimientos/{mantenimiento}/completar', [MantenimientoController::class, 'completar'])->name('mantenimientos.completar');
    Route::post('mantenimientos/{mantenimiento}/cancelar', [MantenimientoController::class, 'cancelar'])->name('mantenimientos.cancelar');

    Route::get('proveedores/buscar', [ProveedorController::class, 'search'])->name('proveedores.search');
    Route::post('proveedores', [ProveedorController::class, 'store'])->name('proveedores.store');
});
