<?php

namespace Tests\Unit\Modules\Compras;

use App\Modules\Compras\Services\PuntuadorMulticriterio;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PuntuadorMulticriterioTest extends TestCase
{
    /**
     * @return array{pesos: array<string, float>, sin_historial: float, penalizar_cobertura: bool}
     */
    private function parametros(bool $penalizar = true): array
    {
        return [
            'pesos' => ['precio' => 0.4, 'entrega' => 0.3, 'confiabilidad' => 0.3],
            'sin_historial' => 50.0,
            'penalizar_cobertura' => $penalizar,
        ];
    }

    /**
     * @return array{cotizacion_id: int, proveedor: string, precio: float, dias: int, cobertura: float, vencida: bool, confiabilidad: float}
     */
    private function fila(int $id, float $precio, int $dias, float $cobertura = 1.0, float $confiabilidad = 100.0, bool $vencida = false): array
    {
        return [
            'cotizacion_id' => $id,
            'proveedor' => 'Proveedor '.$id,
            'precio' => $precio,
            'dias' => $dias,
            'cobertura' => $cobertura,
            'vencida' => $vencida,
            'confiabilidad' => $confiabilidad,
        ];
    }

    public function test_sin_filas_no_hay_cotizaciones_ni_recomendada(): void
    {
        // Arrange
        $puntuador = new PuntuadorMulticriterio;

        // Act
        $resultado = $puntuador->puntuar([], $this->parametros());

        // Assert
        $this->assertSame(['cotizaciones' => [], 'recomendada_id' => null], $resultado);
    }

    public function test_una_sola_fila_se_puntua_sin_recomendada(): void
    {
        // Arrange
        $puntuador = new PuntuadorMulticriterio;

        // Act
        $resultado = $puntuador->puntuar([$this->fila(1, 100.0, 5)], $this->parametros());

        // Assert
        $this->assertCount(1, $resultado['cotizaciones']);
        $this->assertSame(100.0, $resultado['cotizaciones'][0]['puntaje']);
        $this->assertNull($resultado['recomendada_id']);
    }

    public function test_normaliza_precio_y_entrega_contra_el_minimo(): void
    {
        // Arrange
        $puntuador = new PuntuadorMulticriterio;
        $filas = [$this->fila(1, 100.0, 2), $this->fila(2, 200.0, 4)];

        // Act
        $resultado = $puntuador->puntuar($filas, $this->parametros());

        // Assert
        [$a, $b] = $resultado['cotizaciones'];
        $this->assertSame(100.0, $a['precio_norm']);
        $this->assertSame(50.0, $b['precio_norm']);
        $this->assertSame(100.0, $a['entrega_norm']);
        $this->assertSame(50.0, $b['entrega_norm']);
        $this->assertSame(100.0, $a['puntaje']);
        $this->assertSame(65.0, $b['puntaje']);
        $this->assertSame(1, $resultado['recomendada_id']);
    }

    public function test_redondea_a_dos_decimales(): void
    {
        // Arrange
        $puntuador = new PuntuadorMulticriterio;
        $filas = [$this->fila(1, 100.0, 1), $this->fila(2, 300.0, 3)];

        // Act
        $resultado = $puntuador->puntuar($filas, $this->parametros());

        // Assert
        $b = $resultado['cotizaciones'][1];
        $this->assertSame(33.33, $b['precio_norm']);
        $this->assertSame(33.33, $b['entrega_norm']);
        $this->assertSame(53.33, $b['puntaje']);
    }

    public function test_precio_cero_puntua_cero_en_precio_y_no_cuenta_como_minimo(): void
    {
        // Arrange
        $puntuador = new PuntuadorMulticriterio;
        $filas = [$this->fila(1, 0.0, 2), $this->fila(2, 100.0, 2)];

        // Act
        $resultado = $puntuador->puntuar($filas, $this->parametros());

        // Assert
        $this->assertSame(0.0, $resultado['cotizaciones'][0]['precio_norm']);
        $this->assertSame(100.0, $resultado['cotizaciones'][1]['precio_norm']);
    }

    public function test_todos_los_precios_cero_puntuan_cien_por_igualdad_con_el_minimo(): void
    {
        // Arrange
        $puntuador = new PuntuadorMulticriterio;
        $filas = [$this->fila(1, 0.0, 2), $this->fila(2, 0.0, 2)];

        // Act
        $resultado = $puntuador->puntuar($filas, $this->parametros());

        // Assert
        $this->assertSame(100.0, $resultado['cotizaciones'][0]['precio_norm']);
        $this->assertSame(100.0, $resultado['cotizaciones'][1]['precio_norm']);
    }

    public function test_precios_iguales_empatan_en_precio_normalizado(): void
    {
        // Arrange
        $puntuador = new PuntuadorMulticriterio;
        $filas = [$this->fila(1, 150.0, 2), $this->fila(2, 150.0, 2)];

        // Act
        $resultado = $puntuador->puntuar($filas, $this->parametros());

        // Assert
        $this->assertSame(100.0, $resultado['cotizaciones'][0]['precio_norm']);
        $this->assertSame(100.0, $resultado['cotizaciones'][1]['precio_norm']);
    }

    public function test_dias_cero_con_minimo_positivo_puntua_cero_en_entrega(): void
    {
        // Arrange
        $puntuador = new PuntuadorMulticriterio;
        $filas = [$this->fila(1, 100.0, 0, vencida: true), $this->fila(2, 100.0, 3)];

        // Act
        $resultado = $puntuador->puntuar($filas, $this->parametros());

        // Assert
        $this->assertSame(0.0, $resultado['cotizaciones'][0]['entrega_norm']);
        $this->assertTrue($resultado['cotizaciones'][0]['vencida']);
        $this->assertSame(100.0, $resultado['cotizaciones'][1]['entrega_norm']);
    }

    public function test_todos_los_dias_cero_puntuan_cero_en_entrega(): void
    {
        // Arrange
        $puntuador = new PuntuadorMulticriterio;
        $filas = [$this->fila(1, 100.0, 0), $this->fila(2, 100.0, 0)];

        // Act
        $resultado = $puntuador->puntuar($filas, $this->parametros());

        // Assert
        $this->assertSame(0.0, $resultado['cotizaciones'][0]['entrega_norm']);
        $this->assertSame(0.0, $resultado['cotizaciones'][1]['entrega_norm']);
    }

    public function test_la_confiabilidad_se_usa_tal_cual(): void
    {
        // Arrange
        $puntuador = new PuntuadorMulticriterio;
        $filas = [$this->fila(1, 100.0, 2, confiabilidad: 40.0)];

        // Act
        $resultado = $puntuador->puntuar($filas, $this->parametros());

        // Assert
        $this->assertSame(40.0, $resultado['cotizaciones'][0]['confiabilidad_norm']);
        $this->assertSame(82.0, $resultado['cotizaciones'][0]['puntaje']);
    }

    public function test_la_penalizacion_por_cobertura_multiplica_el_puntaje(): void
    {
        // Arrange
        $puntuador = new PuntuadorMulticriterio;
        $filas = [$this->fila(1, 100.0, 2, cobertura: 0.5)];

        // Act
        $con = $puntuador->puntuar($filas, $this->parametros(true));
        $sin = $puntuador->puntuar($filas, $this->parametros(false));

        // Assert
        $this->assertSame(50.0, $con['cotizaciones'][0]['puntaje']);
        $this->assertSame(100.0, $sin['cotizaciones'][0]['puntaje']);
        $this->assertSame(0.5, $con['cotizaciones'][0]['cobertura']);
    }

    public function test_empate_exacto_no_recomienda_ninguna(): void
    {
        // Arrange
        $puntuador = new PuntuadorMulticriterio;
        $filas = [$this->fila(1, 100.0, 2), $this->fila(2, 100.0, 2)];

        // Act
        $resultado = $puntuador->puntuar($filas, $this->parametros());

        // Assert
        $this->assertNull($resultado['recomendada_id']);
    }

    public function test_diferencia_mayor_a_la_tolerancia_recomienda_la_mejor(): void
    {
        // Arrange
        $puntuador = new PuntuadorMulticriterio;
        $filas = [$this->fila(1, 100.0, 2, confiabilidad: 99.0), $this->fila(2, 100.0, 2, confiabilidad: 100.0)];

        // Act
        $resultado = $puntuador->puntuar($filas, $this->parametros());

        // Assert
        $this->assertSame(2, $resultado['recomendada_id']);
    }

    public function test_conserva_el_orden_y_los_datos_de_entrada(): void
    {
        // Arrange
        $puntuador = new PuntuadorMulticriterio;
        $filas = [$this->fila(7, 123.456, 3, 0.33333), $this->fila(5, 200.0, 6)];

        // Act
        $resultado = $puntuador->puntuar($filas, $this->parametros());

        // Assert
        $this->assertSame([7, 5], array_column($resultado['cotizaciones'], 'cotizacion_id'));
        $this->assertSame('Proveedor 7', $resultado['cotizaciones'][0]['proveedor']);
        $this->assertSame(123.46, $resultado['cotizaciones'][0]['precio']);
        $this->assertSame(0.3333, $resultado['cotizaciones'][0]['cobertura']);
        $this->assertSame(3, $resultado['cotizaciones'][0]['dias']);
    }

    /**
     * @return array<string, array{array{float, float, float}, array{float, float, float}}>
     */
    public static function pesosYNormalizados(): array
    {
        return [
            'suman uno' => [[0.4, 0.3, 0.3], [0.4, 0.3, 0.3]],
            'se reescalan' => [[1.0, 1.0, 1.0], [0.3333, 0.3333, 0.3333]],
            'proporcion 5-3-2' => [[0.5, 0.3, 0.2], [0.5, 0.3, 0.2]],
            'suma cero usa los de defecto' => [[0.0, 0.0, 0.0], [0.4, 0.3, 0.3]],
            'mayores a uno se acotan' => [[5.0, 1.0, 0.0], [0.5, 0.5, 0.0]],
            'negativos se acotan a cero' => [[-1.0, 1.0, 1.0], [0.0, 0.5, 0.5]],
            'todos negativos usan los de defecto' => [[-1.0, -2.0, -3.0], [0.4, 0.3, 0.3]],
            'redondeo a cuatro decimales' => [[0.5, 0.3, 0.1], [0.5556, 0.3333, 0.1111]],
        ];
    }

    /**
     * @param  array{float, float, float}  $entrada
     * @param  array{float, float, float}  $esperado
     */
    #[DataProvider('pesosYNormalizados')]
    public function test_normalizar_pesos(array $entrada, array $esperado): void
    {
        // Arrange
        $puntuador = new PuntuadorMulticriterio;

        // Act
        $pesos = $puntuador->normalizarPesos(...$entrada);

        // Assert
        $this->assertSame(
            ['precio' => $esperado[0], 'entrega' => $esperado[1], 'confiabilidad' => $esperado[2]],
            $pesos,
        );
    }
}
