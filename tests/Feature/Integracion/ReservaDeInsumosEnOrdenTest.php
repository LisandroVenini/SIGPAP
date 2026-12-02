<?php

namespace Tests\Feature\Integracion;

use App\Modules\Inventario\Enums\EstadoArticulo;
use App\Modules\Inventario\Enums\EstadoReserva;
use App\Modules\Inventario\Enums\OrigenArticulo;
use App\Modules\Inventario\Enums\TipoArticulo;
use App\Modules\Inventario\Models\Articulo;
use App\Modules\Inventario\Models\MovimientoDeStock;
use App\Modules\Inventario\Models\Reserva;
use App\Modules\Inventario\Services\GestionReservasService;
use App\Modules\Produccion\Enums\EstadoOrdenProduccion;
use App\Modules\Produccion\Enums\ModoDeAltaOrden;
use App\Modules\Produccion\Models\AsignacionDeEtapa;
use App\Modules\Produccion\Models\ComponenteDeReceta;
use App\Modules\Produccion\Models\Etapa;
use App\Modules\Produccion\Models\OrdenDeProduccion;
use App\Modules\Produccion\Models\PlanificacionDeProduccion;
use App\Modules\Produccion\Models\Receta;
use App\Modules\Produccion\Services\GestionOrdenesDeProduccionService;
use App\Modules\Usuarios\Enums\Rol;
use App\Modules\Usuarios\Models\Usuario;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/**
 * Contract Producción -> Inventario: reservar / liberar driven from the order service.
 */
class ReservaDeInsumosEnOrdenTest extends TestCase
{
    use RefreshDatabase;

    private function actor(): Usuario
    {
        $this->seed([RoleSeeder::class, PermissionSeeder::class]);

        $usuario = Usuario::factory()->create();
        $usuario->assignRole(Rol::SupervisorProduccion->value);

        return $usuario;
    }

    private function service(): GestionOrdenesDeProduccionService
    {
        return app(GestionOrdenesDeProduccionService::class);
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

    /**
     * Manufactured product with a route sheet and a recipe of [insumo, quantity per unit] pairs.
     *
     * @param  array<int, array{Articulo, float}>  $componentes
     */
    private function productoConReceta(array $componentes, bool $conHojaDeRuta = true): Articulo
    {
        $producto = Articulo::factory()->create([
            'tipo' => TipoArticulo::ProductoTerminado->value,
            'origen' => OrigenArticulo::Fabricado->value,
            'estado' => EstadoArticulo::Activo->value,
        ]);
        $receta = Receta::factory()->create(['articulo_id' => $producto->id]);

        foreach ($componentes as [$insumo, $cantidad]) {
            ComponenteDeReceta::factory()->create([
                'receta_id' => $receta->id,
                'articulo_id' => $insumo->id,
                'cantidad' => $cantidad,
            ]);
        }

        if ($conHojaDeRuta) {
            AsignacionDeEtapa::factory()->create([
                'articulo_id' => $producto->id,
                'etapa_id' => Etapa::factory()->create()->id,
                'orden' => 1,
            ]);
        }

        return $producto;
    }

    /**
     * @return array{creadas: int, pendientes: int, omitidas: int, detalle_omitidas: array<int, mixed>}
     */
    private function crear(Usuario $actor, Articulo $producto, float $cantidad): array
    {
        return $this->service()->crear(
            $actor,
            PlanificacionDeProduccion::factory()->create()->id,
            '2026-11-15',
            [['articulo_id' => $producto->id, 'cantidad' => $cantidad]],
            ModoDeAltaOrden::Todas,
            '127.0.0.1',
        );
    }

    private function ordenDe(Articulo $producto): OrdenDeProduccion
    {
        return OrdenDeProduccion::query()->where('articulo_id', $producto->id)->firstOrFail();
    }

    private function disponible(Articulo $insumo): float
    {
        return app(GestionReservasService::class)->disponibles([$insumo->id])[$insumo->id];
    }

    public function test_annulling_a_covered_order_marks_its_reservations_as_liberada_and_restores_availability(): void
    {
        // Arrange
        $actor = $this->actor();
        $insumoA = $this->insumo(['stock_fisico' => 100]);
        $insumoB = $this->insumo(['stock_fisico' => 40]);
        $producto = $this->productoConReceta([[$insumoA, 10], [$insumoB, 2]]);
        $this->crear($actor, $producto, 5);
        $orden = $this->ordenDe($producto);
        $this->assertSame(50.0, $this->disponible($insumoA));

        // Act
        $this->service()->anular($actor, $orden, 'Sin uso', '127.0.0.1');

        // Assert
        $reservas = Reserva::query()->where('orden_de_produccion_id', $orden->id)->get();
        $this->assertCount(2, $reservas);
        $this->assertSame(
            [EstadoReserva::Liberada->value],
            $reservas->pluck('estado')->unique()->values()->all(),
        );
        $this->assertEqualsCanonicalizing([50.0, 10.0], $reservas->map(fn ($r): float => (float) $r->cantidad)->all());
        $this->assertSame(100.0, (float) $insumoA->refresh()->stock_fisico);
        $this->assertSame(40.0, (float) $insumoB->refresh()->stock_fisico);
        $this->assertSame(100.0, $this->disponible($insumoA));
        $this->assertSame(40.0, $this->disponible($insumoB));
        $this->assertSame(0, MovimientoDeStock::query()->where('orden_de_produccion_id', $orden->id)->count());
        $this->assertSame(EstadoOrdenProduccion::Anulada->value, $orden->refresh()->estado);
        $this->assertDatabaseHas('eventos_de_auditoria', [
            'accion' => 'anular_orden_produccion',
            'usuario_id' => $actor->id,
            'auditable_type' => OrdenDeProduccion::class,
            'auditable_id' => $orden->id,
        ]);
    }

    public function test_two_orders_competing_for_the_same_supply_follow_the_reserve_release_reserve_cycle(): void
    {
        // Arrange
        $actor = $this->actor();
        $insumo = $this->insumo(['stock_fisico' => 100]);
        $producto = $this->productoConReceta([[$insumo, 10]]);

        // Act + Assert: the first order takes 60 of 100
        $this->crear($actor, $producto, 6);
        $primera = OrdenDeProduccion::query()->where('articulo_id', $producto->id)->firstOrFail();
        $this->assertSame(40.0, $this->disponible($insumo));

        // The second order needs 60 but only 40 are available: pending, nothing reserved
        $this->crear($actor, $producto, 6);
        $segunda = OrdenDeProduccion::query()->where('articulo_id', $producto->id)->where('id', '!=', $primera->id)->firstOrFail();
        $this->assertSame(EstadoOrdenProduccion::PendientePorInsumos->value, $segunda->estado);
        $this->assertSame(0, Reserva::query()->where('orden_de_produccion_id', $segunda->id)->count());
        $this->assertSame(40.0, $this->disponible($insumo));

        // Annulling the first one frees the supply
        $this->service()->anular($actor, $primera, null, '127.0.0.1');
        $this->assertSame(100.0, $this->disponible($insumo));

        // The second order can now reserve it through its own modification
        $this->service()->modificar($actor, $segunda, 6, '2026-11-15', '127.0.0.1');
        $this->assertSame(EstadoOrdenProduccion::Pendiente->value, $segunda->refresh()->estado);
        $this->assertSame(40.0, $this->disponible($insumo));
        $this->assertSame(60.0, (float) Reserva::query()
            ->where('orden_de_produccion_id', $segunda->id)
            ->where('estado', EstadoReserva::Vigente->value)
            ->sum('cantidad'));
        $this->assertSame(
            [EstadoReserva::Liberada->value],
            Reserva::query()->where('orden_de_produccion_id', $primera->id)->pluck('estado')->unique()->values()->all(),
        );
        $this->assertSame(100.0, (float) $insumo->refresh()->stock_fisico);
    }

    public function test_order_with_one_supply_short_reserves_none_of_its_supplies(): void
    {
        // Arrange
        $actor = $this->actor();
        $suficiente = $this->insumo(['stock_fisico' => 100]);
        $escaso = $this->insumo(['stock_fisico' => 5]);
        $producto = $this->productoConReceta([[$suficiente, 10], [$escaso, 10]]);

        // Act
        $resultado = $this->crear($actor, $producto, 3);

        // Assert
        $orden = $this->ordenDe($producto);
        $this->assertSame(1, $resultado['pendientes']);
        $this->assertSame(EstadoOrdenProduccion::PendientePorInsumos->value, $orden->estado);
        $this->assertSame(0, Reserva::query()->count());
        $this->assertSame(100.0, $this->disponible($suficiente));
        $this->assertSame(5.0, $this->disponible($escaso));
        $this->assertSame(100.0, (float) $suficiente->refresh()->stock_fisico);
    }

    public function test_failure_after_reserving_rolls_back_orders_reservations_and_audit_of_the_whole_batch(): void
    {
        // Arrange
        $actor = $this->actor();
        $insumo = $this->insumo(['stock_fisico' => 100]);
        $conRuta = $this->productoConReceta([[$insumo, 10]]);
        $sinRuta = $this->productoConReceta([[$insumo, 1]], conHojaDeRuta: false);
        $planificacion = PlanificacionDeProduccion::factory()->create();

        // Act
        $excepcion = null;

        try {
            $this->service()->crear(
                $actor,
                $planificacion->id,
                '2026-11-15',
                [
                    ['articulo_id' => $conRuta->id, 'cantidad' => 2],
                    ['articulo_id' => $sinRuta->id, 'cantidad' => 1],
                ],
                ModoDeAltaOrden::Todas,
                '127.0.0.1',
            );
        } catch (ValidationException $e) {
            $excepcion = $e;
        }

        // Assert
        $this->assertInstanceOf(ValidationException::class, $excepcion);
        $this->assertArrayHasKey('lineas', $excepcion->errors());
        $this->assertSame(0, OrdenDeProduccion::query()->count());
        $this->assertSame(0, Reserva::query()->count());
        $this->assertDatabaseMissing('eventos_de_auditoria', ['accion' => 'crear_orden_produccion']);
        $this->assertSame(100.0, $this->disponible($insumo));
    }
}
