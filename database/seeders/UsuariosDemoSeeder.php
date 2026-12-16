<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Usuarios de prueba. Solo se cargan en el entorno local (ver DatabaseSeeder).
 * Contraseña de todos: "password".
 */
class UsuariosDemoSeeder extends Seeder
{
    public function run(): void
    {
        $usuarios = [
            ['Administrador', 'admin@estudiopro.test', 'admin'],
            ['Prof. Carlos Díaz', 'profesor@estudiopro.test', 'profesor'],
            ['Lucía Fernández', 'alumno@estudiopro.test', 'alumno'],
        ];

        foreach ($usuarios as [$nombre, $email, $rol]) {
            $usuario = User::firstOrCreate(
                ['email' => $email],
                ['name' => $nombre, 'password' => 'password', 'email_verified_at' => now(), 'trial_hasta' => $rol === 'alumno' ? now()->addDays(30) : null],
            );
            $usuario->syncRoles([$rol]);
        }
    }
}
