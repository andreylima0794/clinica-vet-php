<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            UsuarioSeeder::class,
            // Seeders de tutores, animais e consultas (frente do Davi) entram aqui.
        ]);
    }
}
