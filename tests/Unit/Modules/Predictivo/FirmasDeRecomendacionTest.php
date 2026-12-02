<?php

namespace Tests\Unit\Modules\Predictivo;

use App\Modules\Predictivo\Services\Recomendaciones\FirmaDeCola;
use App\Modules\Predictivo\Services\Recomendaciones\FirmaDeInsumo;
use PHPUnit\Framework\TestCase;

class FirmasDeRecomendacionTest extends TestCase
{
    /**
     * @return array<string, mixed>
     */
    private function fila(array $cambios = []): array
    {
        return array_merge([
            'orden_id' => 10,
            'prioridad' => 1,
            'estado' => 'Asignada',
            'fecha_entrega' => '2026-12-15',
            'etapas' => [
                ['fin_en' => '2026-12-10 12:00:00'],
                ['fin_en' => '2026-12-12 18:00:00'],
                ['fin_en' => null],
            ],
        ], $cambios);
    }

    public function test_la_firma_de_la_cola_es_estable_para_la_misma_cola(): void
    {
        // Arrange
        $firma = new FirmaDeCola;

        // Act
        $primera = $firma->desde([$this->fila(), $this->fila(['orden_id' => 11, 'prioridad' => 2])]);
        $segunda = $firma->desde([$this->fila(), $this->fila(['orden_id' => 11, 'prioridad' => 2])]);

        // Assert
        $this->assertSame($primera, $segunda);
        $this->assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $primera);
    }

    public function test_la_firma_de_la_cola_cambia_si_cambia_el_orden_de_las_filas(): void
    {
        // Arrange
        $firma = new FirmaDeCola;
        $a = $this->fila();
        $b = $this->fila(['orden_id' => 11]);

        // Act
        $original = $firma->desde([$a, $b]);
        $invertida = $firma->desde([$b, $a]);

        // Assert
        $this->assertNotSame($original, $invertida);
    }

    public function test_la_firma_de_la_cola_ignora_las_claves_del_arreglo(): void
    {
        // Arrange
        $firma = new FirmaDeCola;

        // Act
        $lista = $firma->desde([$this->fila()]);
        $conClave = $firma->desde(['orden-10' => $this->fila()]);

        // Assert
        $this->assertSame($lista, $conClave);
    }

    public function test_la_firma_de_la_cola_solo_depende_del_fin_mas_tardio_de_las_etapas(): void
    {
        // Arrange
        $firma = new FirmaDeCola;
        $mismoFin = $this->fila(['etapas' => [['fin_en' => '2026-12-12 18:00:00']]]);
        $otroFin = $this->fila(['etapas' => [['fin_en' => '2026-12-13 08:00:00']]]);

        // Act
        $original = $firma->desde([$this->fila()]);

        // Assert
        $this->assertSame($original, $firma->desde([$mismoFin]));
        $this->assertNotSame($original, $firma->desde([$otroFin]));
    }

    public function test_la_firma_de_la_cola_cambia_con_la_prioridad_o_el_estado(): void
    {
        // Arrange
        $firma = new FirmaDeCola;
        $original = $firma->desde([$this->fila()]);

        // Act
        $otraPrioridad = $firma->desde([$this->fila(['prioridad' => 2])]);
        $otroEstado = $firma->desde([$this->fila(['estado' => 'En Curso'])]);

        // Assert
        $this->assertNotSame($original, $otraPrioridad);
        $this->assertNotSame($original, $otroEstado);
    }

    public function test_la_firma_del_insumo_redondea_el_disponible_a_dos_decimales(): void
    {
        // Arrange
        $firma = new FirmaDeInsumo;

        // Act
        $base = $firma->desde(['articulo_id' => 5, 'disponible' => 12.34]);
        $mismoRedondeo = $firma->desde(['articulo_id' => '5', 'disponible' => 12.344, 'fecha' => '2026-12-01']);
        $otroRedondeo = $firma->desde(['articulo_id' => 5, 'disponible' => 12.345]);

        // Assert
        $this->assertSame($base, $mismoRedondeo);
        $this->assertNotSame($base, $otroRedondeo);
    }

    public function test_la_firma_del_insumo_distingue_articulos(): void
    {
        // Arrange
        $firma = new FirmaDeInsumo;

        // Act
        $articuloCinco = $firma->desde(['articulo_id' => 5, 'disponible' => 10]);
        $articuloSeis = $firma->desde(['articulo_id' => 6, 'disponible' => 10]);

        // Assert
        $this->assertNotSame($articuloCinco, $articuloSeis);
    }
}
