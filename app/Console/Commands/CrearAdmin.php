<?php

namespace App\Console\Commands;

use App\Models\User;
use Database\Seeders\PlanSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class CrearAdmin extends Command
{
    protected $signature = 'estudio:crear-admin {email? : Correo de la cuenta} {--nombre= : Nombre de la persona}';

    protected $description = 'Crea (o convierte en administrador) una cuenta. Sirve para el primer ingreso en el servidor, sin usuarios de demostración.';

    public function handle(): int
    {
        // Los roles y los planes son imprescindibles; son seguros de repetir.
        $this->callSilent('db:seed', ['--class' => RoleSeeder::class, '--force' => true]);
        $this->callSilent('db:seed', ['--class' => PlanSeeder::class, '--force' => true]);

        $email = $this->argument('email') ?: $this->ask('Correo del administrador');
        $existente = User::where('email', $email)->first();

        if ($existente) {
            $existente->syncRoles(['admin']);
            $existente->forceFill(['email_verified_at' => $existente->email_verified_at ?? now()])->save();
            $this->info("La cuenta {$email} ya existía: ahora es administradora.");

            return self::SUCCESS;
        }

        $nombre = $this->option('nombre') ?: $this->ask('Nombre');
        $clave = $this->secret('Contraseña (mínimo 12 caracteres, la que escribas no se ve)');

        $validador = Validator::make(
            ['name' => $nombre, 'email' => $email, 'password' => $clave],
            ['name' => ['required', 'string', 'max:255'], 'email' => ['required', 'email', 'max:255'], 'password' => ['required', Password::min(12)]],
        );

        if ($validador->fails()) {
            foreach ($validador->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        if ($clave !== $this->secret('Repite la contraseña')) {
            $this->error('Las contraseñas no coinciden.');

            return self::FAILURE;
        }

        $usuario = User::create(['name' => $nombre, 'email' => $email, 'password' => $clave]);
        $usuario->forceFill(['email_verified_at' => now()])->save();
        $usuario->assignRole('admin');

        $this->info("Listo: {$email} ya puede ingresar como administrador.");

        return self::SUCCESS;
    }
}
