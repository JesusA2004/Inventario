<?php

namespace App\Enums;

/**
 * Resultado de cada intento registrado en la bitácora de la ronda. Los
 * primeros cinco provienen de una lectura (cámara o captura manual del
 * código); los dos últimos, de una marca manual sobre un activo pendiente.
 */
enum RondaEscaneoResultado: string
{
    case Verificado = 'verificado';
    case Duplicado = 'duplicado';
    case FueraDeRuta = 'fuera_de_ruta';
    case NoReconocido = 'no_reconocido';
    case RondaCerrada = 'ronda_cerrada';
    case MarcadoNoLocalizado = 'marcado_no_localizado';
    case MarcadoIncidencia = 'marcado_incidencia';

    public function label(): string
    {
        return match ($this) {
            self::Verificado => 'Verificado',
            self::Duplicado => 'Ya registrado',
            self::FueraDeRuta => 'Fuera de ruta',
            self::NoReconocido => 'Código no reconocido',
            self::RondaCerrada => 'Ronda cerrada',
            self::MarcadoNoLocalizado => 'Marcado como no localizado',
            self::MarcadoIncidencia => 'Marcado con incidencia',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Verificado => 'green',
            self::Duplicado => 'slate',
            self::FueraDeRuta => 'blue',
            self::NoReconocido => 'red',
            self::RondaCerrada => 'gray',
            self::MarcadoNoLocalizado => 'red',
            self::MarcadoIncidencia => 'amber',
        };
    }
}
