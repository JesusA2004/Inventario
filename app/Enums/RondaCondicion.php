<?php

namespace App\Enums;

enum RondaCondicion: string
{
    case Bueno = 'bueno';
    case Regular = 'regular';
    case Danado = 'danado';

    public function label(): string
    {
        return match ($this) {
            self::Bueno => 'Bueno',
            self::Regular => 'Regular',
            self::Danado => 'Dañado',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Bueno => 'green',
            self::Regular => 'amber',
            self::Danado => 'red',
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
