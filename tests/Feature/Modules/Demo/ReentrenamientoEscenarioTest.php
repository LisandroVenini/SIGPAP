<?php

namespace Tests\Feature\Modules\Demo;

use App\Modules\Demo\Escenarios\ReentrenamientoEscenario;
use App\Modules\Predictivo\Services\ReentrenarModeloService;
use App\Modules\Usuarios\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReentrenamientoEscenarioTest extends TestCase
{
    use RefreshDatabase;

    public function test_retraining_runs_the_real_service_and_reports_how_many_stages_it_trained(): void
    {
        $this->mock(ReentrenarModeloService::class)
            ->shouldReceive('reentrenar')
            ->once()
            ->andReturn(['entrenadas' => 5, 'omitidas' => 2, 'drift' => []]);

        $mensaje = app(ReentrenamientoEscenario::class)->ejecutar(Usuario::factory()->create(), 'reentrenar');

        $this->assertSame('Reentrenamiento terminado: 5 etapas entrenadas, 2 omitidas.', $mensaje);
    }
}
