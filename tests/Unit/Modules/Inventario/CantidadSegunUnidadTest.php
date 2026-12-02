<?php

namespace Tests\Unit\Modules\Inventario;

use App\Modules\Inventario\Rules\CantidadSegunUnidad;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Unit scope: the whole-number short-circuit, which never consults the unit of
 * measure. The fractional branch reads the database and stays covered by the
 * integration test in tests/Feature/Modules/Inventario/CantidadSegunUnidadTest.php.
 */
class CantidadSegunUnidadTest extends TestCase
{
    /**
     * @return array<string, array{mixed}>
     */
    public static function valoresQueNoConsultanLaUnidad(): array
    {
        return [
            'entero' => [5],
            'cero' => [0],
            'entero negativo' => [-3],
            'texto entero' => ['12'],
            'flotante sin decimales' => [5.0],
            'texto con decimales en cero' => ['5.00'],
            'texto no numérico' => ['abc'],
            'nulo' => [null],
            'texto vacío' => [''],
        ];
    }

    #[DataProvider('valoresQueNoConsultanLaUnidad')]
    public function test_los_enteros_y_los_valores_no_numericos_pasan_sin_consultar_la_unidad(mixed $valor): void
    {
        // Arrange
        $regla = CantidadSegunUnidad::delArticulo(1);
        $fallo = null;

        // Act
        $regla->validate('cantidad', $valor, function (string $mensaje) use (&$fallo): void {
            $fallo = $mensaje;
        });

        // Assert
        $this->assertNull($fallo);
    }
}
