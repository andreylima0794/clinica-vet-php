<?php

namespace Tests\Feature;

use App\Models\Animal;
use App\Models\Consulta;
use App\Models\Tutor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ConsultaTest extends TestCase
{
    use RefreshDatabase;

    private Animal $animal;

    private User $veterinario;

    private string $horarioFuturo;

    protected function setUp(): void
    {
        parent::setUp();
        Sanctum::actingAs(User::factory()->create());

        $tutor = Tutor::create([
            'nome' => 'João da Silva', 'cpf' => '52998224725', 'cep' => '84010-000',
            'logradouro' => 'Rua XV de Novembro', 'numero' => '120', 'bairro' => 'Centro',
            'cidade' => 'Ponta Grossa', 'estado' => 'PR',
        ]);
        $this->animal = Animal::create(['tutor_id' => $tutor->id, 'nome' => 'Rex', 'especie' => 'Cachorro']);
        $this->veterinario = User::factory()->veterinario()->create();
        $this->horarioFuturo = now()->addDays(5)->format('Y-m-d').' 14:00';
    }

    private function dadosValidos(array $extra = []): array
    {
        return array_merge([
            'animal_id' => $this->animal->id,
            'veterinario_id' => $this->veterinario->id,
            'data_hora' => $this->horarioFuturo,
            'observacoes' => 'Vacina',
        ], $extra);
    }

    public function test_agenda_consulta_com_status_padrao(): void
    {
        $this->postJson('/api/consultas', $this->dadosValidos())
            ->assertStatus(201)
            ->assertJsonPath('data.status', 'agendada')
            ->assertJsonPath('data.data_hora', $this->horarioFuturo)
            ->assertJsonPath('data.animal.nome', 'Rex')
            ->assertJsonPath('data.animal.tutor.nome', 'João da Silva')
            ->assertJsonPath('data.veterinario.id', $this->veterinario->id);
    }

    public function test_nao_aceita_horario_duplicado_para_o_mesmo_veterinario(): void
    {
        $this->postJson('/api/consultas', $this->dadosValidos())->assertStatus(201);

        $this->postJson('/api/consultas', $this->dadosValidos())
            ->assertStatus(422)
            ->assertJsonPath('errors.data_hora.0', 'Este veterinário já tem consulta marcada nesse horário.');
    }

    public function test_mesmo_horario_com_outro_veterinario_e_permitido(): void
    {
        $this->postJson('/api/consultas', $this->dadosValidos())->assertStatus(201);

        $outro = User::factory()->veterinario()->create();
        $this->postJson('/api/consultas', $this->dadosValidos(['veterinario_id' => $outro->id]))->assertStatus(201);
    }

    public function test_consulta_cancelada_libera_o_horario(): void
    {
        $this->postJson('/api/consultas', $this->dadosValidos(['status' => 'cancelada']))->assertStatus(201);

        $this->postJson('/api/consultas', $this->dadosValidos())->assertStatus(201);
    }

    public function test_consulta_agendada_nao_pode_ser_no_passado(): void
    {
        $passado = now()->subDays(3)->format('Y-m-d').' 10:00';

        $this->postJson('/api/consultas', $this->dadosValidos(['data_hora' => $passado]))
            ->assertStatus(422)
            ->assertJsonPath('errors.data_hora.0', 'Uma consulta agendada não pode ser marcada no passado.');

        // Já realizada pode ficar no passado (registro de histórico).
        $this->postJson('/api/consultas', $this->dadosValidos(['data_hora' => $passado, 'status' => 'realizada']))
            ->assertStatus(201);
    }

    public function test_so_aceita_usuario_veterinario_ativo(): void
    {
        $atendente = User::factory()->create();
        $inativo = User::factory()->veterinario()->inativo()->create();

        foreach ([$atendente, $inativo] as $usuario) {
            $this->postJson('/api/consultas', $this->dadosValidos(['veterinario_id' => $usuario->id]))
                ->assertStatus(422)
                ->assertJsonPath('errors.veterinario_id.0', 'Veterinário não encontrado ou inativo.');
        }
    }

    public function test_formato_de_data_invalido(): void
    {
        $this->postJson('/api/consultas', $this->dadosValidos(['data_hora' => '15/01/2027 14h']))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['data_hora'], 'errors');
    }

    public function test_marca_como_realizada_sem_reenviar_os_outros_campos(): void
    {
        $consulta = Consulta::create($this->dadosValidos());

        $this->putJson("/api/consultas/{$consulta->id}", ['status' => 'realizada', 'observacoes' => 'Vacinado.'])
            ->assertOk()
            ->assertJsonPath('data.status', 'realizada')
            ->assertJsonPath('data.observacoes', 'Vacinado.');
    }

    public function test_editar_a_propria_consulta_nao_conflita_com_ela_mesma(): void
    {
        $consulta = Consulta::create($this->dadosValidos());

        $this->putJson("/api/consultas/{$consulta->id}", ['data_hora' => $this->horarioFuturo])->assertOk();
    }

    public function test_mudar_veterinario_para_horario_ocupado_retorna_422(): void
    {
        $outro = User::factory()->veterinario()->create();
        Consulta::create($this->dadosValidos(['veterinario_id' => $outro->id]));
        $consulta = Consulta::create($this->dadosValidos());

        $this->putJson("/api/consultas/{$consulta->id}", ['veterinario_id' => $outro->id])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['data_hora'], 'errors');
    }

    public function test_filtra_por_status_e_exclui(): void
    {
        $consulta = Consulta::create($this->dadosValidos());
        Consulta::create($this->dadosValidos(['data_hora' => now()->subDay()->setTime(9, 0), 'status' => 'realizada']));

        $this->getJson('/api/consultas?status=agendada')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->deleteJson("/api/consultas/{$consulta->id}")->assertOk();
        $this->assertDatabaseMissing('consultas', ['id' => $consulta->id]);
    }
}
