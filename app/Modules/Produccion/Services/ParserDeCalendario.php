<?php

namespace App\Modules\Produccion\Services;

/**
 * Parses the `prod_calendario_laboral` parameter: a JSON map of ISO weekday
 * (1 = Monday … 7 = Sunday) to a list of `[HH:MM, HH:MM]` intervals.
 *
 * Pure: it receives the raw text and returns minutes since midnight, so the
 * working calendar can be validated without the database.
 */
final class ParserDeCalendario
{
    /**
     * Intervals per weekday sorted by start, or null when any part is invalid.
     * Missing weekdays are closed (no intervals).
     *
     * @return array<int, array<int, array{0:int, 1:int}>>|null
     */
    public function interpretar(string $crudo): ?array
    {
        $datos = json_decode($crudo, true);

        if (! is_array($datos)) {
            return null;
        }

        $resultado = [];

        foreach (range(1, 7) as $dia) {
            $intervalos = $datos[(string) $dia] ?? [];

            if (! is_array($intervalos)) {
                return null;
            }

            $delDia = [];

            foreach ($intervalos as $intervalo) {
                if (! is_array($intervalo) || count($intervalo) !== 2) {
                    return null;
                }

                $inicio = $this->minutos((string) $intervalo[0]);
                $fin = $this->minutos((string) $intervalo[1]);

                if ($inicio === null || $fin === null || $fin <= $inicio) {
                    return null;
                }

                $delDia[] = [$inicio, $fin];
            }

            usort($delDia, fn (array $a, array $b): int => $a[0] <=> $b[0]);
            $resultado[$dia] = $delDia;
        }

        return $resultado;
    }

    /**
     * Minutes since midnight for an `H:MM` or `HH:MM` time, or null when invalid.
     */
    public function minutos(string $hora): ?int
    {
        if (preg_match('/^(\d{1,2}):(\d{2})$/', $hora, $coincidencia) !== 1) {
            return null;
        }

        $horas = (int) $coincidencia[1];
        $minutos = (int) $coincidencia[2];

        if ($horas > 23 || $minutos > 59) {
            return null;
        }

        return ($horas * 60) + $minutos;
    }
}
