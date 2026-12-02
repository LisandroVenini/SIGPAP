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
use App\Modules\Produccion\Enums\EstadoMaquinaria;
use App\Modules\Produccion\Enums\EstadoOrdenProduccion;
use App\Modules\Produccion\Models\AsignacionDeEtapa;
use App\Modules\Produccion\Models\ComponenteDeReceta;
use App\Modules\Produccion\Models\Etapa;
use App\Modules\Produccion\Models\Maquinaria;
use App\Modules\Produccion\Models\OrdenDeProduccion;
use App\Modules\Produccion\Models\ParteDiario;
use App\Modules\Produccion\Models\PlanificacionDeProduccion;
use App\Modules\Produccion\Models\Receta;
use App\Modules\Produccion\Services\GestionPartesDiariosService;
use App\Modules\Usuarios\Enums\Rol;
use App\Modules\Usuarios\Models\Usuario;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/**
 * Contract Producción -> Inventario: consumir driven from the daily report.
 */
class ParteDiarioConsumeInsumosTest extends TestCase
{
    use RefreshDatabase;

    private Etapa $corte;

    private Maquinaria $maquinaria;

    private Articulo $insumo;

    private OrdenDeProduccion $orden;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
    }

    private function actor(): Usuario
    {
        $this->seed([RoleSeeder::class, PermissionSeeder::class]);

        $usuario = Usuario::factory()->create();
        $usuario->assignRole(Rol::SupervisorProduccion->value);

        return $usuario;
    }

    private function service(): GestionPartesDiariosService
    {
        return app(GestionPartesDiariosService::class);
    }

    /**
     * Builds an in-progress order whose product uses 2 insumo units per unit,
     * with one first stage and one machine; reserves $reservado units.
     */
    private function escenario(float $stockFisico, float $reservado, string $estadoMaquinaria = 'Disponible'): void
    {
        $this->insumo = Articulo::factory()->create([
            'tipo' => TipoArticulo::MateriaPrima->value,
            'estado' => EstadoArticulo::Activo->value,
            'stock_fisico' => $stockFisico,
        ]);
        $producto = Articulo::factory()->create([
            'tipo' => TipoArticulo::ProductoTerminado->value,
            'origen' => OrigenArticulo::Fabricado->value,
            'estado' => EstadoArticulo::Activo->value,
        ]);
        $receta = Receta::factory()->create(['articulo_id' => $producto->id]);
        ComponenteDeReceta::factory()->create([
            'receta_id' => $receta->id,
            'articulo_id' => $this->insumo->id,
            'cantidad' => 2,
        ]);

        $this->corte = Etapa::factory()->create();
        AsignacionDeEtapa::factory()->create([
            'articulo_id' => $producto->id,
            'etapa_id' => $this->corte->id,
            'tiempo_por_unidad' => 10,
            'orden' => 1,
        ]);

        $this->maquinaria = Maquinaria::factory()->create(['estado_operativo' => $estadoMaquinaria]);
        $this->maquinaria->etapas()->attach($this->corte->id);

        $this->orden = OrdenDeProduccion::factory()->create([
            'articulo_id' => $producto->id,
            'planificacion_de_produccion_id' => PlanificacionDeProduccion::factory()->create()->id,
            'estado' => EstadoOrdenProduccion::EnCurso->value,
            'cantidad_requerida' => 10,
            'cantidad_producida' => 0,
        ]);
        $this->orden->maquinarias()->attach($this->maquinaria->id);

        if ($reservado > 0) {
            Reserva::factory()->create([
                'orden_de_produccion_id' => $this->orden->id,
                'articulo_id' => $this->insumo->id,
                'cantidad' => $reservado,
                'estado' => EstadoReserva::Vigente->value,
            ]);
        }
    }

    private function registrar(Usuario $actor, float $cantidad): ParteDiario
    {
        return $this->service()->registrar(
            $actor,
            $this->orden,
            $this->corte->id,
            $this->maquinaria->id,
            '2026-11-01',
            $cantidad,
            null,
            '127.0.0.1',
        );
    }

    /**
     * @return array<int, array{string, float}>
     */
    private function reservas(): array
    {
        return Reserva::query()->orderBy('id')->get()
            ->map(fn (Reserva $r): array => [$r->estado, (float) $r->cantidad])
            ->all();
    }

    private function assertNadaPersistido(array $reservasAntes, float $stockAntes, float $desgasteAntes): void
    {
        $this->assertSame(0, ParteDiario::query()->count());
        $this->assertSame(0, MovimientoDeStock::query()->count());
        $this->assertSame($reservasAntes, $this->reservas());
        $this->assertSame($stockAntes, (float) $this->insumo->refresh()->stock_fisico);
        $this->assertSame($desgasteAntes, (float) $this->maquinaria->refresh()->desgaste_acumulado);
        $this->assertDatabaseMissing('eventos_de_auditoria', ['accion' => 'registrar_parte_diario']);
    }

    public function test_parte_needing_more_than_the_vigente_reservation_is_rejected_and_persists_nothing(): void
    {
        // Arrange: 6 units need 12 insumo, only 8 are reserved (stock is enough)
        $actor = $this->actor();
        $this->escenario(stockFisico: 100, reservado: 8);
        $reservasAntes = $this->reservas();

        // Act
        $excepcion = null;

        try {
            $this->registrar($actor, 6);
        } catch (ValidationException $e) {
            $excepcion = $e;
        }

        // Assert
        $this->assertInstanceOf(ValidationException::class, $excepcion);
        $this->assertArrayHasKey('insumos', $excepcion->errors());
        $this->assertNadaPersistido($reservasAntes, 100.0, 0.0);
    }

    public function test_parte_without_any_vigente_reservation_is_rejected_and_persists_nothing(): void
    {
        // Arrange
        $actor = $this->actor();
        $this->escenario(stockFisico: 100, reservado: 0);

        // Act
        $excepcion = null;

        try {
            $this->registrar($actor, 1);
        } catch (ValidationException $e) {
            $excepcion = $e;
        }

        // Assert
        $this->assertInstanceOf(ValidationException::class, $excepcion);
        $this->assertArrayHasKey('insumos', $excepcion->errors());
        $this->assertNadaPersistido([], 100.0, 0.0);
    }

    public function test_stock_that_would_go_negative_rolls_back_the_reservation_already_marked_consumida(): void
    {
        // Arrange: reservation covers the need (12) but physical stock is only 5
        $actor = $this->actor();
        $this->escenario(stockFisico: 5, reservado: 12);
        $reservasAntes = $this->reservas();

        // Act
        $excepcion = null;

        try {
            $this->registrar($actor, 6);
        } catch (ValidationException $e) {
            $excepcion = $e;
        }

        // Assert: consumir updates the reservation before checking stock; the rollback must undo it
        $this->assertInstanceOf(ValidationException::class, $excepcion);
        $this->assertArrayHasKey('stock', $excepcion->errors());
        $this->assertSame([[EstadoReserva::Vigente->value, 12.0]], $reservasAntes);
        $this->assertNadaPersistido($reservasAntes, 5.0, 0.0);
    }

    public function test_failure_after_consuming_rolls_back_consumption_parte_and_wear(): void
    {
        // Arrange: consumption succeeds, then the machine is found unavailable
        $actor = $this->actor();
        $this->escenario(stockFisico: 100, reservado: 20, estadoMaquinaria: EstadoMaquinaria::EnMantenimiento->value);
        $reservasAntes = $this->reservas();

        // Act
        $excepcion = null;

        try {
            $this->registrar($actor, 6);
        } catch (ValidationException $e) {
            $excepcion = $e;
        }

        // Assert
        $this->assertInstanceOf(ValidationException::class, $excepcion);
        $this->assertArrayHasKey('maquinaria', $excepcion->errors());
        $this->assertSame([[EstadoReserva::Vigente->value, 20.0]], $reservasAntes);
        $this->assertNadaPersistido($reservasAntes, 100.0, 0.0);
    }

    public function test_consuming_the_whole_reservation_records_a_negative_movement_and_frees_availability_math(): void
    {
        // Arrange: 5 units need exactly the 10 reserved
        $actor = $this->actor();
        $this->escenario(stockFisico: 50, reservado: 10);

        // Act
        $parte = $this->registrar($actor, 5);

        // Assert
        $this->assertSame(5.0, (float) $parte->cantidad_conformada);
        $this->assertSame([[EstadoReserva::Consumida->value, 10.0]], $this->reservas());
        $movimiento = MovimientoDeStock::query()->sole();
        $this->assertSame($this->insumo->id, $movimiento->articulo_id);
        $this->assertSame($this->orden->id, $movimiento->orden_de_produccion_id);
        $this->assertSame(-10.0, (float) $movimiento->cantidad);
        $this->assertSame(40.0, (float) $this->insumo->refresh()->stock_fisico);
        $this->assertSame(40.0, app(GestionReservasService::class)->disponibles([$this->insumo->id])[$this->insumo->id]);
        $this->assertGreaterThan(0.0, (float) $this->maquinaria->refresh()->desgaste_acumulado);
    }
}
