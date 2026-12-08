<?php

namespace App\Jobs;

use App\Models\Integracion\WebhookRecibido;
use App\Services\People\PeopleSyncService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SincronizarColaboradorPeopleJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    /** @var list<int> */
    public array $backoff = [30, 120, 600, 1800];

    public function __construct(public int $colaboradorId, public ?int $webhookId = null) {}

    public function handle(PeopleSyncService $sync): void
    {
        $registro = $sync->sincronizarColaborador($this->colaboradorId, 'webhook');

        if ($this->webhookId !== null) {
            WebhookRecibido::query()->whereKey($this->webhookId)->update([
                'estado' => $registro->estado === 'fallida' ? 'error' : 'procesado',
                'error' => $registro->error,
                'procesado_en' => now(),
            ]);
        }

        if ($registro->estado === 'fallida') {
            $this->release($this->backoff[min($this->attempts() - 1, count($this->backoff) - 1)]);
        }
    }
}
