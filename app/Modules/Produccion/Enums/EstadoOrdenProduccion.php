<?php

namespace App\Modules\Produccion\Enums;

enum EstadoOrdenProduccion: string
{
    case Pendiente = 'Pendiente de asignación';
    case PendientePorInsumos = 'Pendiente por Insumos';
    case Asignada = 'Asignada';
    case EnCurso = 'En Curso';
    case PendienteDeCalidad = 'Pendiente de control de calidad';
    case Pospuesta = 'Pospuesta';
    case Cerrada = 'Cerrada';
    case Anulada = 'Anulada';

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * States of the orders that are still open and occupy the schedule.
     *
     * @return array<int, string>
     */
    public static function activos(): array
    {
        return [
            self::Pendiente->value,
            self::PendientePorInsumos->value,
            self::Asignada->value,
            self::EnCurso->value,
            self::PendienteDeCalidad->value,
            self::Pospuesta->value,
        ];
    }

    /**
     * States of the orders that already started on the shop floor.
     *
     * @return array<int, string>
     */
    public static function enProduccion(): array
    {
        return [self::EnCurso->value, self::PendienteDeCalidad->value];
    }
}
