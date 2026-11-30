<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('controles_de_calidad', function (Blueprint $table) {
            $table->foreignId('etapa_id')->nullable()->after('parte_diario_id')->constrained('etapas')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('controles_de_calidad', function (Blueprint $table) {
            $table->dropConstrainedForeignId('etapa_id');
        });
    }
};
