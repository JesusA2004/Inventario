<?php

namespace App\Enums;

enum MantenimientoEstado: string
{
    case Programado = 'programado';
    case EnProceso = 'en_proceso';
    case Completado = 'completado';
    case Cancelado = 'cancelado';

    public function label(): string
    {
        return match ($this) {
            self::Programado => 'Programado',
            self::EnProceso => 'En proceso',
            self::Completado => 'Completado',
            self::Cancelado => 'Cancelado',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Programado => 'blue',
            self::EnProceso => 'amber',
            self::Completado => 'green',
            self::Cancelado => 'gray',
        };
    }

    public function abierto(): bool
    {
        return $this === self::Programado || $this === self::EnProceso;
    }

    /**
     * @return array<int, array{value: string, label: string, color: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $case) => ['value' => $case->value, 'label' => $case->label(), 'color' => $case->color()],
            self::cases(),
        );
    }
}
