<?php

namespace App\Modules\Inventario\Services;

use App\Modules\Inventario\Models\Articulo;
use App\Modules\Inventario\Models\UnidadDeMedida;

class ConsultaUnidadesService
{
    /**
     * Whether quantities of the article may carry decimals. Unknown articles
     * are treated as decimal-friendly so that `exists` rules report them.
     */
    public function articuloAdmiteDecimales(int $articuloId): bool
    {
        $permite = Articulo::query()
            ->whereKey($articuloId)
            ->join('unidades_de_medida', 'unidades_de_medida.id', '=', 'articulos.unidad_de_medida_id')
            ->value('unidades_de_medida.permite_decimales');

        return $permite === null || (bool) $permite;
    }

    public function unidadAdmiteDecimales(int $unidadId): bool
    {
        $permite = UnidadDeMedida::query()->whereKey($unidadId)->value('permite_decimales');

        return $permite === null || (bool) $permite;
    }
}
