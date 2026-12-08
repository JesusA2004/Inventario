<?php

namespace App\Services\Rondas;

use App\Models\RondaEscaneo;
use Illuminate\Http\Request;

/**
 * Datos del dispositivo y la ubicación en el momento de la lectura.
 */
final readonly class ContextoEscaneo
{
    public function __construct(
        public ?float $lat = null,
        public ?float $lng = null,
        public ?float $precisionM = null,
        public ?string $userAgent = null,
        public ?string $ip = null,
        public string $origen = RondaEscaneo::ORIGEN_CAMARA,
    ) {}

    /**
     * @param  array<string, mixed>  $datos
     */
    public static function desdeRequest(Request $request, array $datos = []): self
    {
        $lat = isset($datos['lat']) ? (float) $datos['lat'] : null;
        $lng = isset($datos['lng']) ? (float) $datos['lng'] : null;

        // Solo se guardan coordenadas completas.
        if ($lat === null || $lng === null) {
            $lat = $lng = null;
        }

        $userAgent = $request->userAgent();

        return new self(
            lat: $lat,
            lng: $lng,
            precisionM: $lat !== null && isset($datos['precision']) ? round((float) $datos['precision'], 1) : null,
            userAgent: $userAgent !== null ? mb_substr($userAgent, 0, 255) : null,
            ip: $request->ip(),
            origen: ($datos['origen'] ?? null) === RondaEscaneo::ORIGEN_MANUAL ? RondaEscaneo::ORIGEN_MANUAL : RondaEscaneo::ORIGEN_CAMARA,
        );
    }
}
