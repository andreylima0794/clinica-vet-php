<?php

namespace Database\Seeders;

use App\Models\Animal;
use App\Models\Consulta;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Consultas de exemplo com os veterinários do UsuarioSeeder.
 * As datas são relativas ao dia em que o seeder roda: as agendadas ficam
 * sempre no futuro e as realizadas/canceladas no passado.
 *
 * Precisa rodar depois de UsuarioSeeder e AnimalSeeder.
 */
class ConsultaSeeder extends Seeder
{
    public function run(): void
    {
        $vet1 = User::where('email', 'vet@clinica.test')->firstOrFail();
        $vet2 = User::where('email', 'vet2@clinica.test')->firstOrFail();

        $consultas = [
            ['animal' => 'Rex', 'vet' => $vet1, 'quando' => now()->addDays(3)->setTime(9, 0), 'status' => Consulta::STATUS_AGENDADA, 'observacoes' => 'Vacina antirrábica.'],
            ['animal' => 'Mimi', 'vet' => $vet2, 'quando' => now()->addDays(3)->setTime(10, 30), 'status' => Consulta::STATUS_AGENDADA, 'observacoes' => null],
            ['animal' => 'Thor', 'vet' => $vet1, 'quando' => now()->addDays(7)->setTime(14, 0), 'status' => Consulta::STATUS_AGENDADA, 'observacoes' => 'Retorno: avaliar a pata traseira.'],
            ['animal' => 'Thor', 'vet' => $vet1, 'quando' => now()->subDays(20)->setTime(14, 0), 'status' => Consulta::STATUS_REALIZADA, 'observacoes' => 'Mancando da pata traseira esquerda. Anti-inflamatório por 5 dias.'],
            ['animal' => 'Luna', 'vet' => $vet2, 'quando' => now()->subDays(10)->setTime(16, 0), 'status' => Consulta::STATUS_REALIZADA, 'observacoes' => 'Check-up anual, tudo normal.'],
            ['animal' => 'Bob', 'vet' => $vet2, 'quando' => now()->subDays(2)->setTime(11, 0), 'status' => Consulta::STATUS_CANCELADA, 'observacoes' => 'Tutor desmarcou.'],
        ];

        foreach ($consultas as $dados) {
            Consulta::updateOrCreate(
                [
                    'animal_id' => Animal::where('nome', $dados['animal'])->firstOrFail()->id,
                    'veterinario_id' => $dados['vet']->id,
                    'data_hora' => $dados['quando']->format('Y-m-d H:i:s'),
                ],
                ['status' => $dados['status'], 'observacoes' => $dados['observacoes']],
            );
        }
    }
}
