<?php

namespace Tests\Unit\Modules\Predictivo;

use App\Modules\Predictivo\Enums\EstadoRecomendacion;
use App\Modules\Predictivo\Enums\TipoRecomendacion;
use App\Modules\Predictivo\Enums\UrgenciaRecomendacion;
use App\Modules\Produccion\Enums\MotivoCambioPrioridad;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class RecomendacionEnumsTest extends TestCase
{
    /**
     * @return array<string, array{TipoRecomendacion, string, string}>
     */
    public static function tipos(): array
    {
        return [
            'reordenar cola' => [TipoRecomendacion::ReordenarCola, 'Reordenar la cola', 'produccion.gestionar'],
            'pedir insumo' => [TipoRecomendacion::PedirInsumo, 'Pedir insumo', 'compras.gestionar'],
            'veredicto de pedido' => [TipoRecomendacion::VeredictoPedido, 'Pedido urgente', 'predictivo.simular'],
        ];
    }

    #[DataProvider('tipos')]
    public function test_cada_tipo_tiene_su_etiqueta_y_su_permiso_para_decidir(
        TipoRecomendacion $tipo,
        string $etiqueta,
        string $permiso,
    ): void {
        // Act
        $etiquetaObtenida = $tipo->etiqueta();
        $permisoObtenido = $tipo->permisoParaDecidir();

        // Assert
        $this->assertSame($etiqueta, $etiquetaObtenida);
        $this->assertSame($permiso, $permisoObtenido);
    }

    public function test_solo_reordenar_la_cola_exige_motivos_al_aplicar(): void
    {
        // Act
        $motivosReordenar = TipoRecomendacion::ReordenarCola->motivosAlAplicar();
        $motivosPedir = TipoRecomendacion::PedirInsumo->motivosAlAplicar();
        $motivosVeredicto = TipoRecomendacion::VeredictoPedido->motivosAlAplicar();

        // Assert
        $this->assertSame(MotivoCambioPrioridad::values(), $motivosReordenar);
        $this->assertNotEmpty($motivosReordenar);
        $this->assertSame([], $motivosPedir);
        $this->assertSame([], $motivosVeredicto);
    }

    public function test_el_peso_de_la_urgencia_ordena_alta_media_baja(): void
    {
        // Act
        $pesos = array_map(fn (UrgenciaRecomendacion $urgencia): int => $urgencia->peso(), UrgenciaRecomendacion::cases());

        // Assert
        $this->assertSame([3, 2, 1], $pesos);
        $this->assertGreaterThan(UrgenciaRecomendacion::Media->peso(), UrgenciaRecomendacion::Alta->peso());
        $this->assertGreaterThan(UrgenciaRecomendacion::Baja->peso(), UrgenciaRecomendacion::Media->peso());
    }

    public function test_las_opciones_combinan_valor_y_etiqueta_de_cada_caso(): void
    {
        // Act
        $opcionesDeEstado = EstadoRecomendacion::opciones();
        $opcionesDeUrgencia = UrgenciaRecomendacion::opciones();
        $opcionesDeTipo = TipoRecomendacion::opciones();

        // Assert
        $this->assertSame([
            ['valor' => 'nueva', 'etiqueta' => 'Nueva'],
            ['valor' => 'aceptada', 'etiqueta' => 'Aceptada'],
            ['valor' => 'descartada', 'etiqueta' => 'Descartada'],
            ['valor' => 'vencida', 'etiqueta' => 'Vencida'],
        ], $opcionesDeEstado);
        $this->assertSame([
            ['valor' => 'alta', 'etiqueta' => 'Alta'],
            ['valor' => 'media', 'etiqueta' => 'Media'],
            ['valor' => 'baja', 'etiqueta' => 'Baja'],
        ], $opcionesDeUrgencia);
        $this->assertSame(TipoRecomendacion::values(), array_column($opcionesDeTipo, 'valor'));
    }
}
