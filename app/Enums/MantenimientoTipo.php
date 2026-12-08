<?php

namespace App\Enums;

enum MantenimientoTipo: string
{
    case Preventivo = 'preventivo';
    case Correctivo = 'correctivo';
    case Garantia = 'garantia';

    public function label(): string
    {
        return match ($this) {
            self::Preventivo => 'Preventivo',
            self::Correctivo => 'Correctivo',
            self::Garantia => 'Garantía',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Preventivo => 'blue',
            self::Correctivo => 'red',
            self::Garantia => 'amber',
        };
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
