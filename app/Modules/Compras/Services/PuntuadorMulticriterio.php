<?php

namespace App\Modules\Compras\Services;

/**
 * Pure multicriteria scoring of quotations (no persistence, no clock, no logging).
 */
final class PuntuadorMulticriterio
{
    /**
     * @param  array<int, array{cotizacion_id: int, proveedor: string, precio: float, dias: int, cobertura: float, vencida: bool, confiabilidad: float}>  $filas
     * @param  array{pesos: array<string, float>, sin_historial: float, penalizar_cobertura: bool}  $parametros
     * @return array{
     *     cotizaciones: array<int, array{cotizacion_id: int, proveedor: string, precio: float, dias: int, cobertura: float, vencida: bool, confiabilidad: float, precio_norm: float, entrega_norm: float, confiabilidad_norm: float, puntaje: float}>,
     *     recomendada_id: int|null
     * }
     */
    public function puntuar(array $filas, array $parametros): array
    {
        if ($filas === []) {
            return ['cotizaciones' => [], 'recomendada_id' => null];
        }

        $filas = array_values($filas);

        $preciosValidos = array_filter(array_column($filas, 'precio'), fn (float $precio): bool => $precio > 0);
        $precioMinimo = $preciosValidos === [] ? 0.0 : (float) min($preciosValidos);

        // A quote whose promised date already passed has zero days: it is late, not instant,
        // so it anchors the comparison at zero days and scores 0 in this criterion.
        $diasValidos = array_filter(array_column($filas, 'dias'), fn (int $dias): bool => $dias > 0);
        $diasMinimo = $diasValidos === [] ? 0 : (int) min($diasValidos);

        $normalizadas = array_map(function (array $fila) use ($precioMinimo, $diasMinimo, $parametros): array {
            $precioNorm = $precioMinimo > 0 && $fila['precio'] > 0
                ? ($precioMinimo / $fila['precio']) * 100
                : ($fila['precio'] === $precioMinimo ? 100.0 : 0.0);

            $entregaNorm = $fila['dias'] > 0 && $diasMinimo > 0
                ? ($diasMinimo / $fila['dias']) * 100
                : ($fila['dias'] > 0 ? 100.0 : 0.0);

            $confiabilidadNorm = $fila['confiabilidad'];

            $puntaje = (
                $parametros['pesos']['precio'] * $precioNorm
                + $parametros['pesos']['entrega'] * $entregaNorm
                + $parametros['pesos']['confiabilidad'] * $confiabilidadNorm
            ) * ($parametros['penalizar_cobertura'] ? $fila['cobertura'] : 1.0);

            return [
                'cotizacion_id' => $fila['cotizacion_id'],
                'proveedor' => $fila['proveedor'],
                'precio' => round($fila['precio'], 2),
                'dias' => $fila['dias'],
                'cobertura' => round($fila['cobertura'], 4),
                'vencida' => $fila['vencida'],
                'confiabilidad' => round($fila['confiabilidad'], 2),
                'precio_norm' => round($precioNorm, 2),
                'entrega_norm' => round($entregaNorm, 2),
                'confiabilidad_norm' => round($confiabilidadNorm, 2),
                'puntaje' => round($puntaje, 2),
            ];
        }, $filas);

        return [
            'cotizaciones' => $normalizadas,
            'recomendada_id' => $this->recomendada($normalizadas),
        ];
    }

    /**
     * Clamps each weight to [0, 1] and rescales them to sum 1 (defaults when all are zero).
     *
     * @return array{precio: float, entrega: float, confiabilidad: float}
     */
    public function normalizarPesos(float $precio, float $entrega, float $confiabilidad): array
    {
        $precio = max(0.0, min(1.0, $precio));
        $entrega = max(0.0, min(1.0, $entrega));
        $confiabilidad = max(0.0, min(1.0, $confiabilidad));

        $suma = $precio + $entrega + $confiabilidad;

        if ($suma <= 0.0) {
            $precio = 0.4;
            $entrega = 0.3;
            $confiabilidad = 0.3;
            $suma = 1.0;
        }

        return [
            'precio' => round($precio / $suma, 4),
            'entrega' => round($entrega / $suma, 4),
            'confiabilidad' => round($confiabilidad / $suma, 4),
        ];
    }

    /**
     * @param  array<int, array{cotizacion_id: int, puntaje: float}|array<string, mixed>>  $filas
     */
    private function recomendada(array $filas): ?int
    {
        if (count($filas) <= 1) {
            return null;
        }

        $maximo = (float) max(array_column($filas, 'puntaje'));
        $ganadoras = array_values(array_filter(
            $filas,
            fn (array $fila): bool => abs((float) $fila['puntaje'] - $maximo) < 0.0001,
        ));

        return count($ganadoras) === 1 ? (int) $ganadoras[0]['cotizacion_id'] : null;
    }
}
