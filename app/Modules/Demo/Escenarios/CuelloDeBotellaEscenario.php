<?php

namespace App\Modules\Demo\Escenarios;

use App\Modules\Demo\Services\ColaSincronica;
use App\Modules\Produccion\Database\Seeders\Demo\CuelloDeBotellaDemoSeeder;
use App\Modules\Usuarios\Models\Usuario;

/**
 * P1 — Predictive performance-rate adjustment: a weak daily part makes the
 * system recalculate the order's projected date and warn management before the
 * delivery date is missed.
 */
class CuelloDeBotellaEscenario implements EscenarioDeDemo
{
    public function __construct(
        private readonly CuelloDeBotellaDemoSeeder $datos,
        private readonly ColaSincronica $cola,
    ) {}

    public function clave(): string
    {
        return 'cuello-de-botella';
    }

    public function titulo(): string
    {
        return 'Cuello de botella predictivo';
    }

    public function descripcion(): string
    {
        return 'Un parte diario flojo hace que el sistema recalcule la fecha de la orden y avise antes de que se incumpla la entrega.';
    }

    public function guion(): array
    {
        return [
            'Mostrar el Gantt del tablero: la orden de las banquetas llega a tiempo, con margen justo.',
            'Registrar el parte flojo: la sierra produjo apenas un quinto de lo habitual.',
            'Volver al tablero: la barra se estira y la fecha proyectada supera la de entrega.',
            'Abrir las alertas: el Gerente recibió el aviso "Cuello de botella predictivo".',
        ];
    }

    public function enlaces(): array
    {
        return [
            ['etiqueta' => 'Tablero predictivo', 'url' => '/predictivo/tablero'],
            ['etiqueta' => 'Alertas', 'url' => '/alertas'],
        ];
    }

    public function acciones(): array
    {
        return [['clave' => 'parte-flojo', 'etiqueta' => 'Registrar el parte flojo']];
    }

    public function preparar(Usuario $actor): void
    {
        $this->cola->ejecutar(fn () => $this->datos->run());
    }

    public function ejecutar(Usuario $actor, string $accion): string
    {
        $dia = $this->cola->ejecutar(fn () => $this->datos->registrarParteFlojo());

        return 'Parte diario del '.$dia->format('d/m').' registrado: el sistema recalculó la fecha de la orden.';
    }
}
