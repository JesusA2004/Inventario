<?php

namespace App\Console\Commands;

use App\Services\People\PeopleOutboxSender;
use Illuminate\Console\Command;

class PeopleEnviarEventosCommand extends Command
{
    protected $signature = 'people:enviar-eventos';

    protected $description = 'Envía a People las asignaciones y devoluciones de activos pendientes';

    public function handle(PeopleOutboxSender $sender): int
    {
        if (! config('people.activa')) {
            return self::SUCCESS;
        }

        $r = $sender->enviarPendientes();
        $this->components->twoColumnDetail('Enviados', (string) $r['enviados']);
        $this->components->twoColumnDetail('Aplicados', (string) $r['cerrados']);
        $this->components->twoColumnDetail('Requieren revisión', (string) $r['revision']);
        $this->components->twoColumnDetail('Por reintentar', (string) $r['reintentar']);

        if ($r['error'] !== null) {
            $this->components->warn($r['error']);
        }

        return self::SUCCESS;
    }
}
