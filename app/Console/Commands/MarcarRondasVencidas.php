<?php

namespace App\Console\Commands;

use App\Services\Rondas\RondaService;
use Illuminate\Console\Command;

class MarcarRondasVencidas extends Command
{
    protected $signature = 'rondas:marcar-vencidas';

    protected $description = 'Marca como vencidas las rondas no completadas cuyo plazo ya pasó y programa la siguiente de cada serie';

    public function handle(RondaService $rondas): int
    {
        $total = $rondas->marcarVencidas();

        $this->components->info($total === 1 ? 'Se marcó 1 ronda como vencida.' : "Se marcaron {$total} rondas como vencidas.");

        return self::SUCCESS;
    }
}
