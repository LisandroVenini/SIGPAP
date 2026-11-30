<?php

namespace App\Modules\Inventario\Services;

use App\Modules\Auditoria\Services\AuditoriaService;
use App\Modules\Inventario\Enums\EstadoArticulo;
use App\Modules\Inventario\Enums\EstadoReserva;
use App\Modules\Inventario\Enums\OrigenArticulo;
use App\Modules\Inventario\Enums\TipoArticulo;
use App\Modules\Inventario\Models\Articulo;
use App\Modules\Inventario\Models\MovimientoDeStock;
use App\Modules\Inventario\Models\Reserva;
use App\Modules\Inventario\Models\UnidadDeMedida;
use App\Modules\Inventario\Queries\ArticulosQuery;
use App\Modules\Inventario\Queries\DashboardInventarioQuery;
use App\Modules\Produccion\Services\GestionOrdenesDeProduccionService;
use App\Modules\Usuarios\Models\Usuario;
use App\Modules\Usuarios\Services\UsuariosService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class GestionArticulosService
{
    public function __construct(
        private readonly AuditoriaService $auditoria,
        private readonly ArticulosQuery $query,
        private readonly DashboardInventarioQuery $dashboard,
        private readonly UsuariosService $usuarios,
    ) {}

    public function puedeGestionar(Usuario $actor): bool
    {
        return $this->usuarios->autorizar($actor, 'inventario.gestionar');
    }

    /**
     * @param  array{buscar?: string|null, tipo?: string|null, estado?: string|null}  $filtros
     */
    public function listar(array $filtros = []): LengthAwarePaginator
    {
        return $this->query->listar($filtros);
    }

    /**
     * @return array{total: int, activos: int, inactivos: int}
     */
    public function resumen(): array
    {
        return $this->query->resumen();
    }

    /**
     * Inventory indicators for the dashboard.
     *
     * @return array{activos: int, bajo_minimo: int, comprometido: float}
     */
    public function resumenDashboard(): array
    {
        return [
            ...$this->dashboard->articulos(),
            'comprometido' => $this->dashboard->comprometido(),
        ];
    }

    /**
     * @return Collection<int, UnidadDeMedida>
     */
    public function unidades(): Collection
    {
        return UnidadDeMedida::query()->orderBy('nombre')->get(['id', 'nombre', 'permite_decimales']);
    }

    /**
     * @return Collection<int, array{id: int, codigo_sku: string, descripcion: string, unidad: string|null, permite_decimales: bool}>
     */
    public function productosTerminadosFabricados(?string $buscar = null): Collection
    {
        return Articulo::query()
            ->productoTerminadoFabricado()
            ->when($buscar, fn ($query, string $buscar) => $query->buscar($buscar))
            ->with('unidadDeMedida')
            ->orderBy('descripcion')
            ->get()
            ->map(fn (Articulo $articulo): array => $this->resumenDeArticulo($articulo));
    }

    /**
     * @return array{id: int, codigo_sku: string, descripcion: string, unidad: string|null, permite_decimales: bool}|null
     */
    public function productoTerminadoFabricado(int $id): ?array
    {
        $articulo = Articulo::query()
            ->productoTerminadoFabricado()
            ->with('unidadDeMedida')
            ->whereKey($id)
            ->first();

        return $articulo === null ? null : $this->resumenDeArticulo($articulo);
    }

    /**
     * @param  array{codigo_sku: string, descripcion: string, tipo: string, origen?: string|null, unidad_de_medida_id: int, stock_minimo?: float|string|null, stock_maximo?: float|string|null, fecha_vencimiento?: string|null}  $datos
     */
    public function crear(Usuario $actor, array $datos, ?string $direccionIp = null): Articulo
    {
        return DB::transaction(function () use ($actor, $datos, $direccionIp): Articulo {
            $articulo = Articulo::create([
                'codigo_sku' => $datos['codigo_sku'],
                'descripcion' => $datos['descripcion'],
                'tipo' => $datos['tipo'],
                'origen' => $this->origenPara($datos),
                'unidad_de_medida_id' => $datos['unidad_de_medida_id'],
                'stock_fisico' => 0,
                'stock_minimo' => $datos['stock_minimo'] ?? null,
                'stock_maximo' => $datos['stock_maximo'] ?? null,
                'fecha_vencimiento' => $datos['fecha_vencimiento'] ?? null,
                'estado' => EstadoArticulo::Activo->value,
            ]);

            $this->auditoria->registrarEvento(
                $actor->id,
                'crear_articulo',
                null,
                ['codigo_sku' => $articulo->codigo_sku, 'tipo' => $articulo->tipo],
                $direccionIp,
                Articulo::class,
                $articulo->id,
            );

            return $articulo;
        });
    }

    /**
     * @param  array{descripcion: string, tipo: string, origen?: string|null, unidad_de_medida_id: int, stock_minimo?: float|string|null, stock_maximo?: float|string|null, fecha_vencimiento?: string|null}  $datos
     */
    public function actualizar(Usuario $actor, Articulo $articulo, array $datos, ?string $direccionIp = null): Articulo
    {
        return DB::transaction(function () use ($actor, $articulo, $datos, $direccionIp): Articulo {
            $anterior = [
                'descripcion' => $articulo->descripcion,
                'tipo' => $articulo->tipo,
                'origen' => $articulo->origen,
                'unidad_de_medida_id' => $articulo->unidad_de_medida_id,
                'stock_minimo' => $articulo->stock_minimo,
                'stock_maximo' => $articulo->stock_maximo,
                'fecha_vencimiento' => $articulo->fecha_vencimiento?->toDateString(),
            ];

            $nuevoOrigen = $this->origenPara($datos);
            $cambiaClasificacion = $datos['tipo'] !== $articulo->tipo || $nuevoOrigen !== $articulo->origen;
            $tieneHistorial = $this->tieneHistorial($articulo);

            if ($cambiaClasificacion && $tieneHistorial) {
                throw ValidationException::withMessages([
                    'tipo' => 'No se puede cambiar el tipo ni el origen de un artículo con historial de producción o stock.',
                ]);
            }

            $cambiaUnidad = (int) $datos['unidad_de_medida_id'] !== (int) $articulo->unidad_de_medida_id;

            if ($cambiaUnidad && $tieneHistorial) {
                throw ValidationException::withMessages([
                    'unidad_de_medida_id' => 'No se puede cambiar la unidad de medida de un artículo con historial de producción o stock.',
                ]);
            }

            $articulo->update([
                'descripcion' => $datos['descripcion'],
                'tipo' => $datos['tipo'],
                'origen' => $nuevoOrigen,
                'unidad_de_medida_id' => $datos['unidad_de_medida_id'],
                'stock_minimo' => $datos['stock_minimo'] ?? null,
                'stock_maximo' => $datos['stock_maximo'] ?? null,
                'fecha_vencimiento' => array_key_exists('fecha_vencimiento', $datos)
                    ? ($datos['fecha_vencimiento'] ?: null)
                    : $articulo->fecha_vencimiento?->toDateString(),
            ]);

            $this->auditoria->registrarEvento(
                $actor->id,
                'actualizar_articulo',
                $anterior,
                [
                    'descripcion' => $articulo->descripcion,
                    'tipo' => $articulo->tipo,
                    'origen' => $articulo->origen,
                    'unidad_de_medida_id' => $articulo->unidad_de_medida_id,
                    'stock_minimo' => $articulo->stock_minimo,
                    'stock_maximo' => $articulo->stock_maximo,
                    'fecha_vencimiento' => $articulo->fecha_vencimiento?->toDateString(),
                ],
                $direccionIp,
                Articulo::class,
                $articulo->id,
            );

            return $articulo;
        });
    }

    public function cambiarEstado(Usuario $actor, Articulo $articulo, bool $confirmar = false, ?string $direccionIp = null): Articulo
    {
        return DB::transaction(function () use ($actor, $articulo, $confirmar, $direccionIp): Articulo {
            $articulo = Articulo::query()
                ->whereKey($articulo->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $nuevoEstado = $articulo->estado === EstadoArticulo::Activo->value
                ? EstadoArticulo::Inactivo->value
                : EstadoArticulo::Activo->value;

            if ($nuevoEstado === EstadoArticulo::Inactivo->value) {
                $tieneReservas = Reserva::query()
                    ->where('articulo_id', $articulo->id)
                    ->where('estado', EstadoReserva::Vigente->value)
                    ->exists();

                if ($tieneReservas) {
                    throw ValidationException::withMessages([
                        'estado' => 'El artículo tiene reservas vigentes. Liberá o consumí esas reservas antes de darlo de baja.',
                    ]);
                }

                if (app(GestionOrdenesDeProduccionService::class)->tieneOrdenesActivasParaArticulo($articulo->id)) {
                    throw ValidationException::withMessages([
                        'estado' => 'El artículo está en órdenes de producción activas. Cerralas o anulalas antes de darlo de baja.',
                    ]);
                }

                if ((float) $articulo->stock_fisico > 0 && ! $confirmar) {
                    throw ValidationException::withMessages([
                        'confirmar' => 'El artículo tiene stock físico. Confirmá la baja para continuar.',
                    ]);
                }
            }

            $anterior = ['estado' => $articulo->estado];

            $articulo->estado = $nuevoEstado;
            $articulo->save();

            $this->auditoria->registrarEvento(
                $actor->id,
                'cambiar_estado_articulo',
                $anterior,
                ['estado' => $articulo->estado],
                $direccionIp,
                Articulo::class,
                $articulo->id,
            );

            return $articulo;
        });
    }

    /**
     * @return Collection<int, array{id: int, codigo_sku: string, descripcion: string, unidad: string|null, permite_decimales: bool}>
     */
    public function insumosDisponibles(?string $buscar = null): Collection
    {
        return Articulo::query()
            ->insumoActivo()
            ->when($buscar, fn ($query, string $buscar) => $query->buscar($buscar))
            ->with('unidadDeMedida')
            ->orderBy('descripcion')
            ->get()
            ->map(fn (Articulo $articulo): array => $this->resumenDeArticulo($articulo));
    }

    /**
     * Resolve several articles by their SKU.
     *
     * @param  array<int, string>  $skus
     * @return array<string, array{id: int, codigo_sku: string, descripcion: string, unidad: string|null, permite_decimales: bool}>
     */
    public function porSku(array $skus): array
    {
        if ($skus === []) {
            return [];
        }

        return Articulo::query()
            ->whereIn('codigo_sku', $skus)
            ->with('unidadDeMedida')
            ->get()
            ->mapWithKeys(fn (Articulo $articulo): array => [
                $articulo->codigo_sku => $this->resumenDeArticulo($articulo),
            ])
            ->all();
    }

    /**
     * @param  array<int, int>  $ids
     * @return array<int, array{id: int, codigo_sku: string, descripcion: string, unidad: string|null, permite_decimales: bool}>
     */
    public function resumenesDeArticulos(array $ids): array
    {
        return Articulo::query()
            ->whereKey($ids)
            ->with('unidadDeMedida')
            ->get()
            ->mapWithKeys(fn (Articulo $articulo): array => [
                $articulo->id => $this->resumenDeArticulo($articulo),
            ])
            ->all();
    }

    /**
     * @return array<int, int>
     */
    public function idsQueCoinciden(string $texto): array
    {
        return Articulo::query()
            ->buscar($texto)
            ->orderBy('descripcion')
            ->limit(200)
            ->pluck('id')
            ->all();
    }

    /**
     * @return array{id: int, codigo_sku: string, descripcion: string, unidad: string|null, permite_decimales: bool}
     */
    private function resumenDeArticulo(Articulo $articulo): array
    {
        return [
            'id' => $articulo->id,
            'codigo_sku' => $articulo->codigo_sku,
            'descripcion' => $articulo->descripcion,
            'unidad' => $articulo->unidadDeMedida?->nombre,
            'permite_decimales' => $articulo->unidadDeMedida?->permite_decimales ?? true,
        ];
    }

    /**
     * @param  array{tipo: string, origen?: string|null}  $datos
     */
    private function tieneHistorial(Articulo $articulo): bool
    {
        return MovimientoDeStock::query()->where('articulo_id', $articulo->id)->exists()
            || Reserva::query()->where('articulo_id', $articulo->id)->exists()
            || app(GestionOrdenesDeProduccionService::class)->tieneHistorialParaArticulo($articulo->id);
    }

    private function origenPara(array $datos): ?string
    {
        if ($datos['tipo'] !== TipoArticulo::ProductoTerminado->value) {
            return null;
        }

        $origen = $datos['origen'] ?? null;

        return $origen !== null && in_array($origen, OrigenArticulo::values(), true)
            ? $origen
            : null;
    }
}
