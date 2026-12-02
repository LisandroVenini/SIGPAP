<?php

namespace App\Modules\Demo\Providers;

use App\Modules\Demo\Escenarios\AbastecimientoEscenario;
use App\Modules\Demo\Escenarios\CuelloDeBotellaEscenario;
use App\Modules\Demo\Escenarios\DiaNormalEscenario;
use App\Modules\Demo\Escenarios\PedidoUrgenteEscenario;
use App\Modules\Demo\Escenarios\RecomendacionesEscenario;
use App\Modules\Demo\Escenarios\ReentrenamientoEscenario;
use Illuminate\Support\ServiceProvider;

class DemoServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->tag([DiaNormalEscenario::class, CuelloDeBotellaEscenario::class, AbastecimientoEscenario::class, PedidoUrgenteEscenario::class, RecomendacionesEscenario::class, ReentrenamientoEscenario::class], 'demo.escenarios');
    }

    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/../routes/web.php');
    }
}
