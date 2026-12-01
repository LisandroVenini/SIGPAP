<?php

namespace App\Modules\Demo\Escenarios;

use App\Modules\Inventario\Services\GestionArticulosService;
use App\Modules\Predictivo\Services\SimularEscenarioService;
use App\Modules\Produccion\Database\Seeders\Demo\ColaCargadaDemoSeeder;
use App\Modules\Usuarios\Models\Usuario;
use Carbon\CarbonImmutable;

/**
 * P3 — Urgent order simulator: a loaded queue where any order that jumps the
 * line breaks commitments, so the simulator has a domino effect to show and a
 * verdict worth reading. The urgent order itself is typed live by the
 * presenter; the action only suggests the values that make the case.
 */
class PedidoUrgenteEscenario implements EscenarioDeDemo
{
    private const SKU_URGENTE = 'PT-004';

    private const CANTIDAD_URGENTE = 200.0;

    /** Queue position whose finish date becomes the deadline of the example. */
    private const POSICION_DE_REFERENCIA = 2;

    public function __construct(
        private readonly ColaCargadaDemoSeeder $datos,
        private readonly GestionArticulosService $articulos,
        private readonly SimularEscenarioService $simulador,
    ) {}

    public function clave(): string
    {
        return 'pedido-urgente';
    }

    public function titulo(): string
    {
        return 'Pedido urgente y simulador';
    }

    public function descripcion(): string
    {
        return 'Una cola cargada con poca holgura: el simulador muestra a quién atrasa un pedido urgente y qué conviene hacer.';
    }

    public function guion(): array
    {
        return [
            'Mostrar el cronograma: tres órdenes en fila, todas llegan a tiempo con un día de margen.',
            'Pedir los valores del pedido de ejemplo con el botón del panel.',
            'Abrir el simulador y tipear el pedido urgente en vivo (producto, cantidad y fecha).',
            'Leer el efecto dominó: qué órdenes se atrasan y cuántos días.',
            'Leer el veredicto y probar la posición sugerida.',
        ];
    }

    public function enlaces(): array
    {
        return [
            ['etiqueta' => 'Cronograma', 'url' => '/produccion/cronograma'],
            ['etiqueta' => 'Simulador de pedido urgente', 'url' => '/predictivo/simulador'],
        ];
    }

    public function acciones(): array
    {
        return [['clave' => 'pedido-de-ejemplo', 'etiqueta' => 'Mostrar el pedido de ejemplo']];
    }

    public function preparar(Usuario $actor): void
    {
        $this->datos->run();
    }

    public function ejecutar(Usuario $actor, string $accion): string
    {
        $producto = $this->articulos->porSku([self::SKU_URGENTE])[self::SKU_URGENTE];

        $referencia = $this->simulador->calcular(
            $producto['id'],
            self::CANTIDAD_URGENTE,
            today()->addDays(90)->toDateString(),
            self::POSICION_DE_REFERENCIA,
        );

        $limite = CarbonImmutable::parse($referencia['pedido']['fecha_fin_proyectada']);

        return sprintf(
            'Para tipear en el simulador: %s, %d unidades, fecha límite %s (probar la posición 1 y después la 2).',
            $producto['descripcion'],
            self::CANTIDAD_URGENTE,
            $limite->format('d/m/Y'),
        );
    }
}
