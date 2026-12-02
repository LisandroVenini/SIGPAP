<?php

namespace Tests\Unit\Modules\Predictivo;

use App\Modules\Predictivo\Enums\UrgenciaRecomendacion;
use App\Modules\Predictivo\Services\Recomendaciones\ReglasDeUrgencia;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ReglasDeUrgenciaTest extends TestCase
{
    /**
     * @return array<string, array{int, UrgenciaRecomendacion}>
     */
    public static function diasRecuperados(): array
    {
        return [
            'negativo es baja' => [-1, UrgenciaRecomendacion::Baja],
            'cero es baja' => [0, UrgenciaRecomendacion::Baja],
            'uno es baja' => [1, UrgenciaRecomendacion::Baja],
            'dos es media' => [2, UrgenciaRecomendacion::Media],
            'tres es alta' => [3, UrgenciaRecomendacion::Alta],
            'cuatro es alta' => [4, UrgenciaRecomendacion::Alta],
        ];
    }

    #[DataProvider('diasRecuperados')]
    public function test_urgencia_de_reordenamiento_segun_dias_recuperados(int $dias, UrgenciaRecomendacion $esperada): void
    {
        // Arrange
        $reglas = new ReglasDeUrgencia;

        // Act
        $urgencia = $reglas->urgenciaDeReordenamiento($dias);

        // Assert
        $this->assertSame($esperada, $urgencia);
    }

    /**
     * Today is 2026-11-10; the order-by date is relative to it.
     *
     * @return array<string, array{?string, int, int, UrgenciaRecomendacion}>
     */
    public static function pedidos(): array
    {
        return [
            'sin fecha es alta' => [null, 3, 7, UrgenciaRecomendacion::Alta],
            'fecha igual a hoy mas margen es alta' => ['2026-11-13', 3, 7, UrgenciaRecomendacion::Alta],
            'fecha un dia antes de hoy mas margen es alta' => ['2026-11-12', 3, 7, UrgenciaRecomendacion::Alta],
            'fecha un dia despues de hoy mas margen es media' => ['2026-11-14', 3, 7, UrgenciaRecomendacion::Media],
            'fecha igual a hoy mas aviso es media' => ['2026-11-17', 3, 7, UrgenciaRecomendacion::Media],
            'fecha un dia despues de hoy mas aviso es baja' => ['2026-11-18', 3, 7, UrgenciaRecomendacion::Baja],
            'margen cero y fecha hoy es alta' => ['2026-11-10', 0, 7, UrgenciaRecomendacion::Alta],
            'margen cero y fecha manana es media' => ['2026-11-11', 0, 7, UrgenciaRecomendacion::Media],
            'aviso cero y fecha hoy mas margen es alta' => ['2026-11-13', 3, 0, UrgenciaRecomendacion::Alta],
            'aviso cero y fecha manana con margen cero es baja' => ['2026-11-11', 0, 0, UrgenciaRecomendacion::Baja],
            'aviso cero y fecha hoy mas uno con margen cero es baja' => ['2026-11-12', 0, 0, UrgenciaRecomendacion::Baja],
            'fecha pasada es alta' => ['2026-11-01', 3, 7, UrgenciaRecomendacion::Alta],
        ];
    }

    #[DataProvider('pedidos')]
    public function test_urgencia_de_pedido_segun_fecha_limite(?string $fecha, int $margen, int $aviso, UrgenciaRecomendacion $esperada): void
    {
        // Arrange
        $reglas = new ReglasDeUrgencia;
        $hoy = CarbonImmutable::parse('2026-11-10')->startOfDay();
        $fechaPedido = $fecha === null ? null : CarbonImmutable::parse($fecha);

        // Act
        $urgencia = $reglas->urgenciaDePedido($fechaPedido, $hoy, $margen, $aviso);

        // Assert
        $this->assertSame($esperada, $urgencia);
    }

    public function test_filtrar_por_tolerancia_conserva_las_que_igualan_la_tolerancia(): void
    {
        // Arrange
        $reglas = new ReglasDeUrgencia;
        $recomendaciones = [['orden_id' => 1, 'perjudicadas' => [['dias_extra' => 2], ['dias_extra' => 1]]]];

        // Act
        $resultado = $reglas->filtrarPorTolerancia($recomendaciones, 2);

        // Assert
        $this->assertSame($recomendaciones, $resultado);
    }

    public function test_filtrar_por_tolerancia_descarta_si_alguna_perjudicada_supera_la_tolerancia(): void
    {
        // Arrange
        $reglas = new ReglasDeUrgencia;
        $recomendaciones = [['orden_id' => 1, 'perjudicadas' => [['dias_extra' => 1], ['dias_extra' => 3]]]];

        // Act
        $resultado = $reglas->filtrarPorTolerancia($recomendaciones, 2);

        // Assert
        $this->assertSame([], $resultado);
    }

    public function test_filtrar_por_tolerancia_conserva_las_que_no_perjudican_a_nadie(): void
    {
        // Arrange
        $reglas = new ReglasDeUrgencia;
        $recomendaciones = [['orden_id' => 1, 'perjudicadas' => []]];

        // Act
        $resultado = $reglas->filtrarPorTolerancia($recomendaciones, 0);

        // Assert
        $this->assertSame($recomendaciones, $resultado);
    }

    public function test_filtrar_por_tolerancia_con_lista_vacia_devuelve_lista_vacia(): void
    {
        // Arrange
        $reglas = new ReglasDeUrgencia;

        // Act
        $resultado = $reglas->filtrarPorTolerancia([], 2);

        // Assert
        $this->assertSame([], $resultado);
    }

    public function test_filtrar_por_tolerancia_conserva_las_claves_y_el_orden_de_las_que_quedan(): void
    {
        // Arrange
        $reglas = new ReglasDeUrgencia;
        $a = ['orden_id' => 1, 'perjudicadas' => [['dias_extra' => 1]]];
        $b = ['orden_id' => 2, 'perjudicadas' => [['dias_extra' => 5]]];
        $c = ['orden_id' => 3, 'perjudicadas' => [['dias_extra' => 2]]];

        // Act
        $resultado = $reglas->filtrarPorTolerancia([$a, $b, $c], 2);

        // Assert
        $this->assertSame([0 => $a, 2 => $c], $resultado);
    }
}
