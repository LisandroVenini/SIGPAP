<?php

namespace App\Modules\Demo\Providers;

use App\Modules\Demo\Escenarios\AbastecimientoEscenario;
use App\Modules\Demo\Escenarios\CuelloDeBotellaEscenario;
use Illuminate\Support\ServiceProvider;

class DemoServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->tag([CuelloDeBotellaEscenario::class, AbastecimientoEscenario::class], 'demo.escenarios');
    }

    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/../routes/web.php');
    }
}
