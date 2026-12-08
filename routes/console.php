<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Integración con Mr. Lana People (docs/INTEGRACION_PEOPLE.md).
Schedule::command('people:sincronizar --programada')
    ->everyFifteenMinutes()->withoutOverlapping(30)->runInBackground();
Schedule::command('people:sincronizar --completa --programada')
    ->dailyAt('03:10')->withoutOverlapping(60);
Schedule::command('people:enviar-eventos')
    ->everyMinute()->withoutOverlapping(5);

// Rondas de escaneo: cierra como vencidas las que pasaron su plazo y continúa las series.
Schedule::command('rondas:marcar-vencidas')
    ->dailyAt('00:15')->withoutOverlapping(30);
