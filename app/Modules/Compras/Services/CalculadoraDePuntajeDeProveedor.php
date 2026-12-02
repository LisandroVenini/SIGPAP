<?php

namespace App\Modules\Compras\Services;

/**
 * Pure supplier delivery scoring rules (no persistence, no logging).
 */
final class CalculadoraDePuntajeDeProveedor
{
    /**
     * The worst incident of the order determines the weight of the delivery.
     *
     * @param  array<int, string>  $tiposDeIncidencia
     */
    public function categoriaDeEntrega(array $tiposDeIncidencia): string
    {
        $tipos = array_map(
            fn (string $tipo): string => strtolower(trim($tipo)),
            $tiposDeIncidencia,
        );

        foreach (['rotura', 'faltante', 'retraso'] as $categoria) {
            if (in_array($categoria, $tipos, true)) {
                return $categoria;
            }
        }

        return 'perfecta';
    }

    /**
     * Average weight of the delivery categories, as a percentage.
     *
     * @param  array<int, string>  $categorias
     * @param  array<string, float>  $pesos
     */
    public function puntaje(array $categorias, array $pesos): float
    {
        $pesoAcumulado = 0.0;

        foreach ($categorias as $categoria) {
            $pesoAcumulado += $pesos[$categoria];
        }

        return round(($pesoAcumulado / count($categorias)) * 100, 2);
    }
}
