<?php

namespace App\Modules\Demo\Escenarios;

use App\Modules\Compras\Database\Seeders\Demo\AbastecimientoDemoSeeder as ComprasDemoSeeder;
use App\Modules\Demo\Services\ColaSincronica;
use App\Modules\Inventario\Database\Seeders\Demo\AbastecimientoDemoSeeder as InventarioDemoSeeder;
use App\Modules\Inventario\Services\GestionArticulosService;
use App\Modules\Produccion\Database\Seeders\Demo\AbastecimientoDemoSeeder as ProduccionDemoSeeder;
use App\Modules\Usuarios\Models\Usuario;
use App\Modules\Usuarios\Services\ParametroGlobalService;
use Illuminate\Support\Facades\Artisan;

/**
 * P2 — Smart supply: a large order commits most of a raw material, the system
 * foresees the stock-out before a replacement could arrive, raises the alert,
 * drafts the request and sends the tender to the best suppliers.
 */
class AbastecimientoEscenario implements EscenarioDeDemo
{
    public function __construct(
        private readonly InventarioDemoSeeder $inventario,
        private readonly ComprasDemoSeeder $compras,
        private readonly ProduccionDemoSeeder $produccion,
        private readonly GestionArticulosService $articulos,
        private readonly ParametroGlobalService $parametros,
        private readonly ColaSincronica $cola,
    ) {}

    public function clave(): string
    {
        return 'abastecimiento';
    }

    public function titulo(): string
    {
        return 'Abastecimiento inteligente y licitación';
    }

    public function descripcion(): string
    {
        return 'Un pedido grande compromete casi toda la lenga: el sistema anticipa el quiebre, avisa y lanza la licitación a los mejores proveedores.';
    }

    public function guion(): array
    {
        return [
            'Mostrar el inventario: la lenga tiene stock de sobra y no hay alertas.',
            'Hacer entrar el pedido grande de mesas: se reservan 900 m² de lenga.',
            'Abrir las alertas: "Quiebre de stock" con la fecha límite para pedir.',
            'Abrir Solicitudes de cotización: la licitación salió sola a los tres proveedores de mejor desempeño.',
            'Simular las respuestas de los proveedores y abrir el informe multicriterio para comparar.',
        ];
    }

    public function enlaces(): array
    {
        return [
            ['etiqueta' => 'Alertas', 'url' => '/alertas'],
            ['etiqueta' => 'Solicitudes de cotización', 'url' => '/compras/solicitudes-de-cotizacion'],
        ];
    }

    public function acciones(): array
    {
        return [
            ['clave' => 'pedido-grande', 'etiqueta' => 'Hacer entrar el pedido grande'],
            ['clave' => 'simular-respuestas', 'etiqueta' => 'Simular las respuestas de los proveedores'],
        ];
    }

    public function preparar(Usuario $actor): void
    {
        $this->cola->ejecutar(function () use ($actor): void {
            $this->parametros->actualizar($actor, ['predictivo_licitacion_automatica' => '1']);

            $this->inventario->run();
            $this->compras->run($this->idDelInsumo());
            $this->produccion->run(InventarioDemoSeeder::SKU_DEL_PRODUCTO, InventarioDemoSeeder::SKU_DEL_INSUMO);
        });
    }

    public function ejecutar(Usuario $actor, string $accion): string
    {
        return match ($accion) {
            'pedido-grande' => $this->hacerEntrarElPedido(),
            default => $this->simularRespuestas($actor),
        };
    }

    private function hacerEntrarElPedido(): string
    {
        $this->cola->ejecutar(function (): void {
            $this->produccion->crearPedidoGrande(InventarioDemoSeeder::SKU_DEL_PRODUCTO);

            Artisan::call('riesgo:evaluar');
        });

        return 'Entró el pedido de mesas: el sistema evaluó el riesgo de suministro de la lenga.';
    }

    private function simularRespuestas(Usuario $actor): string
    {
        $registradas = $this->cola->ejecutar(
            fn (): int => $this->compras->simularRespuestas($actor, $this->idDelInsumo()),
        );

        return "Respondieron {$registradas} proveedores: ya se puede comparar en el informe multicriterio.";
    }

    private function idDelInsumo(): int
    {
        return $this->articulos->porSku([InventarioDemoSeeder::SKU_DEL_INSUMO])[InventarioDemoSeeder::SKU_DEL_INSUMO]['id'];
    }
}
