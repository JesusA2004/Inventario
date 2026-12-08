<?php

namespace App\Console\Commands;

use App\Services\People\PeopleConnectionTester;
use Illuminate\Console\Command;

class PeopleProbarCommand extends Command
{
    protected $signature = 'people:probar';

    protected $description = 'Verifica la conexión y las habilidades del token de People';

    public function handle(PeopleConnectionTester $tester): int
    {
        $r = $tester->probar();

        foreach ($r['verificaciones'] as $v) {
            $v['ok'] ? $this->components->info($v['nombre'].': '.$v['detalle']) : $this->components->error($v['nombre'].': '.$v['detalle']);
        }

        return $r['ok'] ? self::SUCCESS : self::FAILURE;
    }
}
