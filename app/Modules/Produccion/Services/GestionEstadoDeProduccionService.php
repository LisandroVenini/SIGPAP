<?php

namespace App\Modules\Produccion\Services;

use App\Modules\Auditoria\Services\AuditoriaService;
use App\Modules\Produccion\Enums\EstadoOrdenProduccion;
use App\Modules\Produccion\Models\OrdenDeProduccion;
use App\Modules\Produccion\Queries\AvancePorEtapasQuery;
use App\Modules\Produccion\Queries\CalidadQuery;
use App\Modules\Produccion\Queries\HojaDeRutaQuery;
use App\Modules\Usuarios\Models\Usuario;

class GestionEstadoDeProduccionService
{
    public function __construct(
        private readonly AuditoriaService $auditoria,
        private readonly AvancePorEtapasQuery $avance,
        private readonly CalidadQuery $calidad,
        private readonly HojaDeRutaQuery $hojaDeRuta,
    ) {}

    /**
     * Move a started order between "En Curso" and "Pendiente de control de
     * calidad" according to its progress. It must run inside the transaction
     * that changed the progress, with the order already locked.
     *
     * An order waits for quality control when every stage has no units left
     * to produce and the last stage (or the whole order) has no quality
     * control yet. New rejections reopen production, and a recorded control
     * leaves the order ready to close.
     */
    public function sincronizar(Usuario $actor, OrdenDeProduccion $orden, ?string $direccionIp = null): void
    {
        if (! in_array($orden->estado, EstadoOrdenProduccion::enProduccion(), true)) {
            return;
        }

        $etapas = $this->avance->porOrdenes(
            [$orden->id => $orden->articulo_id],
            [$orden->id => (float) $orden->cantidad_requerida],
        )[$orden->id] ?? [];

        if ($etapas === []) {
            return;
        }

        $produccionTerminada = collect($etapas)->every(fn (array $etapa): bool => $etapa['faltante'] <= 0.0);

        $ultimaEtapaId = $this->hojaDeRuta->ultimaEtapaPorArticulo([$orden->articulo_id])[$orden->articulo_id] ?? null;
        $tieneControl = $this->calidad->aprobadoParaCierre(
            [$orden->id],
            $ultimaEtapaId !== null ? [$orden->articulo_id => $ultimaEtapaId] : [],
        )[$orden->id]['tiene_control'] ?? false;

        $nuevoEstado = $produccionTerminada && ! $tieneControl
            ? EstadoOrdenProduccion::PendienteDeCalidad
            : EstadoOrdenProduccion::EnCurso;

        if ($orden->estado === $nuevoEstado->value) {
            return;
        }

        $anterior = $orden->estado;
        $orden->estado = $nuevoEstado->value;
        $orden->save();

        $this->auditoria->registrarEvento(
            $actor->id,
            'cambiar_estado_produccion',
            ['estado' => $anterior],
            ['estado' => $nuevoEstado->value],
            $direccionIp,
            OrdenDeProduccion::class,
            $orden->id,
        );
    }
}
