<?php

namespace App\Enums;

enum RondaEstado: string
{
    case Programada = 'programada';
    case EnCurso = 'en_curso';
    case Completada = 'completada';
    case Vencida = 'vencida';
    case Cancelada = 'cancelada';

    public function label(): string
    {
        return match ($this) {
            self::Programada => 'Programada',
            self::EnCurso => 'En curso',
            self::Completada => 'Completada',
            self::Vencida => 'Vencida',
            self::Cancelada => 'Cancelada',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Programada => 'slate',
            self::EnCurso => 'blue',
            self::Completada => 'green',
            self::Vencida => 'amber',
            self::Cancelada => 'gray',
        };
    }

    /**
     * Una ronda vencida sigue abierta: se puede ejecutar tarde, pero queda
     * marcada como fuera de plazo. Solo completada y cancelada la cierran.
     */
    public function estaAbierta(): bool
    {
        return in_array($this, [self::Programada, self::EnCurso, self::Vencida], true);
    }

    /**
     * @return list<self>
     */
    public static function abiertas(): array
    {
        return [self::Programada, self::EnCurso, self::Vencida];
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
