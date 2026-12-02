<?php

namespace Tests\Unit\Modules\Produccion;

use App\Modules\Produccion\Services\DesgasteDeMaquinaria;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class DesgasteDeMaquinariaTest extends TestCase
{
    /**
     * @return array<string, array{float, float, float}>
     */
    public static function casosDeAcumulacion(): array
    {
        return [
            'desde cero' => [0.0, 5.0, 5.0],
            'suma simple' => [10.5, 2.25, 12.75],
            'sin cantidad' => [7.0, 0.0, 7.0],
            'error binario de coma flotante' => [0.1, 0.2, 0.3],
            'redondea hacia arriba en la mitad' => [1.0, 0.005, 1.01],
            'descarta milesimas por debajo de la mitad' => [1.0, 0.004, 1.0],
            'redondea tres decimales' => [2.001, 0.0044, 2.01],
        ];
    }

    #[DataProvider('casosDeAcumulacion')]
    public function test_acumular_suma_y_redondea_a_dos_decimales(float $actual, float $cantidad, float $esperado): void
    {
        // Arrange
        $desgaste = new DesgasteDeMaquinaria;

        // Act
        $resultado = $desgaste->acumular($actual, $cantidad);

        // Assert
        $this->assertSame($esperado, $resultado);
    }

    /**
     * @return array<string, array{float, float, bool}>
     */
    public static function casosDeUmbral(): array
    {
        return [
            'igual al umbral bloquea' => [100.0, 100.0, true],
            'justo por debajo no bloquea' => [99.99, 100.0, false],
            'justo por encima bloquea' => [100.01, 100.0, true],
            'muy por encima bloquea' => [500.0, 100.0, true],
            'desgaste cero no bloquea' => [0.0, 100.0, false],
            'umbral minimo igualado' => [0.01, 0.01, true],
            'umbral minimo no alcanzado' => [0.0, 0.01, false],
        ];
    }

    #[DataProvider('casosDeUmbral')]
    public function test_alcanza_umbral_compara_con_mayor_o_igual(float $desgaste, float $umbral, bool $esperado): void
    {
        // Arrange
        $servicio = new DesgasteDeMaquinaria;

        // Act
        $resultado = $servicio->alcanzaUmbral($desgaste, $umbral);

        // Assert
        $this->assertSame($esperado, $resultado);
    }

    /**
     * @return array<string, array{float, bool}>
     */
    public static function casosDeUmbralValido(): array
    {
        return [
            'cero es invalido' => [0.0, false],
            'negativo es invalido' => [-1.0, false],
            'negativo minimo es invalido' => [-0.01, false],
            'positivo minimo es valido' => [0.01, true],
            'positivo grande es valido' => [1000.0, true],
        ];
    }

    #[DataProvider('casosDeUmbralValido')]
    public function test_umbral_valido_exige_mayor_a_cero(float $umbral, bool $esperado): void
    {
        // Arrange
        $servicio = new DesgasteDeMaquinaria;

        // Act
        $resultado = $servicio->umbralValido($umbral);

        // Assert
        $this->assertSame($esperado, $resultado);
    }
}
