<?php

namespace App\Modules\Demo\Escenarios;

use App\Modules\Compras\Database\Seeders\Demo\AbastecimientoDemoSeeder as ComprasDemoSeeder;
use App\Modules\Demo\Services\ColaSincronica;
use App\Modules\Inventario\Database\Seeders\Demo\AbastecimientoDemoSeeder as InventarioDemoSeeder;
use App\Modules\Inventario\Services\GestionArticulosService;
use App\Modules\Predictivo\Services\GenerarRecomendacionesService;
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
        private readonly GenerarRecomendacionesService $recomendaciones,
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
        return 'Un pedido grande compromete casi toda la lenga: el sistema anticipa el quiebre, avisa hasta qué fecha conviene pedir y, desde la recomendación, lanza la licitación a los mejores proveedores.';
    }

    public function enlaces(): array
    {
        return [
            ['etiqueta' => 'Alertas', 'url' => '/alertas'],
            ['etiqueta' => 'Recomendaciones', 'url' => '/predictivo/recomendaciones'],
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
            $this->recomendaciones->generar();
        });

        return 'Entró el pedido de mesas: el sistema avisó el quiebre de la lenga y recomienda hasta qué fecha pedir.';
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
