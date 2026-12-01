<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            UsuarioSeeder::class,
            // A ordem importa: animal precisa de tutor; consulta precisa de animal e veterinário.
            TutorSeeder::class,
            AnimalSeeder::class,
            ConsultaSeeder::class,
        ]);
    }
}
