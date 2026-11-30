<?php

namespace Tests\Feature\Modules\Predictivo;

use App\Modules\Inventario\Enums\EstadoArticulo;
use App\Modules\Inventario\Enums\OrigenArticulo;
use App\Modules\Inventario\Enums\TipoArticulo;
use App\Modules\Inventario\Models\Articulo;
use App\Modules\Predictivo\Services\RecomendarReordenamientosService;
use App\Modules\Produccion\Models\AsignacionDeEtapa;
use App\Modules\Produccion\Models\Etapa;
use App\Modules\Produccion\Models\OrdenDeProduccion;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class RecomendarReordenamientosServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(CarbonImmutable::parse('2026-11-02 08:00:00'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function servicio(): RecomendarReordenamientosService
    {
        return app(RecomendarReordenamientosService::class);
    }

    private function productoConRuta(): Articulo
    {
        $producto = Articulo::factory()->create([
            'descripcion' => 'Mesa de pino',
            'tipo' => TipoArticulo::ProductoTerminado->value,
            'origen' => OrigenArticulo::Fabricado->value,
            'estado' => EstadoArticulo::Activo->value,
        ]);

        AsignacionDeEtapa::factory()->create([
            'articulo_id' => $producto->id,
            'etapa_id' => Etapa::factory()->create(['nombre' => 'Corte'])->id,
            'tiempo_por_unidad' => 480,
            'orden' => 1,
        ]);

        return $producto;
    }

    private function orden(Articulo $producto, int $prioridad, int $cantidad, string $entrega): OrdenDeProduccion
    {
        return OrdenDeProduccion::factory()->create([
            'articulo_id' => $producto->id,
            'estado' => 'Pendiente de asignación',
            'cantidad_requerida' => $cantidad,
            'fecha_entrega' => $entrega,
            'prioridad_actual' => $prioridad,
        ]);
    }

    public function test_it_suggests_moving_a_late_order_ahead_of_a_relaxed_one(): void
    {
        // Arrange
        $producto = $this->productoConRuta();
        $holgada = $this->orden($producto, 1, 2, '2026-12-30');
        $ajustada = $this->orden($producto, 2, 1, '2026-11-03');

        // Act
        $recomendaciones = $this->servicio()->recomendar();

        // Assert
        $this->assertCount(1, $recomendaciones);
        $this->assertSame($ajustada->id, $recomendaciones[0]['orden_id']);
        $this->assertSame(2, $recomendaciones[0]['posicion_actual']);
        $this->assertSame(1, $recomendaciones[0]['posicion_sugerida']);
        $this->assertSame(1, $recomendaciones[0]['dias_retraso_antes']);
        $this->assertSame(0, $recomendaciones[0]['dias_retraso_despues']);
        $this->assertSame(1, $recomendaciones[0]['dias_netos_recuperados']);
        $this->assertSame('2026-11-02', $recomendaciones[0]['inicio_sugerido']);
        $this->assertSame([], $recomendaciones[0]['perjudicadas']);
        $this->assertStringContainsString("#{$ajustada->id}", $recomendaciones[0]['mensaje']);
        $this->assertNotSame($holgada->id, $recomendaciones[0]['orden_id']);
    }

    public function test_it_does_not_recommend_anything_when_nothing_is_late(): void
    {
        // Arrange
        $producto = $this->productoConRuta();
        $this->orden($producto, 1, 1, '2026-12-30');
        $this->orden($producto, 2, 1, '2026-12-31');

        // Act
        $recomendaciones = $this->servicio()->recomendar();

        // Assert
        $this->assertSame([], $recomendaciones);
    }

    public function test_it_names_the_orders_a_move_would_delay(): void
    {
        // Arrange
        $producto = $this->productoConRuta();
        $primera = $this->orden($producto, 1, 2, '2026-11-03');
        $segunda = $this->orden($producto, 2, 1, '2026-11-02');

        // Act
        $recomendaciones = $this->servicio()->recomendar();

        // Assert
        $this->assertCount(1, $recomendaciones);
        $this->assertSame($segunda->id, $recomendaciones[0]['orden_id']);
        $this->assertSame(2, $recomendaciones[0]['dias_retraso_antes']);
        $this->assertSame(1, $recomendaciones[0]['dias_netos_recuperados']);
        $this->assertSame(
            [['orden_id' => $primera->id, 'producto' => 'Mesa de pino', 'dias_extra' => 1]],
            $recomendaciones[0]['perjudicadas'],
        );
        $this->assertStringContainsString("#{$primera->id} (+1 d)", $recomendaciones[0]['mensaje']);
    }

    public function test_it_does_not_recommend_a_swap_that_only_moves_the_delay(): void
    {
        // Arrange
        $producto = $this->productoConRuta();
        $this->orden($producto, 1, 1, '2026-11-02');
        $this->orden($producto, 2, 1, '2026-11-02');

        // Act
        $recomendaciones = $this->servicio()->recomendar();

        // Assert
        $this->assertSame([], $recomendaciones);
    }
}
