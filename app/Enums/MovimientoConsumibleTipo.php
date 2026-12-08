<?php

namespace App\Enums;

enum MovimientoConsumibleTipo: string
{
    case Entrada = 'entrada';
    case Salida = 'salida';
    case AjustePositivo = 'ajuste_positivo';
    case AjusteNegativo = 'ajuste_negativo';
    case TransferenciaSalida = 'transferencia_salida';
    case TransferenciaEntrada = 'transferencia_entrada';

    public function label(): string
    {
        return match ($this) {
            self::Entrada => 'Entrada',
            self::Salida => 'Salida',
            self::AjustePositivo => 'Ajuste positivo',
            self::AjusteNegativo => 'Ajuste negativo',
            self::TransferenciaSalida => 'Transferencia (salida)',
            self::TransferenciaEntrada => 'Transferencia (entrada)',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Entrada => 'green',
            self::Salida => 'blue',
            self::AjustePositivo, self::AjusteNegativo => 'amber',
            self::TransferenciaSalida, self::TransferenciaEntrada => 'slate',
        };
    }

    /** +1 si el movimiento suma existencias, -1 si las resta. */
    public function signo(): int
    {
        return match ($this) {
            self::Entrada, self::AjustePositivo, self::TransferenciaEntrada => 1,
            self::Salida, self::AjusteNegativo, self::TransferenciaSalida => -1,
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
