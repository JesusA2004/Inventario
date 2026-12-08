<?php

namespace App\Services\Depreciacion;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

enum EstadoGarantia: string
{
    case Vigente = 'vigente';
    case PorVencer = 'por_vencer';
    case Vencida = 'vencida';
    case SinGarantia = 'sin_garantia';

    /** Días antes del vencimiento a partir de los cuales se avisa. */
    public const int DIAS_AVISO = 60;

    public static function para(?CarbonInterface $garantiaHasta, ?CarbonInterface $hoy = null): self
    {
        if (! $garantiaHasta) {
            return self::SinGarantia;
        }

        $hoy = Carbon::parse(($hoy ?? now())->toDateString());
        $vence = Carbon::parse($garantiaHasta->toDateString());

        if ($vence->lt($hoy)) {
            return self::Vencida;
        }

        return $hoy->diffInDays($vence) <= self::DIAS_AVISO ? self::PorVencer : self::Vigente;
    }

    public function label(): string
    {
        return match ($this) {
            self::Vigente => 'Garantía vigente',
            self::PorVencer => 'Garantía por vencer',
            self::Vencida => 'Garantía vencida',
            self::SinGarantia => 'Sin garantía',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Vigente => 'green',
            self::PorVencer => 'amber',
            self::Vencida => 'red',
            self::SinGarantia => 'gray',
        };
    }

    /**
     * @return array{value: string, label: string, color: string, hasta: ?string, dias_restantes: ?int}
     */
    public static function resumen(?CarbonInterface $garantiaHasta, ?CarbonInterface $hoy = null): array
    {
        $estado = self::para($garantiaHasta, $hoy);
        $hoy = Carbon::parse(($hoy ?? now())->toDateString());

        return [
            'value' => $estado->value,
            'label' => $estado->label(),
            'color' => $estado->color(),
            'hasta' => $garantiaHasta?->toDateString(),
            'dias_restantes' => $garantiaHasta ? (int) $hoy->diffInDays(Carbon::parse($garantiaHasta->toDateString()), false) : null,
        ];
    }
}
