<?php

namespace App\Modules\Produccion\Services;

use App\Modules\Auditoria\Services\AuditoriaService;
use App\Modules\Produccion\Models\Etapa;
use App\Modules\Produccion\Models\Maquinaria;
use App\Modules\Produccion\Models\ParteDiario;
use App\Modules\Usuarios\Models\Usuario;
use App\Modules\Usuarios\Services\UsuariosService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class GestionEtapasService
{
    public function __construct(
        private readonly AuditoriaService $auditoria,
        private readonly UsuariosService $usuarios,
    ) {}

    public function puedeGestionar(Usuario $actor): bool
    {
        return $this->usuarios->autorizar($actor, 'produccion.gestionar');
    }

    /**
     * Machines that can be linked to a stage.
     *
     * @return array<int, array{id: int, nombre: string}>
     */
    public function opcionesDeMaquinaria(): array
    {
        return Maquinaria::query()
            ->orderBy('nombre')
            ->get(['id', 'nombre'])
            ->map(fn (Maquinaria $maquinaria): array => [
                'id' => $maquinaria->id,
                'nombre' => $maquinaria->nombre,
            ])
            ->all();
    }

    /**
     * @param  array{buscar?: string|null}  $filtros
     */
    public function listar(array $filtros = []): LengthAwarePaginator
    {
        return Etapa::query()
            ->withCount('asignacionesDeEtapa')
            ->with('maquinarias:id,nombre')
            ->when($filtros['buscar'] ?? null, fn ($query, string $buscar) => $query->buscar($buscar))
            ->orderBy('nombre')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Etapa $etapa) => [
                'id' => $etapa->id,
                'nombre' => $etapa->nombre,
                'descripcion' => $etapa->descripcion,
                'asignaciones' => $etapa->asignaciones_de_etapa_count,
                'maquinarias' => $etapa->maquinarias->sortBy('nombre')->map(fn ($maquinaria): array => [
                    'id' => $maquinaria->id,
                    'nombre' => $maquinaria->nombre,
                ])->values()->all(),
            ]);
    }

    /**
     * @param  array{nombre: string, descripcion?: string|null, maquinarias?: array<int, int>}  $datos
     */
    public function crear(Usuario $actor, array $datos, ?string $direccionIp = null): Etapa
    {
        return DB::transaction(function () use ($actor, $datos, $direccionIp): Etapa {
            try {
                $etapa = Etapa::create(Arr::only($datos, ['nombre', 'descripcion']));
            } catch (UniqueConstraintViolationException) {
                throw ValidationException::withMessages([
                    'nombre' => 'Ya existe una etapa con ese nombre.',
                ]);
            }

            $etapa->maquinarias()->sync($datos['maquinarias'] ?? []);

            $this->auditoria->registrarEvento(
                $actor->id,
                'crear_etapa',
                null,
                ['nombre' => $etapa->nombre, 'maquinarias' => $datos['maquinarias'] ?? []],
                $direccionIp,
                Etapa::class,
                $etapa->id,
            );

            return $etapa;
        });
    }

    /**
     * @param  array{nombre: string, descripcion?: string|null, maquinarias?: array<int, int>}  $datos
     */
    public function actualizar(Usuario $actor, Etapa $etapa, array $datos, ?string $direccionIp = null): Etapa
    {
        return DB::transaction(function () use ($actor, $etapa, $datos, $direccionIp): Etapa {
            $anterior = [
                'nombre' => $etapa->nombre,
                'descripcion' => $etapa->descripcion,
                'maquinarias' => $etapa->maquinarias()->pluck('maquinarias.id')->all(),
            ];

            try {
                $etapa->update(Arr::only($datos, ['nombre', 'descripcion']));
            } catch (UniqueConstraintViolationException) {
                throw ValidationException::withMessages([
                    'nombre' => 'Ya existe una etapa con ese nombre.',
                ]);
            }

            if (array_key_exists('maquinarias', $datos)) {
                $etapa->maquinarias()->sync($datos['maquinarias']);
            }

            $this->auditoria->registrarEvento(
                $actor->id,
                'actualizar_etapa',
                $anterior,
                $datos,
                $direccionIp,
                Etapa::class,
                $etapa->id,
            );

            return $etapa;
        });
    }

    public function eliminar(Usuario $actor, Etapa $etapa, ?string $direccionIp = null): void
    {
        DB::transaction(function () use ($actor, $etapa, $direccionIp): void {
            if (ParteDiario::query()->where('etapa_id', $etapa->id)->exists()) {
                throw ValidationException::withMessages([
                    'etapa' => 'La etapa tiene partes diarios registrados y no se puede eliminar.',
                ]);
            }

            if ($etapa->asignacionesDeEtapa()->exists()) {
                throw ValidationException::withMessages([
                    'etapa' => 'La etapa está asignada a uno o más productos. Desasignala antes de eliminarla.',
                ]);
            }

            $this->auditoria->registrarEvento(
                $actor->id,
                'eliminar_etapa',
                ['nombre' => $etapa->nombre],
                null,
                $direccionIp,
                Etapa::class,
                $etapa->id,
            );

            $etapa->delete();
        });
    }
}
