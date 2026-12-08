<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(RoleSeeder::class);
        $this->call(PlanSeeder::class);

        if (app()->environment('local')) {
            $this->call(UsuariosDemoSeeder::class);
            $this->call(ContenidoDemoSeeder::class);
        }
    }
}
