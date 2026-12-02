<?php

namespace Tests\Unit\Modules\Compras;

use App\Modules\Compras\Services\CalculadoraDePuntajeDeProveedor;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class CalculadoraDePuntajeDeProveedorTest extends TestCase
{
    private const PESOS = ['perfecta' => 1.0, 'retraso' => 0.6, 'faltante' => 0.3, 'rotura' => 0.0];

    /**
     * @return array<string, array{array<int, string>, string}>
     */
    public static function incidenciasYCategoria(): array
    {
        return [
            'sin incidencias' => [[], 'perfecta'],
            'solo retraso' => [['retraso'], 'retraso'],
            'solo faltante' => [['faltante'], 'faltante'],
            'solo rotura' => [['rotura'], 'rotura'],
            'retraso y faltante' => [['retraso', 'faltante'], 'faltante'],
            'retraso y rotura' => [['retraso', 'rotura'], 'rotura'],
            'faltante y rotura' => [['faltante', 'rotura'], 'rotura'],
            'las tres' => [['retraso', 'faltante', 'rotura'], 'rotura'],
            'orden invertido' => [['rotura', 'retraso'], 'rotura'],
            'mayusculas y espacios' => [['  ROTURA '], 'rotura'],
            'tipo desconocido' => [['otro'], 'perfecta'],
            'repetidas' => [['retraso', 'retraso'], 'retraso'],
        ];
    }

    /**
     * @param  array<int, string>  $tipos
     */
    #[DataProvider('incidenciasYCategoria')]
    public function test_categoria_de_entrega_toma_la_peor_incidencia(array $tipos, string $esperada): void
    {
        // Arrange
        $calculadora = new CalculadoraDePuntajeDeProveedor;

        // Act
        $categoria = $calculadora->categoriaDeEntrega($tipos);

        // Assert
        $this->assertSame($esperada, $categoria);
    }

    public function test_puntaje_de_entregas_todas_perfectas_es_cien(): void
    {
        // Arrange
        $calculadora = new CalculadoraDePuntajeDeProveedor;

        // Act
        $puntaje = $calculadora->puntaje(['perfecta', 'perfecta', 'perfecta'], self::PESOS);

        // Assert
        $this->assertSame(100.0, $puntaje);
    }

    public function test_puntaje_de_entregas_todas_roturas_es_cero(): void
    {
        // Arrange
        $calculadora = new CalculadoraDePuntajeDeProveedor;

        // Act
        $puntaje = $calculadora->puntaje(['rotura', 'rotura'], self::PESOS);

        // Assert
        $this->assertSame(0.0, $puntaje);
    }

    public function test_puntaje_promedia_los_pesos_de_las_categorias(): void
    {
        // Arrange
        $calculadora = new CalculadoraDePuntajeDeProveedor;

        // Act
        $puntaje = $calculadora->puntaje(['perfecta', 'retraso', 'faltante', 'rotura'], self::PESOS);

        // Assert
        $this->assertSame(47.5, $puntaje);
    }

    public function test_puntaje_redondea_a_dos_decimales(): void
    {
        // Arrange
        $calculadora = new CalculadoraDePuntajeDeProveedor;

        // Act
        $puntaje = $calculadora->puntaje(['perfecta', 'perfecta', 'rotura'], self::PESOS);

        // Assert
        $this->assertSame(66.67, $puntaje);
    }

    public function test_puntaje_respeta_pesos_personalizados(): void
    {
        // Arrange
        $calculadora = new CalculadoraDePuntajeDeProveedor;
        $pesos = ['perfecta' => 0.5, 'retraso' => 0.5, 'faltante' => 0.5, 'rotura' => 0.5];

        // Act
        $puntaje = $calculadora->puntaje(['perfecta', 'rotura'], $pesos);

        // Assert
        $this->assertSame(50.0, $puntaje);
    }

    public function test_puntaje_sin_entregas_lanza_error_de_division_por_cero(): void
    {
        // Arrange
        $calculadora = new CalculadoraDePuntajeDeProveedor;

        // Assert
        $this->expectException(\DivisionByZeroError::class);

        // Act
        $calculadora->puntaje([], self::PESOS);
    }
}
