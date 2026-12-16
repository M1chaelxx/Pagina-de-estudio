<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lecciones', function (Blueprint $table) {
            $table->string('video_archivo')->nullable()->after('video_id');
            $table->string('video_nombre')->nullable()->after('video_archivo');
            $table->unsignedBigInteger('video_tamano')->nullable()->after('video_nombre');
        });
    }

    public function down(): void
    {
        Schema::table('lecciones', function (Blueprint $table) {
            $table->dropColumn(['video_archivo', 'video_nombre', 'video_tamano']);
        });
    }
};
