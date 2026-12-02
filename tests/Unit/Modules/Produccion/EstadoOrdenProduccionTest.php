<?php

namespace Tests\Unit\Modules\Produccion;

use App\Modules\Produccion\Enums\EstadoOrdenProduccion;
use PHPUnit\Framework\TestCase;

class EstadoOrdenProduccionTest extends TestCase
{
    public function test_values_devuelve_los_ocho_estados_en_orden(): void
    {
        // Act
        $valores = EstadoOrdenProduccion::values();

        // Assert
        $this->assertSame([
            'Pendiente de asignación',
            'Pendiente por Insumos',
            'Asignada',
            'En Curso',
            'Pendiente de control de calidad',
            'Pospuesta',
            'Cerrada',
            'Anulada',
        ], $valores);
    }

    public function test_activos_excluye_solo_los_estados_terminales(): void
    {
        // Act
        $activos = EstadoOrdenProduccion::activos();

        // Assert
        $terminales = array_values(array_diff(EstadoOrdenProduccion::values(), $activos));
        $this->assertSame(
            [EstadoOrdenProduccion::Cerrada->value, EstadoOrdenProduccion::Anulada->value],
            $terminales,
        );
        $this->assertCount(6, $activos);
    }

    public function test_en_produccion_son_en_curso_y_pendiente_de_calidad(): void
    {
        // Act
        $enProduccion = EstadoOrdenProduccion::enProduccion();

        // Assert
        $this->assertSame(
            [EstadoOrdenProduccion::EnCurso->value, EstadoOrdenProduccion::PendienteDeCalidad->value],
            $enProduccion,
        );
    }

    public function test_todo_estado_en_produccion_es_un_estado_activo(): void
    {
        // Act
        $fueraDeActivos = array_diff(EstadoOrdenProduccion::enProduccion(), EstadoOrdenProduccion::activos());

        // Assert
        $this->assertSame([], $fueraDeActivos);
    }
}
