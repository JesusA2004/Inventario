<?php

namespace App\Services\Rondas;

use App\Enums\RondaEscaneoResultado;
use App\Models\Asset;
use App\Models\Ronda;
use App\Models\RondaActivo;
use App\Models\RondaEscaneo;

final readonly class ResultadoEscaneo
{
    public function __construct(
        public RondaEscaneoResultado $resultado,
        public string $mensaje,
        public Ronda $ronda,
        public RondaEscaneo $escaneo,
        public ?Asset $asset = null,
        public ?RondaActivo $activo = null,
    ) {}

    /**
     * Una lectura cuenta como avance cuando agrega un activo a la ronda.
     */
    public function registroAvance(): bool
    {
        return in_array($this->resultado, [RondaEscaneoResultado::Verificado, RondaEscaneoResultado::FueraDeRuta], true);
    }
}
