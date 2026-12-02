<?php

namespace App\Modules\Produccion\Services;

/**
 * Pure machinery wear rules: accumulation, maintenance threshold and threshold validity.
 */
final class DesgasteDeMaquinaria
{
    public function acumular(float $actual, float $cantidad): float
    {
        return round($actual + $cantidad, 2);
    }

    public function alcanzaUmbral(float $desgaste, float $umbral): bool
    {
        return $desgaste >= $umbral;
    }

    public function umbralValido(float $umbral): bool
    {
        return $umbral > 0;
    }
}
