<?php

namespace Tests\Feature;

use App\Models\Animal;
use App\Models\Tutor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TutorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Sanctum::actingAs(User::factory()->create()); // atendente autenticado
    }

    private function dadosValidos(array $extra = []): array
    {
        return array_merge([
            'nome' => 'João da Silva',
            'cpf' => '529.982.247-25',
            'telefone' => '(42) 99999-1234',
            'cep' => '84010000',
            'logradouro' => 'Rua XV de Novembro',
            'numero' => 120,
            'bairro' => 'Centro',
            'cidade' => 'Ponta Grossa',
            'estado' => 'pr',
        ], $extra);
    }

    private function criarTutor(array $extra = []): Tutor
    {
        return Tutor::create(array_merge([
            'nome' => 'Maria Oliveira', 'cpf' => '12345678909', 'cep' => '84030-320',
            'logradouro' => 'Av. Carlos Cavalcanti', 'numero' => '4748', 'bairro' => 'Uvaranas',
            'cidade' => 'Ponta Grossa', 'estado' => 'PR',
        ], $extra));
    }

    public function test_cria_tutor_normalizando_cpf_cep_e_uf(): void
    {
        $this->postJson('/api/tutores', $this->dadosValidos())
            ->assertStatus(201)
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.cpf', '52998224725')
            ->assertJsonPath('data.cpf_formatado', '529.982.247-25')
            ->assertJsonPath('data.cep', '84010-000')
            ->assertJsonPath('data.estado', 'PR')
            ->assertJsonPath('data.numero', '120');
    }

    public function test_cpf_invalido_retorna_422(): void
    {
        $this->postJson('/api/tutores', $this->dadosValidos(['cpf' => '111.111.111-11']))
            ->assertStatus(422)
            ->assertJsonPath('status', 'error')
            ->assertJsonPath('errors.cpf.0', 'CPF inválido.');
    }

    public function test_cpf_repetido_retorna_422(): void
    {
        $this->criarTutor(['cpf' => '52998224725']);

        $this->postJson('/api/tutores', $this->dadosValidos())
            ->assertStatus(422)
            ->assertJsonPath('errors.cpf.0', 'Já existe um tutor cadastrado com esse CPF.');
    }

    public function test_campos_obrigatorios(): void
    {
        $this->postJson('/api/tutores', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['nome', 'cpf', 'cep', 'logradouro', 'numero', 'bairro', 'cidade', 'estado'], 'errors');
    }

    public function test_lista_e_mostra_tutor_com_animais(): void
    {
        $tutor = $this->criarTutor();
        Animal::create(['tutor_id' => $tutor->id, 'nome' => 'Thor', 'especie' => 'Cachorro']);

        $this->getJson('/api/tutores?nome=Maria')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.animais_count', 1);

        $this->getJson("/api/tutores/{$tutor->id}")
            ->assertOk()
            ->assertJsonPath('data.animais.0.nome', 'Thor');
    }

    public function test_atualizacao_parcial_mantem_o_proprio_cpf(): void
    {
        $tutor = $this->criarTutor();

        // Reenviar o próprio CPF não pode ser acusado como repetido.
        $this->putJson("/api/tutores/{$tutor->id}", ['telefone' => '(42) 98888-0000', 'cpf' => '123.456.789-09'])
            ->assertOk()
            ->assertJsonPath('data.telefone', '(42) 98888-0000')
            ->assertJsonPath('data.nome', 'Maria Oliveira');
    }

    public function test_nao_exclui_tutor_com_animais(): void
    {
        $tutor = $this->criarTutor();
        Animal::create(['tutor_id' => $tutor->id, 'nome' => 'Thor', 'especie' => 'Cachorro']);

        $this->deleteJson("/api/tutores/{$tutor->id}")
            ->assertStatus(409)
            ->assertJsonPath('status', 'error');

        $this->assertDatabaseHas('tutores', ['id' => $tutor->id]);
    }

    public function test_exclui_tutor_sem_animais(): void
    {
        $tutor = $this->criarTutor();

        $this->deleteJson("/api/tutores/{$tutor->id}")->assertOk();
        $this->assertDatabaseMissing('tutores', ['id' => $tutor->id]);
    }

    public function test_tutor_inexistente_retorna_404(): void
    {
        $this->getJson('/api/tutores/999')
            ->assertStatus(404)
            ->assertJsonPath('message', 'Recurso não encontrado.');
    }
}
