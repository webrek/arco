<?php

namespace Webrek\Arco;

/**
 * The four ARCO rights a data subject may exercise under the LFPDPPP.
 */
enum ArcoRight: string
{
    case Acceso = 'acceso';
    case Rectificacion = 'rectificacion';
    case Cancelacion = 'cancelacion';
    case Oposicion = 'oposicion';

    public function label(): string
    {
        return match ($this) {
            self::Acceso => 'Acceso',
            self::Rectificacion => 'Rectificación',
            self::Cancelacion => 'Cancelación',
            self::Oposicion => 'Oposición',
        };
    }
}
