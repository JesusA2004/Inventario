<?php

namespace App\Jobs;

use App\Services\People\PeopleOutboxSender;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class EnviarEventosPeopleJob implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $uniqueFor = 60;

    public function handle(PeopleOutboxSender $sender): void
    {
        $sender->enviarPendientes();
    }
}
