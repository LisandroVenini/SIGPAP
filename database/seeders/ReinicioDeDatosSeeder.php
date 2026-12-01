<?php

namespace Database\Seeders;

use App\Modules\Produccion\Database\Seeders\HistorialProduccionSeeder;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Brings the database back to a known base, like `migrate:fresh --seed` but
 * without touching identities or configuration.
 *
 * It is schema-level tooling and deliberately lives outside the modules: it
 * truncates the transactional tables and re-seeds the base catalog, so users,
 * roles, parameters, alert rules and the audit trail survive and a logged-in
 * session stays open. Run it with `php artisan db:seed --class=ReinicioDeDatosSeeder`.
 */
class ReinicioDeDatosSeeder extends Seeder
{
    /**
     * Transactional tables, emptied together because every domain foreign key
     * is restrictive.
     *
     * @var array<int, string>
     */
    public const TABLAS_TRANSACCIONALES = [
        'alerta_lecturas',
        'alerta_rol',
        'alertas',
        'articulos',
        'asignaciones_de_etapa',
        'componentes_de_receta',
        'controles_de_calidad',
        'cotizaciones',
        'desempenos_de_proveedor',
        'escenarios_de_simulacion',
        'etapa_maquinaria',
        'etapas',
        'incidencias',
        'intervenciones_de_mantenimiento',
        'lineas_base_de_cronograma',
        'lineas_de_cotizacion',
        'lineas_de_orden_de_compra',
        'lineas_de_solicitud_de_cotizacion',
        'maquinarias',
        'movimientos_de_stock',
        'operarios',
        'orden_de_produccion_maquinaria',
        'orden_de_produccion_operario',
        'ordenes_de_compra',
        'ordenes_de_produccion',
        'partes_diarios',
        'planes_de_mantenimiento',
        'planificaciones_de_produccion',
        'proveedores',
        'recetas',
        'recomendaciones',
        'registros_de_prioridad',
        'reservas',
        'solicitud_de_cotizacion_proveedor',
        'solicitudes_de_cotizacion',
        'solicitudes_de_disponibilidad',
        'tasas_de_rendimiento',
    ];

    /**
     * Tables that hold configuration, identities or the append-only audit
     * trail, and therefore survive a reset.
     *
     * @var array<int, string>
     */
    public const TABLAS_CONSERVADAS = [
        'cache',
        'cache_locks',
        'eventos_de_auditoria',
        'failed_jobs',
        'feriados',
        'job_batches',
        'jobs',
        'migrations',
        'model_has_permissions',
        'model_has_roles',
        'parametros_globales',
        'password_reset_tokens',
        'permissions',
        'regla_de_alerta_rol',
        'reglas_de_alerta',
        'role_has_permissions',
        'roles',
        'sessions',
        'unidades_de_medida',
        'usuarios',
    ];

    /**
     * Parameters a scenario may change, restored to their default on every
     * reset so one scenario never leaks into the next.
     *
     * @var array<string, string>
     */
    private const PARAMETROS_DE_DEMO = [
        'predictivo_licitacion_automatica' => '0',
    ];

    /** Cache keys that describe the state of the data that is about to vanish. */
    private const CLAVES_DE_CACHE = ['recomendaciones.ultima_generacion'];

    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->command?->warn('ReinicioDeDatosSeeder omitido: solo corre en local/testing.');

            return;
        }

        DB::transaction(function (): void {
            DB::statement('TRUNCATE TABLE '.implode(', ', array_map(
                fn (string $tabla): string => '"'.$tabla.'"',
                self::TABLAS_TRANSACCIONALES,
            )));
        });

        foreach (self::PARAMETROS_DE_DEMO as $nombre => $valor) {
            DB::table('parametros_globales')->where('nombre', $nombre)->update(['valor' => $valor]);
        }

        foreach (self::CLAVES_DE_CACHE as $clave) {
            Cache::forget($clave);
        }

        $this->sembrarBase();
    }

    /**
     * Tables of the schema that neither list classifies, so a new migration
     * cannot silently escape the reset.
     *
     * @return array<int, string>
     */
    public function tablasSinClasificar(): array
    {
        $existentes = array_column(Schema::getTables(), 'name');

        return array_values(array_diff(
            $existentes,
            self::TABLAS_TRANSACCIONALES,
            self::TABLAS_CONSERVADAS,
        ));
    }

    /**
     * Base catalog plus two months of closed production history, so the
     * dashboards and the predictive module have something to learn from.
     */
    protected function sembrarBase(): void
    {
        $this->ejecutar(app(HistorialProduccionSeeder::class));
    }

    protected function ejecutar(Seeder $seeder): void
    {
        $seeder->setContainer(app());
        $seeder->__invoke();
    }
}
