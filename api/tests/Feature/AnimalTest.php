<?php

namespace Tests\Feature;

use App\Models\Animal;
use App\Models\Consulta;
use App\Models\Tutor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AnimalTest extends TestCase
{
    use RefreshDatabase;

    private Tutor $tutor;

    protected function setUp(): void
    {
        parent::setUp();
        Sanctum::actingAs(User::factory()->create());

        $this->tutor = Tutor::create([
            'nome' => 'João da Silva', 'cpf' => '52998224725', 'cep' => '84010-000',
            'logradouro' => 'Rua XV de Novembro', 'numero' => '120', 'bairro' => 'Centro',
            'cidade' => 'Ponta Grossa', 'estado' => 'PR',
        ]);
    }

    private function dadosValidos(array $extra = []): array
    {
        return array_merge([
            'tutor_id' => $this->tutor->id,
            'nome' => 'Rex',
            'especie' => 'Cachorro',
            'raca' => 'SRD',
            'data_nascimento' => now()->subYears(3)->format('Y-m-d'),
            'peso' => 18.5,
        ], $extra);
    }

    public function test_cria_animal_com_tutor_e_idade(): void
    {
        $this->postJson('/api/animais', $this->dadosValidos())
            ->assertStatus(201)
            ->assertJsonPath('data.nome', 'Rex')
            ->assertJsonPath('data.peso', '18.50')
            ->assertJsonPath('data.idade', '3 anos')
            ->assertJsonPath('data.tutor.nome', 'João da Silva');
    }

    public function test_peso_precisa_ser_positivo(): void
    {
        $this->postJson('/api/animais', $this->dadosValidos(['peso' => -2]))
            ->assertStatus(422)
            ->assertJsonPath('errors.peso.0', 'O peso deve ser maior que zero.');

        $this->postJson('/api/animais', $this->dadosValidos(['peso' => 0]))->assertStatus(422);
    }

    public function test_data_de_nascimento_nao_pode_ser_futura(): void
    {
        $this->postJson('/api/animais', $this->dadosValidos(['data_nascimento' => now()->addDay()->format('Y-m-d')]))
            ->assertStatus(422)
            ->assertJsonPath('errors.data_nascimento.0', 'A data de nascimento não pode ser no futuro.');
    }

    public function test_tutor_inexistente_retorna_422(): void
    {
        $this->postJson('/api/animais', $this->dadosValidos(['tutor_id' => 999]))
            ->assertStatus(422)
            ->assertJsonPath('errors.tutor_id.0', 'Tutor não encontrado.');
    }

    public function test_filtra_por_especie_e_atualiza_parcialmente(): void
    {
        $animal = Animal::create($this->dadosValidos());
        Animal::create($this->dadosValidos(['nome' => 'Mimi', 'especie' => 'Gato']));

        $this->getJson('/api/animais?especie=Gato')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.nome', 'Mimi');

        $this->putJson("/api/animais/{$animal->id}", ['peso' => 20])
            ->assertOk()
            ->assertJsonPath('data.peso', '20.00')
            ->assertJsonPath('data.nome', 'Rex');
    }

    public function test_nao_exclui_animal_com_consultas(): void
    {
        $animal = Animal::create($this->dadosValidos());
        Consulta::create([
            'animal_id' => $animal->id,
            'veterinario_id' => User::factory()->veterinario()->create()->id,
            'data_hora' => now()->subDays(5)->setTime(10, 0),
            'status' => Consulta::STATUS_REALIZADA,
        ]);

        $this->deleteJson("/api/animais/{$animal->id}")->assertStatus(409);
    }

    public function test_exclui_animal_sem_consultas(): void
    {
        $animal = Animal::create($this->dadosValidos());

        $this->deleteJson("/api/animais/{$animal->id}")->assertOk();
        $this->assertDatabaseMissing('animais', ['id' => $animal->id]);
    }
}
