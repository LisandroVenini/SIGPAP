<?php

namespace Tests\Feature\Modules\Predictivo;

use App\Modules\Predictivo\Enums\EstadoRecomendacion;
use App\Modules\Predictivo\Enums\TipoRecomendacion;
use App\Modules\Predictivo\Models\Recomendacion;
use App\Modules\Usuarios\Models\ParametroGlobal;
use Database\Factories\RecomendacionFactory;
use Database\Seeders\ParametroGlobalSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RecomendacionModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_casts_enums_and_json_columns(): void
    {
        $recomendacion = RecomendacionFactory::new()->create([
            'accion' => ['prioridad_destino' => 2],
            'evidencia' => ['retraso_antes' => 3],
        ])->fresh();

        $this->assertSame(TipoRecomendacion::ReordenarCola, $recomendacion->tipo);
        $this->assertSame(EstadoRecomendacion::Nueva, $recomendacion->estado);
        $this->assertSame(['prioridad_destino' => 2], $recomendacion->accion);
        $this->assertSame(['retraso_antes' => 3], $recomendacion->evidencia);
    }

    public function test_two_new_recommendations_cannot_share_a_key(): void
    {
        RecomendacionFactory::new()->create(['clave' => 'r1:orden:7']);

        $this->expectException(QueryException::class);

        RecomendacionFactory::new()->create(['clave' => 'r1:orden:7']);
    }

    public function test_a_key_can_be_reused_once_the_previous_one_is_no_longer_new(): void
    {
        RecomendacionFactory::new()->vencida()->create(['clave' => 'r1:orden:7']);

        $nueva = RecomendacionFactory::new()->create(['clave' => 'r1:orden:7']);

        $this->assertSame(1, Recomendacion::query()->nuevas()->count());
        $this->assertTrue($nueva->exists);
    }

    public function test_the_type_scope_filters_by_type(): void
    {
        RecomendacionFactory::new()->create();
        RecomendacionFactory::new()->tipo(TipoRecomendacion::PedirInsumo)->create();

        $this->assertSame(1, Recomendacion::query()->delTipo(TipoRecomendacion::PedirInsumo)->count());
    }

    public function test_the_seeder_adds_the_recommendation_parameters(): void
    {
        $this->seed(ParametroGlobalSeeder::class);

        foreach ([
            'predictivo_reco_vigencia_horas' => '24',
            'predictivo_tolerancia_reordenamiento_dias' => '1',
            'predictivo_tolerancia_domino_dias' => '2',
            'predictivo_max_posiciones_veredicto' => '15',
            'predictivo_margen_pedido_dias' => '2',
        ] as $nombre => $valor) {
            $this->assertSame($valor, ParametroGlobal::query()->where('nombre', $nombre)->value('valor'));
        }
    }
}
