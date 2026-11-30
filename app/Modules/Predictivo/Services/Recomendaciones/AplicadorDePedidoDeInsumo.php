<?php

namespace App\Modules\Predictivo\Services\Recomendaciones;

use App\Modules\Compras\Services\GestionSolicitudesDeCotizacionService;
use App\Modules\Predictivo\Enums\TipoRecomendacion;
use App\Modules\Predictivo\Models\Recomendacion;
use App\Modules\Predictivo\Services\EvaluarRiesgoSuministroService;
use App\Modules\Usuarios\Models\Usuario;
use Illuminate\Validation\ValidationException;

/**
 * Applying R2 asks Compras for the draft request (or reuses the open one)
 * and fires the tender. If Compras cannot send it, nothing is applied and
 * the reason is shown to the user.
 */
class AplicadorDePedidoDeInsumo implements AplicadorDeRecomendacion
{
    public function __construct(
        private readonly EvaluarRiesgoSuministroService $riesgo,
        private readonly GestionSolicitudesDeCotizacionService $compras,
        private readonly FirmaDeInsumo $firma,
    ) {}

    public function tipo(): TipoRecomendacion
    {
        return TipoRecomendacion::PedirInsumo;
    }

    public function firmaVigente(Recomendacion $recomendacion): ?string
    {
        foreach ($this->riesgo->evaluar(null, true)['criticidad'] as $fila) {
            if ((int) $fila['articulo_id'] === (int) $recomendacion->articulo_id) {
                return $this->firma->desde($fila);
            }
        }

        return null;
    }

    public function aplicar(Usuario $actor, Recomendacion $recomendacion, array $datos, ?string $direccionIp): void
    {
        $accion = $recomendacion->accion ?? [];
        $articuloId = (int) $accion['articulo_id'];

        $solicitudId = $this->compras->idDeBorradorAbiertoParaArticulo($articuloId)
            ?? $this->compras->crearBorradorPorRiesgo($articuloId, (float) $accion['cantidad_sugerida']);

        if ($solicitudId === null) {
            throw ValidationException::withMessages([
                'recomendacion' => 'No se pudo preparar la solicitud de cotización para este insumo.',
            ]);
        }

        $resultado = $this->compras->dispararLicitacion($solicitudId, $actor->id);

        if (! $resultado['disparada']) {
            throw ValidationException::withMessages(['recomendacion' => $this->motivo($resultado['motivo'])]);
        }
    }

    private function motivo(?string $motivo): string
    {
        return match ($motivo) {
            'sin_proveedores_con_email' => 'No hay proveedores con email para invitar a la licitación.',
            'estado_invalido' => 'La solicitud ya no está en borrador.',
            'solicitud_inexistente' => 'La solicitud no existe.',
            default => 'No se pudo enviar la licitación.',
        };
    }
}
