<?php

namespace App\Modules\Demo\Escenarios;

use App\Modules\Predictivo\Services\ReentrenarModeloService;
use App\Modules\Usuarios\Models\Usuario;

/**
 * Model retraining: the system learns again from the production history and
 * reports how many stages it trained. The history is part of the base data
 * every preparation leaves, so there is nothing else to load.
 */
class ReentrenamientoEscenario implements EscenarioDeDemo
{
    public function __construct(private readonly ReentrenarModeloService $modelo) {}

    public function clave(): string
    {
        return 'reentrenamiento';
    }

    public function titulo(): string
    {
        return 'Reentrenamiento del modelo';
    }

    public function descripcion(): string
    {
        return 'El modelo vuelve a aprender del historial de producción, como lo hace solo cada domingo.';
    }

    public function guion(): array
    {
        return [
            'Explicar que el historial de dos meses de producción ya está cargado.',
            'Reentrenar con el botón del panel: el motor ajusta un modelo por etapa.',
            'Abrir el tablero predictivo y mostrar las métricas de cada etapa.',
        ];
    }

    public function enlaces(): array
    {
        return [['etiqueta' => 'Tablero predictivo', 'url' => '/predictivo/tablero']];
    }

    public function acciones(): array
    {
        return [['clave' => 'reentrenar', 'etiqueta' => 'Reentrenar ahora']];
    }

    public function preparar(Usuario $actor): void
    {
        // The reset that precedes every preparation already loads the history.
    }

    public function ejecutar(Usuario $actor, string $accion): string
    {
        $resultado = $this->modelo->reentrenar();

        return "Reentrenamiento terminado: {$resultado['entrenadas']} etapas entrenadas, {$resultado['omitidas']} omitidas.";
    }
}
