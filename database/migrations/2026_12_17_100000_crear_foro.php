<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('foro_hilos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('materia_id')->constrained('materias')->cascadeOnDelete();
            $table->foreignId('leccion_id')->nullable()->constrained('lecciones')->nullOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('titulo', 150);
            $table->text('cuerpo');
            $table->boolean('fijado')->default(false);
            $table->boolean('cerrado')->default(false);
            $table->boolean('oculto')->default(false);
            $table->unsignedBigInteger('solucion_id')->nullable(); // respuesta marcada como solución
            $table->timestamp('resuelto_en')->nullable();
            $table->unsignedInteger('reportes')->default(0);
            $table->timestamp('ultima_actividad_en')->useCurrent();
            $table->timestamps();

            $table->index(['materia_id', 'fijado', 'ultima_actividad_en']);
        });

        Schema::create('foro_respuestas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hilo_id')->constrained('foro_hilos')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->text('cuerpo');
            $table->boolean('oculta')->default(false);
            $table->unsignedInteger('reportes')->default(0);
            $table->timestamps();
        });

        Schema::create('foro_reportes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('tipo', 20); // hilo | respuesta
            $table->unsignedBigInteger('objetivo_id');
            $table->timestamps();

            $table->unique(['user_id', 'tipo', 'objetivo_id']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->boolean('foro_silenciado')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('foro_silenciado'));
        Schema::dropIfExists('foro_reportes');
        Schema::dropIfExists('foro_respuestas');
        Schema::dropIfExists('foro_hilos');
    }
};
