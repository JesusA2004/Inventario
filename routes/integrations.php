<?php

use App\Http\Controllers\Integraciones\PeopleIntegrationController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', 'active'])->prefix('integraciones/people')->name('integrations.people.')->group(function () {
    Route::get('/', [PeopleIntegrationController::class, 'index'])->name('index');
    Route::post('probar', [PeopleIntegrationController::class, 'probar'])->name('test');
    Route::post('sincronizar', [PeopleIntegrationController::class, 'sincronizar'])->name('sync');
    Route::post('enviar', [PeopleIntegrationController::class, 'enviar'])->name('send');
    Route::post('eventos/reintentar', [PeopleIntegrationController::class, 'reintentarTodos'])->name('events.retry-all');
    Route::post('eventos/{evento}/reintentar', [PeopleIntegrationController::class, 'reintentar'])->name('events.retry');
    Route::post('eventos/{evento}/descartar', [PeopleIntegrationController::class, 'descartar'])->name('events.discard');
    Route::post('devoluciones/{devolucion}/recepcion', [PeopleIntegrationController::class, 'recibir'])->name('returns.receive');
});
