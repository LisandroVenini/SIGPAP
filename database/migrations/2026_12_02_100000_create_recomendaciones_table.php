<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recomendaciones', function (Blueprint $table) {
            $table->id();
            $table->string('tipo');
            $table->string('clave');
            $table->string('estado')->default('nueva');
            $table->string('urgencia');
            $table->string('titulo');
            $table->text('mensaje');
            $table->decimal('impacto_dias', 8, 2)->nullable();
            $table->json('accion')->nullable();
            $table->json('evidencia')->nullable();
            $table->string('firma');
            $table->foreignId('orden_de_produccion_id')->nullable()->constrained('ordenes_de_produccion')->nullOnDelete();
            $table->foreignId('articulo_id')->nullable()->constrained('articulos')->nullOnDelete();
            $table->foreignId('escenario_de_simulacion_id')->nullable()->constrained('escenarios_de_simulacion')->nullOnDelete();
            $table->timestamp('vence_en');
            $table->foreignId('decidida_por')->nullable()->constrained('usuarios')->nullOnDelete();
            $table->timestamp('decidida_en')->nullable();
            $table->string('motivo_descarte')->nullable();
            $table->text('detalle_descarte')->nullable();
            $table->timestamps();

            $table->index(['estado', 'tipo']);
        });

        // Two live recommendations with the same logical key can never coexist,
        // even when two evaluations run at the same time.
        DB::statement(
            "CREATE UNIQUE INDEX recomendaciones_clave_nueva_unique ON recomendaciones (clave) WHERE estado = 'nueva'",
        );
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS recomendaciones_clave_nueva_unique');
        Schema::dropIfExists('recomendaciones');
    }
};
