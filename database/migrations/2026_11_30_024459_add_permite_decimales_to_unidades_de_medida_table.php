<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Units that measure a continuous magnitude and keep accepting decimals.
     *
     * @var array<int, string>
     */
    private const UNIDADES_CONTINUAS = ['Kilogramo', 'Gramo', 'Metro', 'Metro cuadrado', 'Litro', 'Mililitro'];

    public function up(): void
    {
        Schema::table('unidades_de_medida', function (Blueprint $table): void {
            $table->boolean('permite_decimales')->default(false);
        });

        DB::table('unidades_de_medida')
            ->whereIn(DB::raw('lower(nombre)'), array_map('mb_strtolower', self::UNIDADES_CONTINUAS))
            ->update(['permite_decimales' => true]);
    }

    public function down(): void
    {
        Schema::table('unidades_de_medida', function (Blueprint $table): void {
            $table->dropColumn('permite_decimales');
        });
    }
};
