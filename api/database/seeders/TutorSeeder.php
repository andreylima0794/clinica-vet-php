<?php

namespace Database\Seeders;

use App\Models\Tutor;
use Illuminate\Database\Seeder;

/**
 * Tutores de exemplo (CPFs fictícios, mas com dígitos verificadores válidos).
 * updateOrCreate: rodar o seeder de novo não duplica os registros.
 */
class TutorSeeder extends Seeder
{
    public function run(): void
    {
        $tutores = [
            [
                'nome' => 'João da Silva', 'cpf' => '52998224725', 'telefone' => '(42) 99999-1234',
                'cep' => '84010-000', 'logradouro' => 'Rua XV de Novembro', 'numero' => '120',
                'complemento' => 'Apto 302', 'bairro' => 'Centro', 'cidade' => 'Ponta Grossa', 'estado' => 'PR',
            ],
            [
                'nome' => 'Maria Oliveira', 'cpf' => '12345678909', 'telefone' => '(42) 98888-4321',
                'cep' => '84030-320', 'logradouro' => 'Avenida Carlos Cavalcanti', 'numero' => '4748',
                'complemento' => null, 'bairro' => 'Uvaranas', 'cidade' => 'Ponta Grossa', 'estado' => 'PR',
            ],
            [
                'nome' => 'Carlos Pereira', 'cpf' => '98765432100', 'telefone' => null,
                'cep' => '84165-000', 'logradouro' => 'Rua Coronel Jorge Marcondes', 'numero' => '55',
                'complemento' => 'Casa', 'bairro' => 'Centro', 'cidade' => 'Castro', 'estado' => 'PR',
            ],
            [
                'nome' => 'Fernanda Costa', 'cpf' => '45612378955', 'telefone' => '(41) 3333-2222',
                'cep' => '80020-000', 'logradouro' => 'Rua das Flores', 'numero' => '10',
                'complemento' => null, 'bairro' => 'Centro', 'cidade' => 'Curitiba', 'estado' => 'PR',
            ],
        ];

        foreach ($tutores as $dados) {
            Tutor::updateOrCreate(['cpf' => $dados['cpf']], $dados);
        }
    }
}
