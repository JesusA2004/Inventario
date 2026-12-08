<?php

namespace App\Console\Commands;

use App\Services\People\PeopleSyncService;
use Illuminate\Console\Command;

class PeopleSincronizarCommand extends Command
{
    protected $signature = 'people:sincronizar
        {--completa : Recorre todo el directorio en lugar de sólo los cambios}
        {--programada : Marca la corrida como programada (scheduler)}';

    protected $description = 'Sincroniza empresas, sucursales y colaboradores desde Mr. Lana People';

    public function handle(PeopleSyncService $sync): int
    {
        if (! config('people.activa')) {
            $this->components->warn('La integración con People está desactivada (PEOPLE_INTEGRACION_ACTIVA=false).');

            return self::SUCCESS;
        }

        $registro = $sync->sincronizar($this->option('completa') ? 'completa' : 'incremental', $this->option('programada') ? 'programada' : 'consola');

        foreach ($registro->resumen ?? [] as $clave => $valor) {
            $this->components->twoColumnDetail(str_replace('_', ' ', $clave), (string) $valor);
        }
        foreach ($registro->avisos ?? [] as $aviso) {
            $this->components->warn($aviso);
        }

        if ($registro->estado === 'fallida') {
            $this->components->error((string) $registro->error);

            return self::FAILURE;
        }

        $this->components->info("Sincronización {$registro->estado}.");

        return self::SUCCESS;
    }
}
