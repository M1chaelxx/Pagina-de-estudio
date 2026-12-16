<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('avisos_por_correo')->default(true);
            $table->timestamp('aviso_fin_prueba_en')->nullable();
        });

        Schema::table('lecciones', function (Blueprint $table) {
            $table->timestamp('aviso_enviado_en')->nullable();
        });

        // Las cuentas que ya existían se consideran verificadas, para no dejar a nadie afuera.
        DB::table('users')->whereNull('email_verified_at')->update(['email_verified_at' => now()]);
        // Las clases ya publicadas no vuelven a avisarse.
        DB::table('lecciones')->where('publicada', true)->update(['aviso_enviado_en' => now()]);
    }

    public function down(): void
    {
        Schema::table('lecciones', fn (Blueprint $table) => $table->dropColumn('aviso_enviado_en'));
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['avisos_por_correo', 'aviso_fin_prueba_en']));
    }
};
