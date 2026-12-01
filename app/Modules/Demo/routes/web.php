<?php

use App\Modules\Demo\Controllers\DemoController;
use App\Modules\Demo\Middleware\ModoDemostracionHabilitado;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', ModoDemostracionHabilitado::class])
    ->prefix('demo')
    ->name('demo.')
    ->group(function (): void {
        Route::get('/', [DemoController::class, 'index'])->name('index');
        Route::post('reiniciar', [DemoController::class, 'reiniciar'])->name('reiniciar');
        Route::post('{escenario}/preparar', [DemoController::class, 'preparar'])->name('preparar');
        Route::post('{escenario}/acciones/{accion}', [DemoController::class, 'ejecutar'])->name('ejecutar');
    });
