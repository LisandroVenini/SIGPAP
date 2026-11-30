<?php

namespace Tests\Feature\Modules\Produccion;

use App\Modules\Inventario\Enums\EstadoArticulo;
use App\Modules\Inventario\Enums\OrigenArticulo;
use App\Modules\Inventario\Enums\TipoArticulo;
use App\Modules\Inventario\Models\Articulo;
use App\Modules\Produccion\Enums\EstadoOrdenProduccion;
use App\Modules\Produccion\Models\AsignacionDeEtapa;
use App\Modules\Produccion\Models\ComponenteDeReceta;
use App\Modules\Produccion\Models\Etapa;
use App\Modules\Produccion\Models\OrdenDeProduccion;
use App\Modules\Produccion\Models\ParteDiario;
use App\Modules\Produccion\Models\PlanificacionDeProduccion;
use App\Modules\Produccion\Models\Receta;
use App\Modules\Produccion\Queries\AvancePorEtapasQuery;
use App\Modules\Produccion\Queries\CalidadQuery;
use App\Modules\Produccion\Services\GestionCalidadService;
use App\Modules\Usuarios\Enums\Rol;
use App\Modules\Usuarios\Models\Usuario;
use App\Shared\Alertas\Models\Alerta;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\ReglaDeAlertaSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class GestionCalidadServiceTest extends TestCase
{
    use RefreshDatabase;

    private function actor(): Usuario
    {
        $this->seed([RoleSeeder::class, PermissionSeeder::class]);

        $usuario = Usuario::factory()->create();
        $usuario->assignRole(Rol::SupervisorProduccion->value);

        return $usuario;
    }

    private function service(): GestionCalidadService
    {
        return app(GestionCalidadService::class);
    }

    /**
     * @param  array<string, mixed>  $atributos
     */
    private function productoFabricado(array $atributos = []): Articulo
    {
        return Articulo::factory()->create($atributos + [
            'tipo' => TipoArticulo::ProductoTerminado->value,
            'origen' => OrigenArticulo::Fabricado->value,
            'estado' => EstadoArticulo::Activo->value,
        ]);
    }

    /**
     * @param  array<string, mixed>  $atributos
     */
    private function insumo(array $atributos = []): Articulo
    {
        return Articulo::factory()->create($atributos + [
            'tipo' => TipoArticulo::MateriaPrima->value,
            'estado' => EstadoArticulo::Activo->value,
        ]);
    }

    private function recetaConComponente(Articulo $producto, Articulo $insumo, float $cantidadPorUnidad): void
    {
        $receta = Receta::factory()->create(['articulo_id' => $producto->id]);
        ComponenteDeReceta::factory()->create([
            'receta_id' => $receta->id,
            'articulo_id' => $insumo->id,
            'cantidad' => $cantidadPorUnidad,
        ]);
    }

    /**
     * @return array{Etapa, Etapa}
     */
    private function hojaDeRutaDeDosEtapas(Articulo $producto): array
    {
        $corte = Etapa::factory()->create();
        $ensamble = Etapa::factory()->create();

        AsignacionDeEtapa::factory()->create([
            'articulo_id' => $producto->id,
            'etapa_id' => $corte->id,
            'orden' => 1,
        ]);
        AsignacionDeEtapa::factory()->create([
            'articulo_id' => $producto->id,
            'etapa_id' => $ensamble->id,
            'orden' => 2,
        ]);

        return [$corte, $ensamble];
    }

    private function ordenEnCurso(Articulo $producto): OrdenDeProduccion
    {
        $planificacion = PlanificacionDeProduccion::factory()->create();

        return OrdenDeProduccion::factory()->create([
            'articulo_id' => $producto->id,
            'planificacion_de_produccion_id' => $planificacion->id,
            'estado' => EstadoOrdenProduccion::EnCurso->value,
            'cantidad_requerida' => 10,
            'cantidad_producida' => 0,
        ]);
    }

    public function test_registers_quality_control_by_part(): void
    {
        // Arrange
        $actor = $this->actor();
        $insumo = $this->insumo(['stock_fisico' => 100]);
        $producto = $this->productoFabricado();
        $this->recetaConComponente($producto, $insumo, 2);
        [$corte] = $this->hojaDeRutaDeDosEtapas($producto);
        $orden = $this->ordenEnCurso($producto);
        $parte = ParteDiario::factory()->create([
            'orden_de_produccion_id' => $orden->id,
            'etapa_id' => $corte->id,
            'cantidad_conformada' => 8,
        ]);

        // Act
        $control = $this->service()->registrar($actor, $orden, $parte->id, 2, 'Defecto menor', '127.0.0.1');

        // Assert
        $this->assertSame($orden->id, $control->orden_de_produccion_id);
        $this->assertSame($parte->id, $control->parte_diario_id);
        $this->assertSame(6.0, (float) $control->cantidad_aprobada);
        $this->assertSame(2.0, (float) $control->cantidad_rechazada);
        $this->assertSame('Defecto menor', $control->motivo_rechazo);
        $this->assertDatabaseHas('eventos_de_auditoria', [
            'accion' => 'registrar_control_calidad',
            'usuario_id' => $actor->id,
        ]);
    }

    public function test_emits_a_readable_alert_with_the_product_quantities_stage_and_reason(): void
    {
        // Arrange
        $actor = $this->actor();
        $this->seed(ReglaDeAlertaSeeder::class);
        $producto = $this->productoFabricado(['descripcion' => 'Silla Misionera Tapizada Lino']);
        [$corte] = $this->hojaDeRutaDeDosEtapas($producto);
        $orden = $this->ordenEnCurso($producto);
        $parte = ParteDiario::factory()->create([
            'orden_de_produccion_id' => $orden->id,
            'etapa_id' => $corte->id,
            'cantidad_conformada' => 16,
        ]);

        // Act
        $this->service()->registrar(
            $actor,
            $orden,
            $parte->id,
            1,
            'Detalle de laca en el borde.',
            '127.0.0.1',
        );

        // Assert
        $alerta = Alerta::query()->where('tipo', 'calidad_baja')->firstOrFail();

        $this->assertSame(
            "«Silla Misionera Tapizada Lino» tiene 6.25% de rechazo: 1 de 16 unidades en {$corte->nombre}.",
            $alerta->descripcion,
        );
        $this->assertSame('Silla Misionera Tapizada Lino', $alerta->contexto['producto']);
        $this->assertSame(6.25, (float) $alerta->contexto['rechazo_pct']);
        $this->assertSame(1.0, (float) $alerta->contexto['rechazadas']);
        $this->assertSame(16.0, (float) $alerta->contexto['unidades']);
        $this->assertSame($corte->nombre, $alerta->contexto['etapa']);
        $this->assertSame('Detalle de laca en el borde.', $alerta->contexto['motivo']);
        $this->assertStringEndsWith(':orden:'.$orden->id, $alerta->clave_dedupe);
    }

    public function test_quality_alert_is_one_per_order_and_resolves_when_rejection_improves(): void
    {
        // Arrange
        $actor = $this->actor();
        $this->seed(ReglaDeAlertaSeeder::class);
        $producto = $this->productoFabricado(['descripcion' => 'Mesa Paraíso']);
        [$corte] = $this->hojaDeRutaDeDosEtapas($producto);
        $orden = $this->ordenEnCurso($producto);
        $primerParte = ParteDiario::factory()->create([
            'orden_de_produccion_id' => $orden->id,
            'etapa_id' => $corte->id,
            'fecha' => '2026-11-17',
            'cantidad_conformada' => 16,
        ]);
        $segundoParte = ParteDiario::factory()->create([
            'orden_de_produccion_id' => $orden->id,
            'etapa_id' => $corte->id,
            'fecha' => '2026-11-18',
            'cantidad_conformada' => 8,
        ]);

        // Act: two controls above the threshold refresh the same alert.
        $this->service()->registrar($actor, $orden, $primerParte->id, 1, 'Detalle de laca.', '127.0.0.1');
        $this->service()->registrar($actor, $orden, $segundoParte->id, 2, 'Otra laca.', '127.0.0.1');

        // Assert: one alert, updated with the latest control.
        $this->assertDatabaseCount('alertas', 1);
        $alerta = Alerta::query()->where('tipo', 'calidad_baja')->firstOrFail();
        $this->assertStringEndsWith(':orden:'.$orden->id, $alerta->clave_dedupe);
        $this->assertSame(
            "«Mesa Paraíso» tiene 25% de rechazo: 2 de 8 unidades en {$corte->nombre}.",
            $alerta->descripcion,
        );

        // Act: a control without rejections brings the percentage below the threshold.
        $this->service()->registrar($actor, $orden, $segundoParte->id, 0, null, '127.0.0.1');

        // Assert
        $this->assertNotNull($alerta->fresh()->resuelta_en);
    }

    public function test_registers_quality_control_by_order_using_last_stage(): void
    {
        // Arrange
        $actor = $this->actor();
        $this->seed(ReglaDeAlertaSeeder::class);
        $insumo = $this->insumo(['stock_fisico' => 100]);
        $producto = $this->productoFabricado();
        $this->recetaConComponente($producto, $insumo, 2);
        [$corte, $ensamble] = $this->hojaDeRutaDeDosEtapas($producto);
        $orden = $this->ordenEnCurso($producto);
        ParteDiario::factory()->create([
            'orden_de_produccion_id' => $orden->id,
            'etapa_id' => $corte->id,
            'cantidad_conformada' => 10,
        ]);
        ParteDiario::factory()->create([
            'orden_de_produccion_id' => $orden->id,
            'etapa_id' => $ensamble->id,
            'cantidad_conformada' => 9,
        ]);

        // Act
        $control = $this->service()->registrar($actor, $orden, null, 1, 'Defecto final', '127.0.0.1');

        // Assert
        $this->assertNull($control->parte_diario_id);
        $this->assertSame(8.0, (float) $control->cantidad_aprobada);
        $this->assertSame(1.0, (float) $control->cantidad_rechazada);

        $alerta = Alerta::query()->where('tipo', 'calidad_baja')->firstOrFail();

        $this->assertSame(
            "«{$producto->descripcion}» tiene 11.11% de rechazo: 1 de 9 unidades en la orden completa.",
            $alerta->descripcion,
        );
        $this->assertSame('la orden completa', $alerta->contexto['etapa']);
    }

    public function test_registers_quality_control_for_a_whole_stage(): void
    {
        // Arrange
        $actor = $this->actor();
        $insumo = $this->insumo(['stock_fisico' => 100]);
        $producto = $this->productoFabricado();
        $this->recetaConComponente($producto, $insumo, 2);
        [$corte] = $this->hojaDeRutaDeDosEtapas($producto);
        $orden = $this->ordenEnCurso($producto);
        ParteDiario::factory()->create([
            'orden_de_produccion_id' => $orden->id,
            'etapa_id' => $corte->id,
            'cantidad_conformada' => 6,
        ]);
        ParteDiario::factory()->create([
            'orden_de_produccion_id' => $orden->id,
            'etapa_id' => $corte->id,
            'fecha' => now()->subDay()->toDateString(),
            'cantidad_conformada' => 4,
        ]);

        // Act
        $control = $this->service()->registrar($actor, $orden, null, 2, 'Defecto de laca', '127.0.0.1', $corte->id);

        // Assert
        $this->assertNull($control->parte_diario_id);
        $this->assertSame($corte->id, $control->etapa_id);
        $this->assertSame(8.0, (float) $control->cantidad_aprobada);
        $this->assertSame(2.0, (float) $control->cantidad_rechazada);
    }

    public function test_stage_rejections_reopen_the_stage_and_mark_it_as_controlled(): void
    {
        // Arrange
        $actor = $this->actor();
        $insumo = $this->insumo(['stock_fisico' => 100]);
        $producto = $this->productoFabricado();
        $this->recetaConComponente($producto, $insumo, 2);
        [$corte, $ensamble] = $this->hojaDeRutaDeDosEtapas($producto);
        $orden = $this->ordenEnCurso($producto);
        ParteDiario::factory()->create([
            'orden_de_produccion_id' => $orden->id,
            'etapa_id' => $corte->id,
            'cantidad_conformada' => 10,
        ]);

        // Act
        $this->service()->registrar($actor, $orden, null, 3, 'Fuera de medida', '127.0.0.1', $corte->id);

        // Assert
        $detalle = collect(app(AvancePorEtapasQuery::class)->porOrdenes(
            [$orden->id => $producto->id],
            [$orden->id => 10.0],
        )[$orden->id])->keyBy('etapa_id');

        $this->assertTrue($detalle[$corte->id]['controlada']);
        $this->assertSame(3.0, $detalle[$corte->id]['faltante']);
        $this->assertFalse($detalle[$ensamble->id]['controlada']);
    }

    public function test_stage_control_discounts_the_units_rejected_before(): void
    {
        // Arrange
        $actor = $this->actor();
        $insumo = $this->insumo(['stock_fisico' => 100]);
        $producto = $this->productoFabricado();
        $this->recetaConComponente($producto, $insumo, 2);
        [$corte] = $this->hojaDeRutaDeDosEtapas($producto);
        $orden = $this->ordenEnCurso($producto);
        ParteDiario::factory()->create([
            'orden_de_produccion_id' => $orden->id,
            'etapa_id' => $corte->id,
            'cantidad_conformada' => 10,
        ]);
        $this->service()->registrar($actor, $orden, null, 3, 'Fuera de medida', '127.0.0.1', $corte->id);

        // Act
        $control = $this->service()->registrar($actor, $orden, null, 2, 'Defecto de laca', '127.0.0.1', $corte->id);

        // Assert
        $this->assertSame(5.0, (float) $control->cantidad_aprobada);
    }

    public function test_stage_control_of_the_last_stage_counts_for_closing(): void
    {
        // Arrange
        $actor = $this->actor();
        $insumo = $this->insumo(['stock_fisico' => 100]);
        $producto = $this->productoFabricado();
        $this->recetaConComponente($producto, $insumo, 2);
        [, $ensamble] = $this->hojaDeRutaDeDosEtapas($producto);
        $orden = $this->ordenEnCurso($producto);
        ParteDiario::factory()->create([
            'orden_de_produccion_id' => $orden->id,
            'etapa_id' => $ensamble->id,
            'cantidad_conformada' => 10,
        ]);

        // Act
        $this->service()->registrar($actor, $orden, null, 0, null, '127.0.0.1', $ensamble->id);

        // Assert
        $resumen = app(CalidadQuery::class)->aprobadoParaCierre(
            [$orden->id],
            [$producto->id => $ensamble->id],
        )[$orden->id];

        $this->assertTrue($resumen['tiene_control']);
        $this->assertSame(10.0, $resumen['aprobado']);
    }

    public function test_rejects_a_stage_outside_the_product_route(): void
    {
        // Arrange
        $actor = $this->actor();
        $insumo = $this->insumo(['stock_fisico' => 100]);
        $producto = $this->productoFabricado();
        $this->recetaConComponente($producto, $insumo, 2);
        $this->hojaDeRutaDeDosEtapas($producto);
        $ajena = Etapa::factory()->create();
        $orden = $this->ordenEnCurso($producto);

        // Assert
        $this->expectException(ValidationException::class);

        // Act
        $this->service()->registrar($actor, $orden, null, 0, null, '127.0.0.1', $ajena->id);
    }

    public function test_rejects_rejected_greater_than_conformed(): void
    {
        // Arrange
        $actor = $this->actor();
        $producto = $this->productoFabricado();
        [$corte] = $this->hojaDeRutaDeDosEtapas($producto);
        $orden = $this->ordenEnCurso($producto);
        $parte = ParteDiario::factory()->create([
            'orden_de_produccion_id' => $orden->id,
            'etapa_id' => $corte->id,
            'cantidad_conformada' => 5,
        ]);

        // Act / Assert
        $this->expectException(ValidationException::class);

        $this->service()->registrar($actor, $orden, $parte->id, 6, 'Muchos defectos', '127.0.0.1');
    }

    public function test_rejects_accumulated_rejected_units_over_the_conformed(): void
    {
        // Arrange
        $actor = $this->actor();
        $producto = $this->productoFabricado();
        [$corte] = $this->hojaDeRutaDeDosEtapas($producto);
        $orden = $this->ordenEnCurso($producto);
        $parte = ParteDiario::factory()->create([
            'orden_de_produccion_id' => $orden->id,
            'etapa_id' => $corte->id,
            'cantidad_conformada' => 5,
        ]);

        $this->service()->registrar($actor, $orden, $parte->id, 3, 'Defecto menor', '127.0.0.1');

        // Act / Assert
        try {
            $this->service()->registrar($actor, $orden, $parte->id, 3, 'Otro defecto', '127.0.0.1');

            $this->fail('Accumulated rejected units above the conformed quantity should be rejected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('cantidad_rechazada', $exception->errors());
        }

        $this->assertDatabaseCount('controles_de_calidad', 1);
    }

    public function test_requires_motivo_when_rejected(): void
    {
        // Arrange
        $actor = $this->actor();
        $producto = $this->productoFabricado();
        [$corte] = $this->hojaDeRutaDeDosEtapas($producto);
        $orden = $this->ordenEnCurso($producto);
        $parte = ParteDiario::factory()->create([
            'orden_de_produccion_id' => $orden->id,
            'etapa_id' => $corte->id,
            'cantidad_conformada' => 5,
        ]);

        // Act / Assert
        $this->expectException(ValidationException::class);

        $this->service()->registrar($actor, $orden, $parte->id, 1, null, '127.0.0.1');
    }

    public function test_rejects_quality_control_when_order_not_in_progress(): void
    {
        // Arrange
        $actor = $this->actor();
        $producto = $this->productoFabricado();
        [$corte] = $this->hojaDeRutaDeDosEtapas($producto);
        $orden = OrdenDeProduccion::factory()->create([
            'articulo_id' => $producto->id,
            'estado' => EstadoOrdenProduccion::Pendiente->value,
            'cantidad_requerida' => 10,
        ]);
        $parte = ParteDiario::factory()->create([
            'orden_de_produccion_id' => $orden->id,
            'etapa_id' => $corte->id,
            'cantidad_conformada' => 5,
        ]);

        // Act / Assert
        $this->expectException(ValidationException::class);

        $this->service()->registrar($actor, $orden, $parte->id, 1, 'Defecto', '127.0.0.1');
    }

    public function test_rejects_part_from_another_order(): void
    {
        // Arrange
        $actor = $this->actor();
        $producto = $this->productoFabricado();
        [$corte] = $this->hojaDeRutaDeDosEtapas($producto);
        $orden = $this->ordenEnCurso($producto);
        $otraOrden = OrdenDeProduccion::factory()->create([
            'articulo_id' => $producto->id,
            'estado' => EstadoOrdenProduccion::EnCurso->value,
        ]);
        $parteDeOtra = ParteDiario::factory()->create([
            'orden_de_produccion_id' => $otraOrden->id,
            'etapa_id' => $corte->id,
            'cantidad_conformada' => 5,
        ]);

        // Act / Assert
        $this->expectException(ValidationException::class);

        $this->service()->registrar($actor, $orden, $parteDeOtra->id, 1, 'Defecto', '127.0.0.1');
    }

    public function test_management_permission_check_returns_true_for_supervisor(): void
    {
        // Arrange
        $actor = $this->actor();

        // Act / Assert
        $this->assertTrue($this->service()->puedeGestionar($actor));
    }
}
