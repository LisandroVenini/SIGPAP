<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('ordenes_de_produccion')
            ->where('estado', 'Pendiente')
            ->update(['estado' => 'Pendiente de asignación']);

        Schema::table('ordenes_de_produccion', function ($table): void {
            $table->string('estado')->default('Pendiente de asignación')->change();
        });
    }

    public function down(): void
    {
        DB::table('ordenes_de_produccion')
            ->where('estado', 'Pendiente de asignación')
            ->update(['estado' => 'Pendiente']);

        Schema::table('ordenes_de_produccion', function ($table): void {
            $table->string('estado')->default('Pendiente')->change();
        });
    }
};
