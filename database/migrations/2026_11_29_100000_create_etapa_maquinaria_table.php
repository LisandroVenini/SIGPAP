<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('etapa_maquinaria', function (Blueprint $table) {
            $table->foreignId('etapa_id')->constrained('etapas')->cascadeOnDelete();
            $table->foreignId('maquinaria_id')->constrained('maquinarias')->cascadeOnDelete();
            $table->primary(['etapa_id', 'maquinaria_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('etapa_maquinaria');
    }
};
