<?php

namespace App\Modules\Predictivo\Services\Recomendaciones;

use App\Modules\Predictivo\Enums\TipoRecomendacion;

/**
 * Calculates the live recommendations of one kind from the current data.
 */
interface GeneradorDeRecomendaciones
{
    public function tipo(): TipoRecomendacion;

    /**
     * @return array<int, array{clave: string, urgencia: string, titulo: string, mensaje: string, impacto_dias?: float|int|null, accion?: array<string, mixed>, evidencia?: array<string, mixed>, firma: string, orden_de_produccion_id?: int|null, articulo_id?: int|null, escenario_de_simulacion_id?: int|null}>
     */
    public function generar(): array;
}
