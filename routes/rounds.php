<?php

use App\Http\Controllers\Rondas\RondaController;
use App\Http\Controllers\Rondas\RondaEjecucionController;
use Illuminate\Support\Facades\Route;

/*
| Rondas de escaneo: recorridos programados en los que un responsable
| verifica con el QR que los activos siguen en su lugar.
*/
Route::middleware(['auth', 'verified', 'active'])->group(function () {
    Route::get('rondas', [RondaController::class, 'index'])->name('rondas.index');
    Route::get('rondas/crear', [RondaController::class, 'create'])->name('rondas.create');
    Route::post('rondas', [RondaController::class, 'store'])->name('rondas.store');
    Route::get('rondas/conteo-esperado', [RondaController::class, 'conteoEsperados'])->name('rondas.conteo');

    Route::get('rondas/{ronda}', [RondaController::class, 'show'])->whereNumber('ronda')->name('rondas.show');
    Route::get('rondas/{ronda}/pdf', [RondaController::class, 'pdf'])->whereNumber('ronda')->name('rondas.pdf');
    Route::post('rondas/{ronda}/cancelar', [RondaController::class, 'cancelar'])->whereNumber('ronda')->name('rondas.cancelar');

    Route::get('rondas/{ronda}/ejecutar', [RondaEjecucionController::class, 'ejecutar'])->whereNumber('ronda')->name('rondas.ejecutar');
    Route::post('rondas/{ronda}/iniciar', [RondaEjecucionController::class, 'iniciar'])->whereNumber('ronda')->name('rondas.iniciar');
    Route::post('rondas/{ronda}/completar', [RondaEjecucionController::class, 'completar'])->whereNumber('ronda')->name('rondas.completar');

    // Lecturas desde el teléfono: límite generoso para recorridos rápidos.
    Route::middleware('throttle:240,1')->scopeBindings()->group(function () {
        Route::post('rondas/{ronda}/escanear', [RondaEjecucionController::class, 'escanear'])->whereNumber('ronda')->name('rondas.escanear');
        Route::post('rondas/{ronda}/activos/{activo}/condicion', [RondaEjecucionController::class, 'condicion'])
            ->whereNumber(['ronda', 'activo'])->name('rondas.activos.condicion');
        Route::post('rondas/{ronda}/activos/{activo}/marcar', [RondaEjecucionController::class, 'marcar'])
            ->whereNumber(['ronda', 'activo'])->name('rondas.activos.marcar');
    });
});
