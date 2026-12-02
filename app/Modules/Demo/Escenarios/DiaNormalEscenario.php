<?php

namespace App\Modules\Demo\Escenarios;

use App\Modules\Compras\Database\Seeders\Demo\DiaNormalDemoSeeder;
use App\Modules\Demo\Services\ColaDescartada;
use App\Modules\Inventario\Database\Seeders\Demo\DiaNormalDemoSeeder as InventarioDemoSeeder;
use App\Modules\Inventario\Services\GestionArticulosService;
use App\Modules\Produccion\Database\Seeders\Demo\DiaNormalDemoSeeder as ProduccionDemoSeeder;
use App\Modules\Usuarios\Models\Usuario;

/**
 * An ordinary day at the company: every module has data and nothing is on fire.
 * It is the starting point of the presentation, a quick tour of the dashboard
 * and the modules before the predictive scenarios change the picture.
 */
class DiaNormalEscenario implements EscenarioDeDemo
{
    private const SKUS_DE_COMPRA = ['MP-001', 'MP-002'];

    public function __construct(
        private readonly ProduccionDemoSeeder $produccion,
        private readonly InventarioDemoSeeder $inventario,
        private readonly DiaNormalDemoSeeder $compras,
        private readonly GestionArticulosService $articulos,
        private readonly ColaDescartada $cola,
    ) {}

    public function clave(): string
    {
        return 'dia-normal';
    }

    public function titulo(): string
    {
        return 'Un día normal';
    }

    public function descripcion(): string
    {
        return 'Carga una planta trabajando con normalidad para recorrer el tablero y los módulos, sin que ningún proceso automático actúe.';
    }

    public function guion(): array
    {
        return [
            'Abrir el tablero: órdenes en curso, stock y compras pendientes de un vistazo.',
            'Recorrer Producción: cronograma semanal, órdenes en distintos estados y partes diarios cargados.',
            'Pasar por Inventario: artículos con su stock y los movimientos recientes.',
            'Terminar en Compras: dos licitaciones abiertas y tres órdenes de compra en distintas etapas.',
        ];
    }

    public function enlaces(): array
    {
        return [
            ['etiqueta' => 'Tablero', 'url' => '/dashboard'],
            ['etiqueta' => 'Cronograma', 'url' => '/produccion/cronograma'],
            ['etiqueta' => 'Artículos', 'url' => '/inventario/articulos'],
            ['etiqueta' => 'Proveedores', 'url' => '/compras/proveedores'],
        ];
    }

    public function acciones(): array
    {
        return [];
    }

    public function preparar(Usuario $actor): void
    {
        $this->cola->ejecutar(function (): void {
            $this->produccion->setContainer(app())->run();

            $this->inventario->run();

            $ids = array_column($this->articulos->porSku(self::SKUS_DE_COMPRA), 'id');

            $this->compras->run($ids);
        });
    }

    public function ejecutar(Usuario $actor, string $accion): string
    {
        return 'Este escenario no tiene acciones: recorré los módulos con los datos cargados.';
    }
}
