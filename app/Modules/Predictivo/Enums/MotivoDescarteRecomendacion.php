<?php

namespace App\Modules\Predictivo\Enums;

enum MotivoDescarteRecomendacion: string
{
    case NoAplicaAhora = 'No aplica ahora';
    case DatosIncorrectos = 'Datos incorrectos';
    case YaResuelto = 'Ya resuelto';
    case Otro = 'Otro';

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
