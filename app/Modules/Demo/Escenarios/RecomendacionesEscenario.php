<?php

namespace App\Modules\Demo\Escenarios;

use App\Modules\Compras\Database\Seeders\Demo\AbastecimientoDemoSeeder as ComprasDemoSeeder;
use App\Modules\Demo\Services\ColaSincronica;
use App\Modules\Inventario\Database\Seeders\Demo\AbastecimientoDemoSeeder as InventarioDemoSeeder;
use App\Modules\Inventario\Services\GestionArticulosService;
use App\Modules\Predictivo\Services\GenerarRecomendacionesService;
use App\Modules\Predictivo\Services\SimularEscenarioService;
use App\Modules\Predictivo\Services\VeredictoDePedidoUrgenteService;
use App\Modules\Produccion\Database\Seeders\Demo\AbastecimientoDemoSeeder as ProduccionDemoSeeder;
use App\Modules\Produccion\Database\Seeders\Demo\ColaConAtrasoDemoSeeder;
use App\Modules\Usuarios\Models\Usuario;

/**
 * Recommendations center: the system turns what it detected into actions a
 * person can apply with one click — move an order up the queue (R1), order a
 * supply in time (R2) and accept an urgent order (R3) — and refuses to apply
 * one that went stale because the data changed underneath it.
 */
class RecomendacionesEscenario implements EscenarioDeDemo
{
    private const SKU_DEL_PEDIDO_URGENTE = 'PT-004';

    private const CANTIDAD_DEL_PEDIDO_URGENTE = 20.0;

    public function __construct(
        private readonly InventarioDemoSeeder $inventario,
        private readonly ComprasDemoSeeder $compras,
        private readonly ProduccionDemoSeeder $abastecimiento,
        private readonly ColaConAtrasoDemoSeeder $cola,
        private readonly GestionArticulosService $articulos,
        private readonly SimularEscenarioService $simulador,
        private readonly VeredictoDePedidoUrgenteService $veredicto,
        private readonly GenerarRecomendacionesService $recomendaciones,
        private readonly ColaSincronica $sincronica,
    ) {}

    public function clave(): string
    {
        return 'recomendaciones';
    }

    public function titulo(): string
    {
        return 'Centro de recomendaciones';
    }

    public function descripcion(): string
    {
        return 'El sistema convierte lo que detecta en acciones aplicables con un clic, y no deja aplicar una que quedó vieja.';
    }

    public function guion(): array
    {
        return [
            'Generar las recomendaciones con el botón del panel y abrir el centro.',
            'Leer las tres: adelantar una orden atrasada, pedir la lenga a tiempo y aceptar el pedido urgente.',
            'Aplicar la de la cola: pide el motivo, mueve la orden y deja el registro de prioridades.',
            'Volver a la cola de otra forma con "Cambiar la cola por fuera".',
            'Intentar aplicar la que quedaba: el sistema responde que los datos cambiaron y la marca como vencida.',
        ];
    }

    public function enlaces(): array
    {
        return [
            ['etiqueta' => 'Centro de recomendaciones', 'url' => '/predictivo/recomendaciones'],
            ['etiqueta' => 'Cronograma', 'url' => '/produccion/cronograma'],
        ];
    }

    public function acciones(): array
    {
        return [
            ['clave' => 'generar', 'etiqueta' => 'Generar las recomendaciones'],
            ['clave' => 'cambiar-cola', 'etiqueta' => 'Cambiar la cola por fuera'],
        ];
    }

    public function preparar(Usuario $actor): void
    {
        $this->sincronica->ejecutar(function (): void {
            $this->inventario->run();
            $this->compras->run($this->idDe(InventarioDemoSeeder::SKU_DEL_INSUMO));
            $this->abastecimiento->run(InventarioDemoSeeder::SKU_DEL_PRODUCTO, InventarioDemoSeeder::SKU_DEL_INSUMO);
            $this->abastecimiento->crearPedidoGrande(InventarioDemoSeeder::SKU_DEL_PRODUCTO);
            $this->cola->run();

            $this->evaluarElPedidoUrgente();
        });
    }

    public function ejecutar(Usuario $actor, string $accion): string
    {
        if ($accion === 'cambiar-cola') {
            $this->cola->cambiarLaCola($actor);

            return 'La cola cambió por fuera: las recomendaciones calculadas antes ya no la describen.';
        }

        $resultado = $this->sincronica->ejecutar(fn (): array => $this->recomendaciones->generar());

        return "Recomendaciones calculadas: {$resultado['creadas']} nuevas.";
    }

    /**
     * Leaves a verdict on an urgent order that fits at the back of the queue,
     * which the center keeps as a recommendation to accept it.
     */
    private function evaluarElPedidoUrgente(): void
    {
        $articuloId = $this->idDe(self::SKU_DEL_PEDIDO_URGENTE);
        $posicion = count($this->simulador->cola()) + 1;

        $referencia = $this->simulador->calcular(
            $articuloId,
            self::CANTIDAD_DEL_PEDIDO_URGENTE,
            today()->addDays(120)->toDateString(),
            $posicion,
        );

        $this->veredicto->evaluar($this->simulador->simular(
            $articuloId,
            self::CANTIDAD_DEL_PEDIDO_URGENTE,
            $referencia['pedido']['fecha_fin_proyectada'],
            $posicion,
        ));
    }

    private function idDe(string $sku): int
    {
        return $this->articulos->porSku([$sku])[$sku]['id'];
    }
}
