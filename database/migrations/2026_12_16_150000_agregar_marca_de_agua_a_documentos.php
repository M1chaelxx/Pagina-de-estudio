<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('documentos', function (Blueprint $table) {
            $table->boolean('con_marca_agua')->default(true)->after('publicado');
            // null = no aplica o sin comprobar · true = se pudo estampar · false = no se pudo estampar (se entrega el original)
            $table->boolean('marca_agua_ok')->nullable()->after('con_marca_agua');
        });
    }

    public function down(): void
    {
        Schema::table('documentos', function (Blueprint $table) {
            $table->dropColumn(['con_marca_agua', 'marca_agua_ok']);
        });
    }
};
