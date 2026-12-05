<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('materias', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profesor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('nombre');
            $table->string('slug')->unique();
            $table->text('descripcion')->nullable();
            $table->string('icono', 16)->default('📚');
            $table->boolean('publicada')->default(false);
            $table->unsignedInteger('orden')->default(0);
            $table->timestamps();
        });

        Schema::create('lecciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('materia_id')->constrained('materias')->cascadeOnDelete();
            $table->string('titulo');
            $table->text('descripcion')->nullable();
            $table->unsignedInteger('orden')->default(0);
            // ID del video en Cloudflare Stream (se conecta en la Etapa 6).
            $table->string('video_id')->nullable();
            $table->unsignedSmallInteger('duracion_minutos')->nullable();
            $table->boolean('es_gratis')->default(false);
            $table->boolean('publicada')->default(false);
            $table->timestamps();
        });

        Schema::create('ejercicios', function (Blueprint $table) {
            $table->id();
            $table->foreignId('leccion_id')->constrained('lecciones')->cascadeOnDelete();
            $table->string('titulo');
            $table->longText('enunciado')->nullable();
            $table->string('dificultad')->default('media');
            $table->json('archivos')->nullable();
            $table->unsignedInteger('orden')->default(0);
            $table->boolean('publicado')->default(false);
            $table->timestamps();
        });

        Schema::create('documentos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('materia_id')->constrained('materias')->cascadeOnDelete();
            $table->string('titulo');
            $table->text('descripcion')->nullable();
            $table->string('archivo');
            $table->string('nombre_original')->nullable();
            $table->unsignedBigInteger('tamano')->nullable();
            $table->boolean('publicado')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('documentos');
        Schema::dropIfExists('ejercicios');
        Schema::dropIfExists('lecciones');
        Schema::dropIfExists('materias');
    }
};
