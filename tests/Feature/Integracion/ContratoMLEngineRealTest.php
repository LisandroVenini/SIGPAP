<?php

namespace Tests\Feature\Integracion;

use App\Modules\Predictivo\Services\MLEngineException;
use App\Modules\Predictivo\Services\ProcesoMLEngine;
use Tests\TestCase;

/**
 * Laravel <-> Python contract verified against the real engine process
 * (stdin/stdout JSON), one block per engine operation.
 */
class ContratoMLEngineRealTest extends TestCase
{
    private string $directorioModelos;

    private string|false $directorioPrevio;

    private mixed $servidorPrevio = null;

    private mixed $entornoPrevio = null;

    protected function setUp(): void
    {
        parent::setUp();

        if (! is_file(base_path('ml-engine/.venv/bin/python'))) {
            $this->markTestSkipped('The ml-engine virtualenv is not installed.');
        }

        // Isolate the serialized models so training never touches ml-engine/models.
        $this->directorioPrevio = getenv('PREDICTIVO_MODEL_DIR');
        $this->servidorPrevio = $_SERVER['PREDICTIVO_MODEL_DIR'] ?? null;
        $this->entornoPrevio = $_ENV['PREDICTIVO_MODEL_DIR'] ?? null;
        $this->directorioModelos = sys_get_temp_dir().'/sigpap-ml-contrato-'.bin2hex(random_bytes(6));
        mkdir($this->directorioModelos, 0777, true);
        putenv('PREDICTIVO_MODEL_DIR='.$this->directorioModelos);
        $_SERVER['PREDICTIVO_MODEL_DIR'] = $this->directorioModelos;
        $_ENV['PREDICTIVO_MODEL_DIR'] = $this->directorioModelos;
    }

    protected function tearDown(): void
    {
        if (isset($this->directorioModelos)) {
            foreach (glob($this->directorioModelos.'/*') ?: [] as $archivo) {
                @unlink($archivo);
            }
            @rmdir($this->directorioModelos);

            $this->restaurar($_SERVER, $this->servidorPrevio);
            $this->restaurar($_ENV, $this->entornoPrevio);
            putenv($this->directorioPrevio === false
                ? 'PREDICTIVO_MODEL_DIR'
                : 'PREDICTIVO_MODEL_DIR='.$this->directorioPrevio);
        }

        parent::tearDown();
    }

    /**
     * Puts back the value a superglobal held before the test, or removes the
     * key when it was not set, so later tests in the process see the same env.
     *
     * @param  array<string, mixed>  $superglobal
     */
    private function restaurar(array &$superglobal, mixed $previo): void
    {
        if ($previo === null) {
            unset($superglobal['PREDICTIVO_MODEL_DIR']);

            return;
        }

        $superglobal['PREDICTIVO_MODEL_DIR'] = $previo;
    }

    private function motor(): ProcesoMLEngine
    {
        return new ProcesoMLEngine([
            ...(array) config('predictivo.ml_engine'),
            'binary' => base_path('ml-engine/.venv/bin/python'),
            'script' => base_path('ml-engine/main.py'),
        ]);
    }

    /**
     * @return array<int, array{fecha: string, cantidad_conformada: float}>
     */
    private function muestras(): array
    {
        return [
            ['fecha' => '2026-11-02', 'cantidad_conformada' => 40.0],
            ['fecha' => '2026-11-03', 'cantidad_conformada' => 44.0],
            ['fecha' => '2026-11-04', 'cantidad_conformada' => 48.0],
            ['fecha' => '2026-11-05', 'cantidad_conformada' => 50.0],
        ];
    }

    public function test_entrenar_returns_the_metrics_and_persists_the_model_in_the_isolated_directory(): void
    {
        // Arrange
        $motor = $this->motor();

        // Act
        $resultado = $motor->entrenar([
            'etapa_id' => 7,
            'tiempo_por_unidad' => 10.0,
            'muestras' => $this->muestras(),
        ]);

        // Assert
        $this->assertSame(7, $resultado['etapa_id']);
        $this->assertSame(4, $resultado['n_muestras']);
        $this->assertTrue($resultado['guardado']);
        $this->assertSame(4, $resultado['metricas']['n_muestras']);
        $this->assertIsFloat($resultado['metricas']['mae']);
        $this->assertArrayHasKey('r2', $resultado['metricas']);
        $this->assertNull($resultado['metricas_anteriores']);
        $this->assertSame(['r2' => null, 'mae' => null], $resultado['delta']);
        $this->assertFileExists($this->directorioModelos.'/trr_7.joblib');
    }

    public function test_entrenar_reports_the_previous_metrics_when_retraining(): void
    {
        // Arrange
        $motor = $this->motor();
        $datos = ['etapa_id' => 7, 'tiempo_por_unidad' => 10.0, 'muestras' => $this->muestras()];
        $motor->entrenar($datos);

        // Act
        $resultado = $motor->entrenar($datos);

        // Assert
        $this->assertIsArray($resultado['metricas_anteriores']);
        $this->assertArrayHasKey('mae', $resultado['metricas_anteriores']);
        $this->assertArrayHasKey('r2', $resultado['delta']);
        $this->assertArrayHasKey('mae', $resultado['delta']);
    }

    public function test_entrenar_rejects_too_few_samples_with_a_domain_error(): void
    {
        // Arrange
        $motor = $this->motor();

        // Act
        try {
            $motor->entrenar([
                'etapa_id' => 7,
                'tiempo_por_unidad' => 10.0,
                'muestras' => array_slice($this->muestras(), 0, 2),
            ]);
            $this->fail('A MLEngineException was expected.');
        } catch (MLEngineException $error) {
            // Assert
            $this->assertSame('entrenar', $error->operacion);
            $this->assertSame('muestras_insuficientes', $error->codigo);
            $this->assertFileDoesNotExist($this->directorioModelos.'/trr_7.joblib');
        }
    }

    public function test_predecir_trr_without_samples_falls_back_to_the_standard_rate(): void
    {
        // Arrange
        $motor = $this->motor();

        // Act
        $resultado = $motor->predecirTasaDeRendimiento([
            'etapa_id' => 9,
            'tiempo_por_unidad' => 10.0,
            'cantidad_pendiente' => 96.0,
            'fecha_base' => '2026-11-10',
            'muestras' => [],
        ]);

        // Assert
        $this->assertSame(9, $resultado['etapa_id']);
        $this->assertSame('estandar', $resultado['origen']);
        $this->assertSame(1.0, (float) $resultado['valor']);
        $this->assertSame(0.0, (float) $resultado['desviacion']);
        $this->assertSame(2.0, (float) $resultado['dias_proyectados']);
        $this->assertSame(0, $resultado['metricas']['n_muestras']);
        $this->assertNull($resultado['metricas']['r2']);
    }

    public function test_predecir_trr_with_enough_samples_fits_a_model_on_the_fly(): void
    {
        // Arrange
        $motor = $this->motor();

        // Act
        $resultado = $motor->predecirTasaDeRendimiento([
            'etapa_id' => 9,
            'tiempo_por_unidad' => 10.0,
            'cantidad_pendiente' => 100.0,
            'fecha_base' => '2026-11-06',
            'muestras' => $this->muestras(),
        ]);

        // Assert
        $this->assertSame('modelo_ajustado', $resultado['origen']);
        $this->assertIsFloat($resultado['valor']);
        $this->assertGreaterThan(0, $resultado['valor']);
        $this->assertGreaterThan(0, $resultado['dias_proyectados']);
        $this->assertSame(4, $resultado['metricas']['n_muestras']);
        $this->assertFileDoesNotExist($this->directorioModelos.'/trr_9.joblib');
    }

    public function test_predecir_trr_uses_the_persisted_model_after_training(): void
    {
        // Arrange
        $motor = $this->motor();
        $motor->entrenar(['etapa_id' => 9, 'tiempo_por_unidad' => 10.0, 'muestras' => $this->muestras()]);

        // Act
        $resultado = $motor->predecirTasaDeRendimiento([
            'etapa_id' => 9,
            'tiempo_por_unidad' => 10.0,
            'cantidad_pendiente' => 100.0,
            'fecha_base' => '2026-11-06',
            'muestras' => [],
        ]);

        // Assert
        $this->assertSame('modelo', $resultado['origen']);
        $this->assertSame(4, $resultado['metricas']['n_muestras']);
    }

    public function test_predecir_trr_rejects_a_negative_pending_quantity(): void
    {
        // Arrange
        $motor = $this->motor();

        // Act
        try {
            $motor->predecirTasaDeRendimiento([
                'etapa_id' => 9,
                'tiempo_por_unidad' => 10.0,
                'cantidad_pendiente' => -1.0,
                'fecha_base' => '2026-11-06',
                'muestras' => [],
            ]);
            $this->fail('A MLEngineException was expected.');
        } catch (MLEngineException $error) {
            // Assert
            $this->assertSame('predecir_trr', $error->operacion);
            $this->assertSame('cantidad_invalida', $error->codigo);
        }
    }

    public function test_evaluar_riesgo_returns_the_criticality_rows_the_consumers_read(): void
    {
        // Arrange
        $motor = $this->motor();

        // Act
        $resultado = $motor->evaluarRiesgoSuministro([
            'fecha_base' => '2026-11-10',
            'dias_aviso' => 7,
            'insumos' => [
                [
                    'articulo_id' => 1, 'stock_fisico' => 10.0, 'comprometido' => 0.0,
                    'consumo_diario' => 5.0, 'lead_time_dias' => 5.0,
                    'stock_minimo' => 5.0, 'stock_maximo' => 100.0,
                ],
                [
                    'articulo_id' => 2, 'stock_fisico' => 1000.0, 'comprometido' => 0.0,
                    'consumo_diario' => 1.0, 'lead_time_dias' => 2.0,
                    'stock_minimo' => 5.0, 'stock_maximo' => 100.0,
                ],
            ],
        ]);

        // Assert
        $this->assertSame(2, $resultado['evaluados']);
        $this->assertCount(1, $resultado['criticidad']);

        $fila = $resultado['criticidad'][0];
        $this->assertSame(1, $fila['articulo_id']);
        $this->assertSame('alto', $fila['riesgo']);
        $this->assertSame('quiebre_antes_de_reposicion', $fila['motivo']);
        $this->assertSame(2.0, (float) $fila['dias_hasta_quiebre']);
        $this->assertSame('2026-11-12', $fila['fecha_quiebre']);
        // The order date is clamped to the base date: 11-12 minus the 5-day lead time would fall in the past.
        $this->assertSame('2026-11-10', $fila['fecha_limite_pedido']);
        $this->assertSame(5.0, (float) $fila['lead_time_dias']);
        $this->assertSame(90.0, (float) $fila['cantidad_sugerida']);
        foreach (['disponible', 'consumo_diario'] as $clave) {
            $this->assertArrayHasKey($clave, $fila);
        }
    }

    public function test_evaluar_riesgo_falls_back_to_the_static_threshold_without_history(): void
    {
        // Arrange
        $motor = $this->motor();

        // Act
        $resultado = $motor->evaluarRiesgoSuministro([
            'fecha_base' => '2026-11-10',
            'dias_aviso' => 7,
            'insumos' => [[
                'articulo_id' => 3, 'stock_fisico' => 2.0, 'comprometido' => 0.0,
                'consumo_diario' => 0.0, 'lead_time_dias' => 0.0,
                'stock_minimo' => 5.0, 'stock_maximo' => 20.0,
            ]],
        ]);

        // Assert
        $fila = $resultado['criticidad'][0];
        $this->assertSame('umbral_estatico', $fila['motivo']);
        $this->assertSame('alto', $fila['riesgo']);
        $this->assertNull($fila['dias_hasta_quiebre']);
        $this->assertNull($fila['fecha_limite_pedido']);
        $this->assertSame(18.0, (float) $fila['cantidad_sugerida']);
    }

    public function test_evaluar_riesgo_rejects_a_malformed_date_with_a_domain_error(): void
    {
        // Arrange
        $motor = $this->motor();

        // Act
        try {
            $motor->evaluarRiesgoSuministro(['fecha_base' => 'no-es-fecha', 'dias_aviso' => 7, 'insumos' => []]);
            $this->fail('A MLEngineException was expected.');
        } catch (MLEngineException $error) {
            // Assert
            $this->assertSame('evaluar_riesgo', $error->operacion);
            $this->assertSame('campo_invalido', $error->codigo);
        }
    }

    public function test_resolver_disponibilidad_returns_a_strong_variation_with_its_reasons(): void
    {
        // Arrange
        $motor = $this->motor();

        // Act
        $resultado = $motor->resolverDisponibilidad([
            'cantidad_disponible' => 40.0,
            'precio_unitario' => 200.0,
            'precio_referencia' => 100.0,
            'umbral' => 0.15,
            'fecha_prometida' => '2026-12-10',
            'fecha_requerida' => '2026-12-05',
        ]);

        // Assert
        $this->assertSame('Variación Fuerte', $resultado['escenario']);
        $this->assertSame(['precio_sobre_umbral', 'fecha_fuera_del_cronograma'], $resultado['motivos']);
        $this->assertSame(1.0, (float) $resultado['desviacion_precio']);
        $this->assertSame(5, $resultado['dias_de_atraso']);
    }

    public function test_resolver_disponibilidad_returns_ideal_when_price_and_date_are_within_limits(): void
    {
        // Arrange
        $motor = $this->motor();

        // Act
        $resultado = $motor->resolverDisponibilidad([
            'cantidad_disponible' => 40.0,
            'precio_unitario' => 105.0,
            'precio_referencia' => null,
            'umbral' => 0.15,
            'fecha_prometida' => '2026-12-01',
            'fecha_requerida' => null,
        ]);

        // Assert
        $this->assertSame('Ideal', $resultado['escenario']);
        $this->assertSame([], $resultado['motivos']);
        $this->assertNull($resultado['desviacion_precio']);
        $this->assertNull($resultado['dias_de_atraso']);
    }

    public function test_resolver_disponibilidad_returns_sin_stock_when_nothing_is_available(): void
    {
        // Arrange
        $motor = $this->motor();

        // Act
        $resultado = $motor->resolverDisponibilidad([
            'cantidad_disponible' => 0.0,
            'precio_unitario' => 100.0,
            'precio_referencia' => 100.0,
            'umbral' => 0.15,
            'fecha_prometida' => '2026-12-01',
            'fecha_requerida' => null,
        ]);

        // Assert
        $this->assertSame('Sin Stock', $resultado['escenario']);
        $this->assertSame(['sin_stock'], $resultado['motivos']);
    }

    public function test_resolver_disponibilidad_rejects_a_non_positive_price(): void
    {
        // Arrange
        $motor = $this->motor();

        // Act
        try {
            $motor->resolverDisponibilidad([
                'cantidad_disponible' => 10.0,
                'precio_unitario' => 0.0,
                'umbral' => 0.15,
                'fecha_prometida' => '2026-12-01',
            ]);
            $this->fail('A MLEngineException was expected.');
        } catch (MLEngineException $error) {
            // Assert
            $this->assertSame('resolver_disponibilidad', $error->operacion);
            $this->assertSame('precio_invalido', $error->codigo);
        }
    }
}
