<?php

namespace App\Enums;

enum RondaActivoEstado: string
{
    case Pendiente = 'pendiente';
    case Verificado = 'verificado';
    case NoLocalizado = 'no_localizado';
    case FueraDeRuta = 'fuera_de_ruta';
    case ConIncidencia = 'con_incidencia';

    public function label(): string
    {
        return match ($this) {
            self::Pendiente => 'Pendiente',
            self::Verificado => 'Verificado',
            self::NoLocalizado => 'No localizado',
            self::FueraDeRuta => 'Fuera de ruta',
            self::ConIncidencia => 'Con incidencia',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Pendiente => 'gray',
            self::Verificado => 'green',
            self::NoLocalizado => 'red',
            self::FueraDeRuta => 'blue',
            self::ConIncidencia => 'amber',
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
