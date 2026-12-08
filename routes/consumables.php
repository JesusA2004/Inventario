<?php

use App\Http\Controllers\Consumibles\AlmacenController;
use App\Http\Controllers\Consumibles\ConsumibleController;
use App\Http\Controllers\Consumibles\MovimientoConsumibleController;
use Illuminate\Support\Facades\Route;

/*
 * Consumibles: productos controlados por cantidad (SKU) con existencias por
 * almacén. Los movimientos son inmutables: no existen rutas para editarlos
 * ni eliminarlos; las correcciones se registran como ajustes.
 */
Route::middleware(['auth', 'verified', 'active'])->group(function () {
    Route::get('consumibles/exportar', [ConsumibleController::class, 'export'])->name('consumibles.export');
    Route::get('consumibles/movimientos', [MovimientoConsumibleController::class, 'index'])->name('consumibles.movimientos.index');

    Route::get('consumibles/almacenes', [AlmacenController::class, 'index'])->name('consumibles.almacenes.index');
    Route::post('consumibles/almacenes', [AlmacenController::class, 'store'])->name('consumibles.almacenes.store');
    Route::put('consumibles/almacenes/{almacen}', [AlmacenController::class, 'update'])->name('consumibles.almacenes.update');

    Route::resource('consumibles', ConsumibleController::class)
        ->parameters(['consumibles' => 'consumible'])
        ->names('consumibles')
        ->except(['destroy']);

    Route::get('consumibles/{consumible}/kardex/exportar', [ConsumibleController::class, 'exportKardex'])->name('consumibles.kardex.export');
    Route::post('consumibles/{consumible}/entradas', [MovimientoConsumibleController::class, 'entrada'])->name('consumibles.entradas.store');
    Route::post('consumibles/{consumible}/salidas', [MovimientoConsumibleController::class, 'salida'])->name('consumibles.salidas.store');
    Route::post('consumibles/{consumible}/ajustes', [MovimientoConsumibleController::class, 'ajuste'])->name('consumibles.ajustes.store');
    Route::post('consumibles/{consumible}/transferencias', [MovimientoConsumibleController::class, 'transferencia'])->name('consumibles.transferencias.store');
});
