<?php

namespace App\Modules\Predictivo\Services;

use App\Modules\Auditoria\Services\AuditoriaService;
use App\Modules\Predictivo\Enums\EstadoRecomendacion;
use App\Modules\Predictivo\Enums\MotivoDescarteRecomendacion;
use App\Modules\Predictivo\Enums\TipoRecomendacion;
use App\Modules\Predictivo\Models\Recomendacion;
use App\Modules\Predictivo\Services\Recomendaciones\AplicadorDeRecomendacion;
use App\Modules\Usuarios\Models\Usuario;
use App\Modules\Usuarios\Services\ParametroGlobalService;
use Illuminate\Container\Attributes\Tag;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Life cycle of the recommendations: they are synchronised from the rules,
 * applied through the owner module or discarded by a person.
 */
class GestionRecomendacionesService
{
    /**
     * @param  iterable<AplicadorDeRecomendacion>  $aplicadores
     */
    public function __construct(
        private readonly AuditoriaService $auditoria,
        private readonly ParametroGlobalService $parametros,
        #[Tag('recomendaciones.aplicadores')] private readonly iterable $aplicadores = [],
    ) {}

    /**
     * Whether the user may see the recommendation center at all.
     */
    public function puedeVer(Usuario $actor): bool
    {
        return $actor->can('predictivo.consultar') || $this->tiposQueDecide($actor) !== [];
    }

    public function puedeDecidir(Usuario $actor, Recomendacion $recomendacion): bool
    {
        return $actor->can($recomendacion->tipo->permisoParaDecidir());
    }

    /**
     * Types the user can see: everything for who reads the predictive module,
     * otherwise only the kinds the user is allowed to decide.
     *
     * @return array<int, string>
     */
    public function tiposVisibles(Usuario $actor): array
    {
        if ($actor->can('predictivo.consultar')) {
            return TipoRecomendacion::values();
        }

        return $this->tiposQueDecide($actor);
    }

    /**
     * Creates, refreshes and expires the live recommendations of one kind so
     * they match exactly the set the rule produced.
     *
     * A recommendation that a person already decided is not raised again while
     * the data it was calculated from stays the same.
     *
     * @param  array<int, array<string, mixed>>  $items
     * @return array{creadas: int, actualizadas: int, vencidas: int}
     */
    public function sincronizar(TipoRecomendacion $tipo, array $items): array
    {
        return DB::transaction(function () use ($tipo, $items): array {
            $vigencia = now()->addHours($this->vigenciaHoras());
            $claves = array_column($items, 'clave');

            $nuevas = Recomendacion::query()->nuevas()->delTipo($tipo)->lockForUpdate()->get()->keyBy('clave');
            $decididas = Recomendacion::query()
                ->delTipo($tipo)
                ->whereIn('estado', [EstadoRecomendacion::Aceptada->value, EstadoRecomendacion::Descartada->value])
                ->whereIn('clave', $claves)
                ->get()
                ->groupBy('clave');

            $creadas = 0;
            $actualizadas = 0;

            foreach ($items as $item) {
                $datos = [...$item, 'tipo' => $tipo->value, 'vence_en' => $vigencia];
                $existente = $nuevas->get($item['clave']);

                if ($existente !== null) {
                    $existente->update($datos);
                    $actualizadas++;

                    continue;
                }

                $yaDecidida = ($decididas->get($item['clave']) ?? collect())
                    ->contains(fn (Recomendacion $decidida): bool => $decidida->firma === $item['firma']);

                if ($yaDecidida) {
                    continue;
                }

                Recomendacion::query()->create([...$datos, 'estado' => EstadoRecomendacion::Nueva->value]);
                $creadas++;
            }

            $vencidas = $nuevas
                ->reject(fn (Recomendacion $recomendacion): bool => in_array($recomendacion->clave, $claves, true))
                ->each(fn (Recomendacion $recomendacion) => $recomendacion->update(['estado' => EstadoRecomendacion::Vencida->value]))
                ->count();

            return ['creadas' => $creadas, 'actualizadas' => $actualizadas, 'vencidas' => $vencidas];
        });
    }

    /**
     * Keeps one live recommendation for an event that happened once (such as a
     * simulation), refreshing it when it already exists.
     *
     * @param  array<string, mixed>  $item
     */
    public function emitir(TipoRecomendacion $tipo, array $item): Recomendacion
    {
        $datos = [...$item, 'tipo' => $tipo->value, 'vence_en' => now()->addHours($this->vigenciaHoras())];

        $existente = Recomendacion::query()->nuevas()->delTipo($tipo)->where('clave', $item['clave'])->first();

        if ($existente !== null) {
            $existente->update($datos);

            return $existente;
        }

        return Recomendacion::query()->create([...$datos, 'estado' => EstadoRecomendacion::Nueva->value]);
    }

    /**
     * Expires the live recommendations whose validity ended.
     */
    public function vencerCaducadas(): int
    {
        return Recomendacion::query()
            ->nuevas()
            ->where('vence_en', '<', now())
            ->update(['estado' => EstadoRecomendacion::Vencida->value, 'updated_at' => now()]);
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    public function aplicar(Usuario $actor, Recomendacion $recomendacion, array $datos, ?string $direccionIp = null): void
    {
        $vencer = false;

        try {
            DB::transaction(function () use ($actor, $recomendacion, $datos, $direccionIp, &$vencer): void {
                $recomendacion = $this->bloquearNueva($recomendacion, $vencer);
                $aplicador = $this->aplicadorDe($recomendacion->tipo);

                $firma = $aplicador->firmaVigente($recomendacion);

                if ($firma === null || $firma !== $recomendacion->firma) {
                    $vencer = true;

                    throw ValidationException::withMessages([
                        'recomendacion' => 'Los datos cambiaron desde que se calculó la recomendación. Recalculala antes de aplicarla.',
                    ]);
                }

                $aplicador->aplicar($actor, $recomendacion, $datos, $direccionIp);

                $recomendacion->update([
                    'estado' => EstadoRecomendacion::Aceptada->value,
                    'decidida_por' => $actor->id,
                    'decidida_en' => now(),
                ]);

                $this->auditoria->registrarEvento(
                    $actor->id,
                    'aplicar_recomendacion',
                    ['estado' => EstadoRecomendacion::Nueva->value],
                    ['estado' => EstadoRecomendacion::Aceptada->value, 'tipo' => $recomendacion->tipo->value, 'clave' => $recomendacion->clave],
                    $direccionIp,
                    Recomendacion::class,
                    $recomendacion->id,
                );
            });
        } catch (ValidationException $excepcion) {
            $this->vencerSiCorresponde($recomendacion, $vencer);

            throw $excepcion;
        }
    }

    public function descartar(
        Usuario $actor,
        Recomendacion $recomendacion,
        ?string $motivo,
        ?string $detalle,
        ?string $direccionIp = null,
    ): void {
        if ($motivo !== null && ! in_array($motivo, MotivoDescarteRecomendacion::values(), true)) {
            throw ValidationException::withMessages(['motivo' => 'El motivo del descarte no es válido.']);
        }

        $vencer = false;

        try {
            DB::transaction(function () use ($actor, $recomendacion, $motivo, $detalle, $direccionIp, &$vencer): void {
                $recomendacion = $this->bloquearNueva($recomendacion, $vencer);

                $recomendacion->update([
                    'estado' => EstadoRecomendacion::Descartada->value,
                    'decidida_por' => $actor->id,
                    'decidida_en' => now(),
                    'motivo_descarte' => $motivo,
                    'detalle_descarte' => $detalle,
                ]);

                $this->auditoria->registrarEvento(
                    $actor->id,
                    'descartar_recomendacion',
                    ['estado' => EstadoRecomendacion::Nueva->value],
                    ['estado' => EstadoRecomendacion::Descartada->value, 'motivo' => $motivo, 'detalle' => $detalle, 'clave' => $recomendacion->clave],
                    $direccionIp,
                    Recomendacion::class,
                    $recomendacion->id,
                );
            });
        } catch (ValidationException $excepcion) {
            $this->vencerSiCorresponde($recomendacion, $vencer);

            throw $excepcion;
        }
    }

    /**
     * The expiry is saved after the rollback; inside the transaction it would
     * be undone together with the failed operation.
     */
    private function vencerSiCorresponde(Recomendacion $recomendacion, bool $vencer): void
    {
        if ($vencer) {
            Recomendacion::query()->whereKey($recomendacion->getKey())->update(['estado' => EstadoRecomendacion::Vencida->value]);
        }
    }

    private function bloquearNueva(Recomendacion $recomendacion, bool &$vencer): Recomendacion
    {
        $bloqueada = Recomendacion::query()->whereKey($recomendacion->getKey())->lockForUpdate()->firstOrFail();

        if ($bloqueada->estado !== EstadoRecomendacion::Nueva) {
            throw ValidationException::withMessages([
                'estado' => 'La recomendación ya no está vigente.',
            ]);
        }

        if ($bloqueada->vence_en->isPast()) {
            $vencer = true;

            throw ValidationException::withMessages([
                'estado' => 'La recomendación venció. Recalculala para ver una vigente.',
            ]);
        }

        return $bloqueada;
    }

    private function aplicadorDe(TipoRecomendacion $tipo): AplicadorDeRecomendacion
    {
        foreach ($this->aplicadores as $aplicador) {
            if ($aplicador->tipo() === $tipo) {
                return $aplicador;
            }
        }

        throw ValidationException::withMessages([
            'recomendacion' => 'Este tipo de recomendación todavía no se puede aplicar.',
        ]);
    }

    /**
     * @return array<int, string>
     */
    private function tiposQueDecide(Usuario $actor): array
    {
        return collect(TipoRecomendacion::cases())
            ->filter(fn (TipoRecomendacion $tipo): bool => $actor->can($tipo->permisoParaDecidir()))
            ->map(fn (TipoRecomendacion $tipo): string => $tipo->value)
            ->values()
            ->all();
    }

    private function vigenciaHoras(): int
    {
        $valor = $this->parametros->parametro('predictivo_reco_vigencia_horas');

        return max(1, $valor !== null ? (int) $valor : 24);
    }
}
