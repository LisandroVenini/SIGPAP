<?php

namespace App\Modules\Produccion\Services;

use App\Modules\Auditoria\Services\AuditoriaService;
use App\Modules\Inventario\Services\GestionArticulosService;
use App\Modules\Produccion\Enums\EstadoOrdenProduccion;
use App\Modules\Produccion\Models\ControlDeCalidad;
use App\Modules\Produccion\Models\OrdenDeProduccion;
use App\Modules\Produccion\Models\ParteDiario;
use App\Modules\Produccion\Queries\CalidadQuery;
use App\Modules\Produccion\Queries\HojaDeRutaQuery;
use App\Modules\Produccion\Queries\PartesDiariosQuery;
use App\Modules\Usuarios\Models\Usuario;
use App\Modules\Usuarios\Services\UsuariosService;
use App\Shared\Alertas\Services\AlertaService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class GestionCalidadService
{
    public function __construct(
        private readonly AuditoriaService $auditoria,
        private readonly CalidadQuery $calidad,
        private readonly GestionArticulosService $articulos,
        private readonly HojaDeRutaQuery $hojaDeRuta,
        private readonly PartesDiariosQuery $partesDiarios,
        private readonly UsuariosService $usuarios,
        private readonly AlertaService $alertas,
        private readonly GestionEstadoDeProduccionService $estadoDeProduccion,
    ) {}

    public function puedeGestionar(Usuario $actor): bool
    {
        return $this->usuarios->autorizar($actor, 'produccion.gestionar');
    }

    public function registrar(
        Usuario $actor,
        OrdenDeProduccion $orden,
        ?int $parteDiarioId,
        float $rechazadas,
        ?string $motivo,
        ?string $direccionIp = null,
    ): ControlDeCalidad {
        return DB::transaction(function () use ($actor, $orden, $parteDiarioId, $rechazadas, $motivo, $direccionIp): ControlDeCalidad {
            $orden = OrdenDeProduccion::query()->whereKey($orden->getKey())->lockForUpdate()->firstOrFail();

            if (! in_array($orden->estado, EstadoOrdenProduccion::enProduccion(), true)) {
                throw ValidationException::withMessages([
                    'estado' => 'La orden debe estar En Curso o Pendiente de control de calidad para registrar un control de calidad.',
                ]);
            }

            if ($rechazadas < 0) {
                throw ValidationException::withMessages([
                    'cantidad_rechazada' => 'La cantidad rechazada no puede ser negativa.',
                ]);
            }

            if ($rechazadas > 0 && ($motivo === null || trim($motivo) === '')) {
                throw ValidationException::withMessages([
                    'motivo' => 'El motivo es obligatorio cuando hay unidades rechazadas.',
                ]);
            }

            $etapaNombre = null;

            if ($parteDiarioId !== null) {
                $parte = ParteDiario::query()
                    ->with('etapa')
                    ->where('id', $parteDiarioId)
                    ->where('orden_de_produccion_id', $orden->id)
                    ->first();

                if ($parte === null) {
                    throw ValidationException::withMessages([
                        'parte_diario_id' => 'El parte no pertenece a la orden.',
                    ]);
                }

                $base = (float) $parte->cantidad_conformada;
                $etapaNombre = $parte->etapa?->nombre;
            } else {
                $ultimaEtapaId = $this->hojaDeRuta->ultimaEtapaPorArticulo([$orden->articulo_id])[$orden->articulo_id] ?? null;

                if ($ultimaEtapaId === null) {
                    throw ValidationException::withMessages([
                        'orden' => 'El producto no tiene hoja de ruta.',
                    ]);
                }

                $conformadoPorEtapa = $this->partesDiarios->conformadoPorEtapa($orden->id);
                $base = $conformadoPorEtapa[$ultimaEtapaId] ?? 0.0;
            }

            $rechazadasPrevias = $this->calidad->rechazadasAcumuladas($orden->id);

            if (round($rechazadasPrevias + $rechazadas - $base, 2) > 0) {
                throw ValidationException::withMessages([
                    'cantidad_rechazada' => "Las rechazadas acumuladas no pueden superar el conformado de {$base} unidades.",
                ]);
            }

            $control = ControlDeCalidad::create([
                'orden_de_produccion_id' => $orden->id,
                'parte_diario_id' => $parteDiarioId,
                'fecha' => now()->toDateString(),
                'cantidad_aprobada' => round($base - $rechazadas, 2),
                'cantidad_rechazada' => $rechazadas,
                'motivo_rechazo' => $motivo,
            ]);

            $rechazoPct = $base > 0 ? round($rechazadas / $base * 100, 2) : 0.0;

            $resumenProducto = $this->articulos
                ->resumenesDeArticulos([$orden->articulo_id])[$orden->articulo_id] ?? null;

            // One alert per order: the next control refreshes it when quality is
            // still below the threshold, or resolves it when rejection improves.
            $this->alertas->emitirPorTipo('calidad_baja', [
                'orden' => $orden->id,
                'producto' => $resumenProducto['descripcion'] ?? 'Orden #'.$orden->id,
                'rechazo_pct' => $rechazoPct,
                'rechazadas' => $rechazadas,
                'unidades' => $base,
                'etapa' => $etapaNombre ?? 'la orden completa',
                'motivo' => $motivo,
                'orden_de_produccion_id' => $orden->id,
            ], 'orden:'.$orden->id);

            $this->auditoria->registrarEvento(
                $actor->id,
                'registrar_control_calidad',
                null,
                [
                    'parte_diario_id' => $parteDiarioId,
                    'cantidad_aprobada' => $control->cantidad_aprobada,
                    'cantidad_rechazada' => $control->cantidad_rechazada,
                    'motivo_rechazo' => $motivo,
                ],
                $direccionIp,
                ControlDeCalidad::class,
                $control->id,
            );

            $this->estadoDeProduccion->sincronizar($actor, $orden, $direccionIp);

            return $control;
        });
    }
}
