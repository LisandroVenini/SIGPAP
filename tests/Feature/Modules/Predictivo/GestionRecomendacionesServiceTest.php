<?php

namespace Tests\Feature\Modules\Predictivo;

use App\Modules\Predictivo\Enums\EstadoRecomendacion;
use App\Modules\Predictivo\Enums\TipoRecomendacion;
use App\Modules\Predictivo\Models\Recomendacion;
use App\Modules\Predictivo\Services\GenerarRecomendacionesService;
use App\Modules\Predictivo\Services\GestionRecomendacionesService;
use App\Modules\Predictivo\Services\Recomendaciones\AplicadorDeRecomendacion;
use App\Modules\Predictivo\Services\Recomendaciones\GeneradorDeRecomendaciones;
use App\Modules\Usuarios\Models\Usuario;
use Database\Factories\RecomendacionFactory;
use Database\Seeders\ParametroGlobalSeeder;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class GestionRecomendacionesServiceTest extends TestCase
{
    use RefreshDatabase;

    /** @var array<int, array<string, mixed>> */
    private array $aplicadas = [];

    private ?string $firmaVigente = 'firma-1';

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(ParametroGlobalSeeder::class);
        Carbon::setTestNow('2026-12-02 08:00:00');
        Cache::flush();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function conAplicador(): GestionRecomendacionesService
    {
        $prueba = $this;

        $this->app->bind('prueba.aplicador', fn (): AplicadorDeRecomendacion => new class($prueba) implements AplicadorDeRecomendacion
        {
            public function __construct(private readonly GestionRecomendacionesServiceTest $prueba) {}

            public function tipo(): TipoRecomendacion
            {
                return TipoRecomendacion::ReordenarCola;
            }

            public function firmaVigente(Recomendacion $recomendacion): ?string
            {
                return $this->prueba->firmaVigente();
            }

            public function aplicar(Usuario $actor, Recomendacion $recomendacion, array $datos, ?string $direccionIp): void
            {
                $this->prueba->registrarAplicacion($recomendacion->id, $datos);
            }
        });

        // Explicit parameters so the real appliers do not shadow the fake one.
        return $this->app->make(GestionRecomendacionesService::class, [
            'aplicadores' => [$this->app->make('prueba.aplicador')],
        ]);
    }

    public function firmaVigente(): ?string
    {
        return $this->firmaVigente;
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    public function registrarAplicacion(int $id, array $datos): void
    {
        $this->aplicadas[] = ['id' => $id, 'datos' => $datos];
    }

    /**
     * @return array<string, mixed>
     */
    private function item(string $clave, string $firma = 'firma-1'): array
    {
        return [
            'clave' => $clave,
            'urgencia' => 'alta',
            'titulo' => "Titulo {$clave}",
            'mensaje' => "Mensaje {$clave}",
            'impacto_dias' => 3,
            'accion' => ['prioridad' => 2],
            'evidencia' => ['retraso' => 3],
            'firma' => $firma,
        ];
    }

    public function test_sync_creates_updates_and_expires_the_live_recommendations(): void
    {
        $servicio = $this->app->make(GestionRecomendacionesService::class);

        $primera = $servicio->sincronizar(TipoRecomendacion::ReordenarCola, [$this->item('a'), $this->item('b')]);
        $segunda = $servicio->sincronizar(TipoRecomendacion::ReordenarCola, [
            [...$this->item('a'), 'mensaje' => 'Mensaje nuevo'],
            $this->item('c'),
        ]);

        $this->assertSame(['creadas' => 2, 'actualizadas' => 0, 'vencidas' => 0], $primera);
        $this->assertSame(['creadas' => 1, 'actualizadas' => 1, 'vencidas' => 1], $segunda);
        $this->assertSame('Mensaje nuevo', Recomendacion::query()->where('clave', 'a')->value('mensaje'));
        $this->assertSame(EstadoRecomendacion::Vencida, Recomendacion::query()->where('clave', 'b')->first()->estado);
        $this->assertSame(2, Recomendacion::query()->nuevas()->count());
    }

    public function test_sync_only_touches_the_recommendations_of_its_own_type(): void
    {
        RecomendacionFactory::new()->tipo(TipoRecomendacion::PedirInsumo)->create(['clave' => 'r2:articulo:1']);

        $this->app->make(GestionRecomendacionesService::class)->sincronizar(TipoRecomendacion::ReordenarCola, []);

        $this->assertSame(EstadoRecomendacion::Nueva, Recomendacion::query()->where('clave', 'r2:articulo:1')->first()->estado);
    }

    public function test_the_validity_comes_from_the_parameter(): void
    {
        $this->app->make(GestionRecomendacionesService::class)->sincronizar(TipoRecomendacion::ReordenarCola, [$this->item('a')]);

        $this->assertTrue(Recomendacion::query()->first()->vence_en->equalTo(now()->addHours(24)));
    }

    public function test_a_discarded_recommendation_does_not_come_back_with_the_same_data_but_does_with_new_data(): void
    {
        $servicio = $this->conAplicador();
        $actor = Usuario::factory()->create();
        $servicio->sincronizar(TipoRecomendacion::ReordenarCola, [$this->item('a')]);
        $servicio->descartar($actor, Recomendacion::query()->first(), 'Ya resuelto', null);

        $servicio->sincronizar(TipoRecomendacion::ReordenarCola, [$this->item('a')]);
        $this->assertSame(0, Recomendacion::query()->nuevas()->count());

        $servicio->sincronizar(TipoRecomendacion::ReordenarCola, [$this->item('a', 'firma-2')]);
        $this->assertSame(1, Recomendacion::query()->nuevas()->count());
    }

    public function test_apply_runs_the_applier_marks_it_accepted_and_audits_it(): void
    {
        $servicio = $this->conAplicador();
        $actor = Usuario::factory()->create();
        $recomendacion = RecomendacionFactory::new()->create(['firma' => 'firma-1']);

        $servicio->aplicar($actor, $recomendacion, ['motivo' => 'Decisión gerencial'], '10.0.0.1');

        $recomendacion->refresh();
        $this->assertSame(EstadoRecomendacion::Aceptada, $recomendacion->estado);
        $this->assertSame($actor->id, $recomendacion->decidida_por);
        $this->assertNotNull($recomendacion->decidida_en);
        $this->assertSame([['id' => $recomendacion->id, 'datos' => ['motivo' => 'Decisión gerencial']]], $this->aplicadas);
        $this->assertDatabaseHas('eventos_de_auditoria', ['accion' => 'aplicar_recomendacion', 'usuario_id' => $actor->id]);
    }

    public function test_apply_is_refused_and_the_recommendation_expires_when_the_data_changed(): void
    {
        $servicio = $this->conAplicador();
        $this->firmaVigente = 'otra-firma';
        $recomendacion = RecomendacionFactory::new()->create(['firma' => 'firma-1']);

        try {
            $servicio->aplicar(Usuario::factory()->create(), $recomendacion, []);
            $this->fail('Expected a ValidationException.');
        } catch (ValidationException $excepcion) {
            $this->assertArrayHasKey('recomendacion', $excepcion->errors());
        }

        $this->assertSame([], $this->aplicadas);
        $this->assertSame(EstadoRecomendacion::Vencida, $recomendacion->fresh()->estado);
    }

    public function test_apply_is_refused_when_the_source_no_longer_produces_it(): void
    {
        $servicio = $this->conAplicador();
        $this->firmaVigente = null;
        $recomendacion = RecomendacionFactory::new()->create();

        $this->expectException(ValidationException::class);

        $servicio->aplicar(Usuario::factory()->create(), $recomendacion, []);
    }

    public function test_apply_is_refused_when_it_is_no_longer_new_or_it_expired(): void
    {
        $servicio = $this->conAplicador();
        $actor = Usuario::factory()->create();
        $vencida = RecomendacionFactory::new()->vencida()->create();
        $caducada = RecomendacionFactory::new()->create(['vence_en' => now()->subMinute()]);

        foreach ([$vencida, $caducada] as $recomendacion) {
            try {
                $servicio->aplicar($actor, $recomendacion, []);
                $this->fail('Expected a ValidationException.');
            } catch (ValidationException $excepcion) {
                $this->assertArrayHasKey('estado', $excepcion->errors());
            }
        }

        $this->assertSame([], $this->aplicadas);
        $this->assertSame(EstadoRecomendacion::Vencida, $caducada->fresh()->estado);
    }

    public function test_apply_is_refused_for_a_type_without_applier(): void
    {
        $servicio = $this->app->make(GestionRecomendacionesService::class);
        $recomendacion = RecomendacionFactory::new()->create();

        $this->expectException(ValidationException::class);

        $servicio->aplicar(Usuario::factory()->create(), $recomendacion, []);
    }

    public function test_discard_stores_the_reason_and_audits_it(): void
    {
        $servicio = $this->app->make(GestionRecomendacionesService::class);
        $actor = Usuario::factory()->create();
        $recomendacion = RecomendacionFactory::new()->create();

        $servicio->descartar($actor, $recomendacion, 'Datos incorrectos', 'El stock estaba mal');

        $recomendacion->refresh();
        $this->assertSame(EstadoRecomendacion::Descartada, $recomendacion->estado);
        $this->assertSame('Datos incorrectos', $recomendacion->motivo_descarte);
        $this->assertSame('El stock estaba mal', $recomendacion->detalle_descarte);
        $this->assertDatabaseHas('eventos_de_auditoria', ['accion' => 'descartar_recomendacion', 'usuario_id' => $actor->id]);
    }

    public function test_discard_accepts_no_reason_but_rejects_an_unknown_one(): void
    {
        $servicio = $this->app->make(GestionRecomendacionesService::class);
        $actor = Usuario::factory()->create();

        $servicio->descartar($actor, RecomendacionFactory::new()->create(), null, null);
        $this->assertSame(1, Recomendacion::query()->where('estado', 'descartada')->count());

        $this->expectException(ValidationException::class);
        $servicio->descartar($actor, RecomendacionFactory::new()->create(), 'inventado', null);
    }

    public function test_expiring_the_stale_ones_only_touches_live_recommendations_past_their_validity(): void
    {
        RecomendacionFactory::new()->create(['vence_en' => now()->subMinute()]);
        RecomendacionFactory::new()->create(['vence_en' => now()->addHour()]);

        $vencidas = $this->app->make(GestionRecomendacionesService::class)->vencerCaducadas();

        $this->assertSame(1, $vencidas);
        $this->assertSame(1, Recomendacion::query()->nuevas()->count());
    }

    public function test_the_generator_syncs_every_rule_and_throttles_the_on_demand_run(): void
    {
        $this->app->bind('prueba.generador', fn (): GeneradorDeRecomendaciones => new class($this->item('a')) implements GeneradorDeRecomendaciones
        {
            /** @param array<string, mixed> $item */
            public function __construct(private readonly array $item) {}

            public function tipo(): TipoRecomendacion
            {
                return TipoRecomendacion::ReordenarCola;
            }

            public function generar(): array
            {
                return [$this->item];
            }
        });
        $this->app->tag(['prueba.generador'], 'recomendaciones.generadores');

        $generador = $this->app->make(GenerarRecomendacionesService::class);

        $this->assertTrue($generador->generarSiCorresponde());
        $this->assertSame(1, Recomendacion::query()->nuevas()->count());

        Recomendacion::query()->delete();
        $this->assertFalse($generador->generarSiCorresponde());
        $this->assertSame(0, Recomendacion::query()->count());

        Carbon::setTestNow(now()->addMinutes(31));
        $this->assertTrue($generador->generarSiCorresponde());
        $this->assertSame(1, Recomendacion::query()->count());
    }

    public function test_the_command_runs_the_generation(): void
    {
        $this->artisan('recomendaciones:generar')->assertSuccessful();
    }

    public function test_visible_types_depend_on_the_permissions(): void
    {
        $this->seed([RoleSeeder::class, PermissionSeeder::class]);
        $servicio = $this->app->make(GestionRecomendacionesService::class);

        $gerente = Usuario::factory()->create();
        $gerente->assignRole('Gerente');
        $supervisor = Usuario::factory()->create();
        $supervisor->assignRole('Supervisor de Producción');
        $stock = Usuario::factory()->create();
        $stock->assignRole('Encargado de Stock');

        $this->assertSame(TipoRecomendacion::values(), $servicio->tiposVisibles($gerente));
        $this->assertSame(['reordenar_cola'], $servicio->tiposVisibles($supervisor));
        $this->assertTrue($servicio->puedeVer($supervisor));
        $this->assertFalse($servicio->puedeVer($stock));
    }
}
