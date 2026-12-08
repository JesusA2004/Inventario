<?php

namespace App\Enums;

use Carbon\CarbonImmutable;

enum RondaRecurrencia: string
{
    case Ninguna = 'ninguna';
    case Diaria = 'diaria';
    case Semanal = 'semanal';
    case Quincenal = 'quincenal';
    case Mensual = 'mensual';

    public function label(): string
    {
        return match ($this) {
            self::Ninguna => 'No se repite',
            self::Diaria => 'Diaria',
            self::Semanal => 'Semanal',
            self::Quincenal => 'Quincenal',
            self::Mensual => 'Mensual',
        };
    }

    public function repite(): bool
    {
        return $this !== self::Ninguna;
    }

    /**
     * Siguiente fecha de la serie a partir de una fecha dada.
     */
    public function siguiente(CarbonImmutable $fecha): CarbonImmutable
    {
        return match ($this) {
            self::Ninguna => $fecha,
            self::Diaria => $fecha->addDay(),
            self::Semanal => $fecha->addWeek(),
            self::Quincenal => $fecha->addWeeks(2),
            self::Mensual => $fecha->addMonthNoOverflow(),
        };
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $case) => ['value' => $case->value, 'label' => $case->label()],
            self::cases(),
        );
    }
}
