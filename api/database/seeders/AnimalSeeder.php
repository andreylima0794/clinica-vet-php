<?php

namespace Database\Seeders;

use App\Models\Animal;
use App\Models\Tutor;
use Illuminate\Database\Seeder;

/**
 * Animais de exemplo, ligados aos tutores do TutorSeeder pelo CPF.
 * O tutor Carlos Pereira (98765432100) fica sem animais de propósito,
 * para testar a exclusão de tutor.
 */
class AnimalSeeder extends Seeder
{
    public function run(): void
    {
        $animais = [
            ['cpf' => '52998224725', 'nome' => 'Rex', 'especie' => 'Cachorro', 'raca' => 'SRD', 'data_nascimento' => '2020-03-15', 'peso' => 18.5],
            ['cpf' => '52998224725', 'nome' => 'Mimi', 'especie' => 'Gato', 'raca' => 'Siamês', 'data_nascimento' => '2022-07-01', 'peso' => 4.2],
            ['cpf' => '12345678909', 'nome' => 'Thor', 'especie' => 'Cachorro', 'raca' => 'Golden Retriever', 'data_nascimento' => '2019-11-20', 'peso' => 32],
            ['cpf' => '12345678909', 'nome' => 'Pipoca', 'especie' => 'Coelho', 'raca' => null, 'data_nascimento' => null, 'peso' => 1.8],
            ['cpf' => '45612378955', 'nome' => 'Luna', 'especie' => 'Gato', 'raca' => 'Persa', 'data_nascimento' => '2023-01-10', 'peso' => 3.6],
            ['cpf' => '45612378955', 'nome' => 'Bob', 'especie' => 'Cachorro', 'raca' => 'Beagle', 'data_nascimento' => '2021-05-05', 'peso' => 12.3],
        ];

        foreach ($animais as $dados) {
            $tutor = Tutor::where('cpf', $dados['cpf'])->firstOrFail();
            unset($dados['cpf']);

            Animal::updateOrCreate(
                ['tutor_id' => $tutor->id, 'nome' => $dados['nome']],
                $dados,
            );
        }
    }
}
