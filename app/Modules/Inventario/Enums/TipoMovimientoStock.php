<?php

namespace App\Modules\Inventario\Enums;

enum TipoMovimientoStock: string
{
    case Ingreso = 'Ingreso';
    case Consumo = 'Consumo';
    case Salida = 'Salida';
    case Ajuste = 'Ajuste';
    case AnulacionIngreso = 'Anulación de ingreso';
    case ProduccionTerminada = 'Producción terminada';

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
