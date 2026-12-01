<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Usuários de teste, um por perfil. Senha de todos: senha1234
 * (apenas para ambiente de desenvolvimento e testes).
 */
class UsuarioSeeder extends Seeder
{
    public function run(): void
    {
        $usuarios = [
            ['name' => 'Administrador', 'email' => 'admin@clinica.test', 'perfil' => User::PERFIL_ADMIN],
            ['name' => 'Ana Atendente', 'email' => 'atendente@clinica.test', 'perfil' => User::PERFIL_ATENDENTE],
            ['name' => 'Dr. Carlos Veterinário', 'email' => 'vet@clinica.test', 'perfil' => User::PERFIL_VETERINARIO],
            ['name' => 'Dra. Beatriz Veterinária', 'email' => 'vet2@clinica.test', 'perfil' => User::PERFIL_VETERINARIO],
        ];

        foreach ($usuarios as $dados) {
            User::updateOrCreate(
                ['email' => $dados['email']],
                $dados + ['password' => 'senha1234', 'ativo' => true],
            );
        }
    }
}
