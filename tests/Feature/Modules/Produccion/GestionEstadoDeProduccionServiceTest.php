<?php

namespace Tests\Feature\Modules\Produccion;

use App\Modules\Inventario\Enums\EstadoArticulo;
use App\Modules\Inventario\Enums\OrigenArticulo;
use App\Modules\Inventario\Enums\TipoArticulo;
use App\Modules\Inventario\Models\Articulo;
use App\Modules\Produccion\Enums\EstadoMaquinaria;
use App\Modules\Produccion\Enums\EstadoOrdenProduccion;
use App\Modules\Produccion\Models\AsignacionDeEtapa;
use App\Modules\Produccion\Models\Etapa;
use App\Modules\Produccion\Models\Maquinaria;
use App\Modules\Produccion\Models\OrdenDeProduccion;
use App\Modules\Produccion\Models\ParteDiario;
use App\Modules\Produccion\Services\GestionCalidadService;
use App\Modules\Produccion\Services\GestionCierreService;
use App\Modules\Produccion\Services\GestionPartesDiariosService;
use App\Modules\Usuarios\Enums\Rol;
use App\Modules\Usuarios\Models\Usuario;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class GestionEstadoDeProduccionServiceTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $actor;

    private OrdenDeProduccion $orden;

    private Etapa $corte;

    private Etapa $ensamble;

    private Maquinaria $maquinaria;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        $this->seed([RoleSeeder::class, PermissionSeeder::class]);

        $this->actor = Usuario::factory()->create();
        $this->actor->assignRole(Rol::SupervisorProduccion->value);

        $producto = Articulo::factory()->create([
            'tipo' => TipoArticulo::ProductoTerminado->value,
            'origen' => OrigenArticulo::Fabricado->value,
            'estado' => EstadoArticulo::Activo->value,
        ]);

        $this->corte = Etapa::factory()->create();
        $this->ensamble = Etapa::factory()->create();
        AsignacionDeEtapa::factory()->create(['articulo_id' => $producto->id, 'etapa_id' => $this->corte->id, 'orden' => 1]);
        AsignacionDeEtapa::factory()->create(['articulo_id' => $producto->id, 'etapa_id' => $this->ensamble->id, 'orden' => 2]);

        $this->maquinaria = Maquinaria::factory()->create(['estado_operativo' => EstadoMaquinaria::Disponible->value]);
        $this->maquinaria->etapas()->attach([$this->corte->id, $this->ensamble->id]);

        $this->orden = OrdenDeProduccion::factory()->create([
            'articulo_id' => $producto->id,
            'estado' => EstadoOrdenProduccion::EnCurso->value,
            'cantidad_requerida' => 10,
        ]);
        $this->orden->maquinarias()->attach($this->maquinaria->id);
    }

    private function registrarParte(Etapa $etapa, float $cantidad, string $fecha = '2026-11-01'): ParteDiario
    {
        return app(GestionPartesDiariosService::class)->registrar(
            $this->actor,
            $this->orden,
            $etapa->id,
            $this->maquinaria->id,
            $fecha,
            $cantidad,
            null,
        );
    }

    private function estado(): string
    {
        return $this->orden->refresh()->estado;
    }

    public function test_the_order_stays_in_progress_while_a_stage_has_units_left(): void
    {
        // Act
        $this->registrarParte($this->corte, 10);
        $this->registrarParte($this->ensamble, 6);

        // Assert
        $this->assertSame(EstadoOrdenProduccion::EnCurso->value, $this->estado());
    }

    public function test_the_order_waits_for_quality_control_when_every_stage_is_done(): void
    {
        // Act
        $this->registrarParte($this->corte, 10);
        $this->registrarParte($this->ensamble, 10);

        // Assert
        $this->assertSame(EstadoOrdenProduccion::PendienteDeCalidad->value, $this->estado());
        $this->assertDatabaseHas('eventos_de_auditoria', [
            'accion' => 'cambiar_estado_produccion',
            'usuario_id' => $this->actor->id,
        ]);
    }

    public function test_recording_the_order_control_leaves_the_order_ready_to_close(): void
    {
        // Arrange
        $this->registrarParte($this->corte, 10);
        $this->registrarParte($this->ensamble, 10);

        // Act
        app(GestionCalidadService::class)->registrar($this->actor, $this->orden, null, 0.0, null);

        // Assert
        $this->assertSame(EstadoOrdenProduccion::EnCurso->value, $this->estado());
    }

    public function test_rejections_reopen_production_of_the_stage(): void
    {
        // Arrange
        $this->registrarParte($this->corte, 10);
        $ultimo = $this->registrarParte($this->ensamble, 10);

        // Act
        app(GestionCalidadService::class)->registrar($this->actor, $this->orden, $ultimo->id, 2.0, 'Rayones');

        // Assert
        $this->assertSame(EstadoOrdenProduccion::EnCurso->value, $this->estado());
    }

    public function test_registering_a_control_is_allowed_while_pending_quality_control(): void
    {
        // Arrange
        $this->registrarParte($this->corte, 10);
        $primero = ParteDiario::query()->where('etapa_id', $this->corte->id)->firstOrFail();
        $this->registrarParte($this->ensamble, 10);
        $this->assertSame(EstadoOrdenProduccion::PendienteDeCalidad->value, $this->estado());

        // Act
        $control = app(GestionCalidadService::class)->registrar($this->actor, $this->orden, $primero->id, 0.0, null);

        // Assert
        $this->assertSame(10.0, (float) $control->cantidad_aprobada);
    }

    public function test_closing_requires_the_quality_control_when_pending_quality_control(): void
    {
        // Arrange
        $this->registrarParte($this->corte, 10);
        $this->registrarParte($this->ensamble, 10);

        // Act
        try {
            app(GestionCierreService::class)->cerrar($this->actor, $this->orden, 10);
            $this->fail('Expected a ValidationException.');
        } catch (ValidationException $e) {
            // Assert
            $this->assertArrayHasKey('calidad', $e->errors());
        }

        $this->assertSame(EstadoOrdenProduccion::PendienteDeCalidad->value, $this->estado());
    }

    public function test_the_order_closes_after_its_control_is_recorded(): void
    {
        // Arrange
        $this->registrarParte($this->corte, 10);
        $this->registrarParte($this->ensamble, 10);
        app(GestionCalidadService::class)->registrar($this->actor, $this->orden, null, 0.0, null);

        // Act
        app(GestionCierreService::class)->cerrar($this->actor, $this->orden, 10);

        // Assert
        $this->assertSame(EstadoOrdenProduccion::Cerrada->value, $this->estado());
    }

    public function test_daily_parts_are_not_accepted_while_pending_quality_control(): void
    {
        // Arrange
        $this->registrarParte($this->corte, 10);
        $this->registrarParte($this->ensamble, 10);

        // Act / Assert
        $this->expectException(ValidationException::class);

        $this->registrarParte($this->ensamble, 1, '2026-11-02');
    }
}
