<?php

use App\Http\Controllers\Integraciones\PeopleWebhookController;
use Illuminate\Support\Facades\Route;

// Avisos firmados (HMAC) que envía Mr. Lana People. Ver docs/CONTRATO_PEOPLE_ACTIVOS.md §3.
Route::post('integraciones/people/webhook', PeopleWebhookController::class)
    ->middleware('throttle:120,1')
    ->name('api.people.webhook');
