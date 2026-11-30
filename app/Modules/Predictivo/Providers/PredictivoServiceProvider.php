<?php

namespace App\Modules\Predictivo\Providers;

use App\Modules\Predictivo\Services\MLEngine;
use App\Modules\Predictivo\Services\ProcesoMLEngine;
use App\Modules\Predictivo\Services\Recomendaciones\AplicadorDePedidoDeInsumo;
use App\Modules\Predictivo\Services\Recomendaciones\AplicadorDeReordenamiento;
use App\Modules\Predictivo\Services\Recomendaciones\AplicadorDeVeredicto;
use App\Modules\Predictivo\Services\Recomendaciones\GeneradorDePedidosDeInsumo;
use App\Modules\Predictivo\Services\Recomendaciones\GeneradorDeReordenamientos;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;

class PredictivoServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(MLEngine::class, function (Application $app): ProcesoMLEngine {
            /** @var array{binary: string, script: string, timeout: int, training_timeout: int} $config */
            $config = (array) $app['config']->get('predictivo.ml_engine', []);

            return new ProcesoMLEngine($config);
        });

        $this->app->tag([AplicadorDeVeredicto::class, AplicadorDeReordenamiento::class, AplicadorDePedidoDeInsumo::class], 'recomendaciones.aplicadores');
        $this->app->tag([GeneradorDeReordenamientos::class, GeneradorDePedidosDeInsumo::class], 'recomendaciones.generadores');
    }

    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/../routes/web.php');
    }
}
