<?php

namespace App\Modules\Produccion\Database\Seeders;

use App\Modules\Inventario\Database\Seeders\InventarioHistorialSeeder;
use App\Modules\Inventario\Services\GestionArticulosService;
use App\Modules\Inventario\Services\GestionReservasService;
use App\Modules\Produccion\Enums\EstadoOrdenProduccion;
use App\Modules\Produccion\Models\AsignacionDeEtapa;
use App\Modules\Produccion\Models\ControlDeCalidad;
use App\Modules\Produccion\Models\Maquinaria;
use App\Modules\Produccion\Models\Operario;
use App\Modules\Produccion\Models\OrdenDeProduccion;
use App\Modules\Produccion\Models\ParteDiario;
use App\Modules\Produccion\Models\PlanificacionDeProduccion;
use App\Modules\Produccion\Services\GestionCalidadService;
use App\Modules\Produccion\Services\GestionCierreService;
use App\Modules\Produccion\Services\GestionPartesDiariosService;
use App\Modules\Usuarios\Models\Usuario;
use App\Modules\Usuarios\Services\UsuariosService;
use Illuminate\Support\Carbon;

/**
 * Two months of closed production history, so the predictive module has
 * realistic throughput, delays and rejections to learn from and demonstrate.
 *
 * It is additive and idempotent: each historical order is identified by its
 * (article, required quantity) pair, which never collides with ProduccionSeeder.
 * Supplies are reserved per order, so it first tops up the stock with
 * InventarioHistorialSeeder to cover what the history consumes.
 */
class HistorialProduccionSeeder extends ProduccionBaseSeeder
{
    private const CANTIDAD_DE_ORDENES = 24;

    private const DIAS_DE_HISTORIAL = 58;

    private const CANTIDAD_INICIAL = 40.0;

    /**
     * Products cycled through by the history, in a fixed order. The order must
     * not come from the query result: PostgreSQL returns unordered rows in heap
     * order, which changes after updates, and a different order would pair each
     * order index with another product and defeat the idempotency check.
     *
     * @var array<int, string>
     */
    private const SKUS_DE_PRODUCTOS = ['PT-001', 'PT-002', 'PT-003', 'PT-004'];

    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->command?->warn('HistorialProduccionSeeder omitido: solo corre en local/testing.');

            return;
        }

        parent::run();
        $this->call(InventarioHistorialSeeder::class);

        $actor = app(UsuariosService::class)->buscarPorEmail('supervisor.demo@sigpap.local');
        $productos = app(GestionArticulosService::class)->porSku(self::SKUS_DE_PRODUCTOS);

        if ($actor === null || count($productos) < count(self::SKUS_DE_PRODUCTOS)) {
            $this->command?->error('Faltan el usuario demo o los productos del catálogo base.');

            return;
        }

        $planificacion = PlanificacionDeProduccion::query()->firstOrCreate(
            ['nombre' => 'Historial de producción'],
            ['fecha_inicio' => now()->subDays(self::DIAS_DE_HISTORIAL)->toDateString(), 'fecha_fin' => now()->subDay()->toDateString()],
        );

        $operarios = $this->sembrarOperarios();
        $maquinarias = $this->sembrarMaquinarias();
        $sembradas = 0;

        for ($indice = 0; $indice < self::CANTIDAD_DE_ORDENES; $indice++) {
            $producto = $productos[self::SKUS_DE_PRODUCTOS[$indice % count(self::SKUS_DE_PRODUCTOS)]];
            $cantidad = self::CANTIDAD_INICIAL + $indice * 2;

            if (OrdenDeProduccion::query()->where('articulo_id', $producto['id'])->where('cantidad_requerida', $cantidad)->exists()) {
                continue;
            }

            $this->sembrarOrdenCerrada($actor, $planificacion, $producto['id'], $cantidad, $indice, $operarios, $maquinarias);
            $sembradas++;
        }

        $this->command?->info("Historial sembrado: {$sembradas} órdenes cerradas en los últimos ".self::DIAS_DE_HISTORIAL.' días.');
    }

    /**
     * @param  array<int, Operario>  $operarios
     * @param  array<string, Maquinaria>  $maquinarias
     */
    private function sembrarOrdenCerrada(
        Usuario $actor,
        PlanificacionDeProduccion $planificacion,
        int $articuloId,
        float $cantidad,
        int $indice,
        array $operarios,
        array $maquinarias,
    ): void {
        $inicio = now()->subDays(self::DIAS_DE_HISTORIAL - (int) floor($indice * 2.3))->startOfDay();
        $demoraPorEtapa = $indice % 5 === 0 ? 2 : ($indice % 3 === 0 ? 1 : 0);

        $orden = OrdenDeProduccion::query()->create([
            'articulo_id' => $articuloId,
            'planificacion_de_produccion_id' => $planificacion->id,
            'cantidad_requerida' => $cantidad,
            'cantidad_producida' => 0,
            'estado' => EstadoOrdenProduccion::EnCurso->value,
            'fecha_inicio' => $inicio->toDateString(),
            'fecha_entrega' => $inicio->copy()->addDays(8)->toDateString(),
            'prioridad_actual' => $indice + 1,
        ]);

        $this->asignarRecursos([$orden], $operarios, $maquinarias);

        // A rework part consumes one extra unit, so reserve supplies for it too.
        $orden->cantidad_requerida = $cantidad + ($indice % 4 === 1 ? 1.0 : 0.0);
        $this->reservarInsumos(app(GestionReservasService::class), $orden);
        $orden->cantidad_requerida = $cantidad;

        $etapas = AsignacionDeEtapa::query()
            ->where('articulo_id', $articuloId)
            ->ordenadas()
            ->pluck('etapa_id')
            ->values()
            ->all();

        $fin = $this->registrarEtapas($actor, $orden, $etapas, $inicio, $demoraPorEtapa, $indice);

        app(GestionCalidadService::class)->registrar($actor, $orden, null, 0.0, null);
        app(GestionCierreService::class)->cerrar($actor, $orden, $cantidad);

        $this->fecharCierre($orden, $fin);
    }

    /**
     * Registers one daily part per stage (plus a rework part when a rejection
     * was found) and returns the day the last stage finished.
     *
     * @param  array<int, int>  $etapas
     */
    private function registrarEtapas(
        Usuario $actor,
        OrdenDeProduccion $orden,
        array $etapas,
        Carbon $inicio,
        int $demoraPorEtapa,
        int $indice,
    ): Carbon {
        $partes = app(GestionPartesDiariosService::class);
        $calidad = app(GestionCalidadService::class);
        $dia = $inicio->copy();

        foreach ($etapas as $posicion => $etapaId) {
            $maquinariaId = $this->maquinariaDeLaEtapa($orden, $etapaId);
            $parte = $partes->registrar($actor, $orden, $etapaId, $maquinariaId, $dia->toDateString(), (float) $orden->cantidad_requerida, null);
            $this->fecharParte($parte, $dia);

            if ($posicion === 0 && $indice % 4 === 1) {
                $calidad->registrar($actor, $orden, $parte->id, 1.0, 'Defecto de corte detectado en el control.');
                $dia = $dia->copy()->addDay();
                $retrabajo = $partes->registrar($actor, $orden, $etapaId, $maquinariaId, $dia->toDateString(), 1.0, 'Retrabajo de la pieza rechazada.');
                $this->fecharParte($retrabajo, $dia);
            }

            $dia = $dia->copy()->addDays(1 + $demoraPorEtapa);
        }

        return $dia->copy()->subDays(1 + $demoraPorEtapa);
    }

    private function fecharParte(ParteDiario $parte, Carbon $dia): void
    {
        ControlDeCalidad::query()->where('parte_diario_id', $parte->id)->update(['fecha' => $dia->toDateString()]);
        $parte->forceFill(['created_at' => $dia, 'updated_at' => $dia])->saveQuietly();
    }

    private function fecharCierre(OrdenDeProduccion $orden, Carbon $fin): void
    {
        $orden->refresh();

        $orden->forceFill(['fecha_fin' => $fin->toDateString()])->saveQuietly();

        ControlDeCalidad::query()
            ->where('orden_de_produccion_id', $orden->id)
            ->whereNull('parte_diario_id')
            ->update(['fecha' => $fin->toDateString()]);
    }
}
