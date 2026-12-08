<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('planes', function (Blueprint $table) {
            $table->id();
            $table->string('clave')->unique();           // mensual, anual
            $table->string('nombre');
            $table->unsignedInteger('precio');           // en pesos argentinos
            $table->unsignedTinyInteger('meses');        // cada cuántos meses se cobra
            $table->boolean('activo')->default(true);
            $table->unsignedInteger('orden')->default(0);
            $table->timestamps();
        });

        // Planes iniciales (los precios se editan después desde el panel de administración).
        DB::table('planes')->insert([
            ['clave' => 'mensual', 'nombre' => 'Mensual', 'precio' => (int) config('estudio.planes.mensual.precio', 5990), 'meses' => 1, 'activo' => true, 'orden' => 1, 'created_at' => now(), 'updated_at' => now()],
            ['clave' => 'anual', 'nombre' => 'Anual', 'precio' => (int) config('estudio.planes.anual.precio', 59900), 'meses' => 12, 'activo' => true, 'orden' => 2, 'created_at' => now(), 'updated_at' => now()],
        ]);

        Schema::create('suscripciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('plan_id')->constrained('planes');
            $table->string('mp_preapproval_id')->nullable()->unique();
            $table->string('estado')->default('pendiente'); // pendiente, activa, pausada, cancelada
            $table->string('mp_estado')->nullable();        // estado tal como lo informa Mercado Pago
            $table->unsignedInteger('monto');               // precio al momento de suscribirse
            $table->timestamp('acceso_hasta')->nullable();  // hasta cuándo está pagado
            $table->timestamp('proximo_cobro')->nullable();
            $table->timestamp('cancelada_en')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'estado']);
        });

        Schema::create('pagos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('suscripcion_id')->constrained('suscripciones')->cascadeOnDelete();
            $table->string('mp_pago_autorizado_id')->unique();
            $table->string('mp_pago_id')->nullable();
            $table->unsignedInteger('monto');
            $table->string('estado');                       // aprobado, rechazado, pendiente
            $table->timestamp('pagado_en')->nullable();
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('trial_hasta')->nullable();
            $table->timestamp('acceso_cortesia_hasta')->nullable();
        });

        // Quienes ya tenían cuenta reciben su período de prueba a partir de hoy.
        DB::table('users')->whereNull('trial_hasta')->update(['trial_hasta' => now()->addDays((int) config('estudio.dias_de_prueba', 7))]);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['trial_hasta', 'acceso_cortesia_hasta']);
        });
        Schema::dropIfExists('pagos');
        Schema::dropIfExists('suscripciones');
        Schema::dropIfExists('planes');
    }
};
