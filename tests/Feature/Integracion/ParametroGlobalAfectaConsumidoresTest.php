<?php

namespace Tests\Feature\Integracion;

use App\Modules\Auditoria\Models\EventoDeAuditoria;
use App\Modules\Compras\Models\Proveedor;
use App\Modules\Compras\Services\GestionDisponibilidadService;
use App\Modules\Inventario\Enums\EstadoArticulo;
use App\Modules\Inventario\Enums\OrigenArticulo;
use App\Modules\Inventario\Enums\TipoArticulo;
use App\Modules\Inventario\Models\Articulo;
use App\Modules\Predictivo\Services\EvaluarRiesgoSuministroService;
use App\Modules\Predictivo\Services\MLEngine;
use App\Modules\Produccion\Services\CalendarioLaboral;
use App\Modules\Usuarios\Enums\Rol;
use App\Modules\Usuarios\Models\ParametroGlobal;
use App\Modules\Usuarios\Models\Usuario;
use App\Modules\Usuarios\Services\ParametroGlobalService;
use Carbon\CarbonImmutable;
use Database\Seeders\ParametroGlobalSeeder;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\ReglaDeAlertaSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\Fakes\FakeMLEngine;
use Tests\TestCase;

/**
 * A parameter changed through Usuarios is observed by the consumer modules
 * on their next call, with no stale value.
 */
class ParametroGlobalAfectaConsumidoresTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RoleSeeder::class, PermissionSeeder::class, ParametroGlobalSeeder::class, ReglaDeAlertaSeeder::class]);
    }

    private function administrador(): Usuario
    {
        $admin = Usuario::factory()->create();
        $admin->assignRole(Rol::Administrador->value);

        return $admin;
    }

    private function fake(): FakeMLEngine
    {
        $fake = new FakeMLEngine;
        $this->app->instance(MLEngine::class, $fake);

        return $fake;
    }

    private function assertAuditado(Usuario $admin, string $nombre, string $anterior, string $nuevo): void
    {
        $parametro = ParametroGlobal::query()->where('nombre', $nombre)->firstOrFail();

        $evento = EventoDeAuditoria::query()
            ->where('accion', 'actualizar_parametro')
            ->where('auditable_type', ParametroGlobal::class)
            ->where('auditable_id', $parametro->id)
            ->firstOrFail();

        $this->assertSame($admin->id, $evento->usuario_id);
        $this->assertSame(['valor' => $anterior], $evento->estado_anterior);
        $this->assertSame(['valor' => $nuevo], $evento->estado_nuevo);
    }

    public function test_the_availability_threshold_sent_to_the_engine_follows_the_global_parameter(): void
    {
        // Arrange
        Mail::fake();
        $fake = $this->fake();
        $admin = $this->administrador();
        $compras = Usuario::factory()->create();
        $compras->assignRole(Rol::EncargadoCompras->value);
        $servicio = app(GestionDisponibilidadService::class);
        $proveedor = Proveedor::factory()->create(['email' => 'ventas@aceros.test', 'estado' => 'Activo']);

        $resolver = function () use ($servicio, $compras, $proveedor): void {
            $articulo = Articulo::factory()->create([
                'tipo' => TipoArticulo::MateriaPrima->value,
                'estado' => EstadoArticulo::Activo->value,
            ]);
            $solicitud = $servicio->crear($compras, $articulo->id, 50, $proveedor->id, '2026-12-10');
            $servicio->registrarRespuesta((string) $solicitud->token, 40, 100, '2026-12-05');
            $servicio->resolver($solicitud, $compras->id);
        };

        // Act
        $resolver();
        app(ParametroGlobalService::class)->actualizar($admin, ['compras_disponibilidad_umbral' => '0.4'], '10.0.0.1');
        $resolver();

        // Assert
        $this->assertSame(0.15, $fake->llamadas[0]['datos']['umbral']);
        $this->assertSame(0.4, $fake->llamadas[1]['datos']['umbral']);
        $this->assertAuditado($admin, 'compras_disponibilidad_umbral', '0.15', '0.4');
    }

    public function test_the_risk_warning_window_follows_the_global_parameter(): void
    {
        // Arrange
        $fake = $this->fake();
        $admin = $this->administrador();
        Articulo::factory()->create([
            'tipo' => TipoArticulo::MateriaPrima->value,
            'origen' => OrigenArticulo::Tercero->value,
            'estado' => EstadoArticulo::Activo->value,
            'stock_fisico' => 100,
        ]);
        $servicio = app(EvaluarRiesgoSuministroService::class);

        // Act
        $servicio->evaluar('2026-11-24');
        app(ParametroGlobalService::class)->actualizar($admin, ['predictivo_dias_aviso_riesgo' => '3']);
        $servicio->evaluar('2026-11-24');

        // Assert
        $this->assertSame(7, $fake->llamadas[0]['datos']['dias_aviso']);
        $this->assertSame(3, $fake->llamadas[1]['datos']['dias_aviso']);
        $this->assertAuditado($admin, 'predictivo_dias_aviso_riesgo', '7', '3');
    }

    public function test_the_working_calendar_follows_the_global_parameter(): void
    {
        // Arrange
        $admin = $this->administrador();
        $lunes = CarbonImmutable::parse('2026-11-02');
        $antes = app(CalendarioLaboral::class)->minutosDelDia($lunes);
        $anterior = (string) ParametroGlobal::query()->where('nombre', 'prod_calendario_laboral')->value('valor');
        $nuevo = '{"1":[["08:00","10:00"]]}';

        // Act
        app(ParametroGlobalService::class)->actualizar($admin, ['prod_calendario_laboral' => $nuevo]);
        $calendario = app(CalendarioLaboral::class);

        // Assert
        $this->assertSame(480, $antes);
        $this->assertSame(120, $calendario->minutosDelDia($lunes));
        $this->assertSame(0, $calendario->minutosDelDia(CarbonImmutable::parse('2026-11-03')));
        $this->assertAuditado($admin, 'prod_calendario_laboral', $anterior, $nuevo);
    }
}
