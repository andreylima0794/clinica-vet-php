<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Filtros inválidos nas listagens respondem 422 (e não 500).
 */
class FiltrosTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Sanctum::actingAs(User::factory()->admin()->create());
    }

    public function test_filtro_enviado_como_lista_retorna_422(): void
    {
        foreach ([
            '/api/tutores?nome[]=a' => 'nome',
            '/api/tutores?cpf[]=1' => 'cpf',
            '/api/animais?especie[]=Gato' => 'especie',
            '/api/consultas?data_inicio[]=x' => 'data_inicio',
            '/api/usuarios?nome[]=a' => 'nome',
        ] as $rota => $campo) {
            $this->getJson($rota)
                ->assertStatus(422)
                ->assertJsonPath('status', 'error')
                ->assertJsonValidationErrors([$campo], 'errors');
        }
    }

    public function test_filtros_com_valor_invalido_retornam_422(): void
    {
        $this->getJson('/api/consultas?data_inicio=abc')->assertStatus(422);
        $this->getJson('/api/consultas?status=pendente')->assertStatus(422);
        $this->getJson('/api/consultas?data_inicio=2027-02-01&data_fim=2027-01-01')->assertStatus(422);
        $this->getJson('/api/animais?tutor_id=abc')->assertStatus(422);
        $this->getJson('/api/usuarios?perfil=gerente')->assertStatus(422);
    }

    public function test_filtros_validos_continuam_funcionando(): void
    {
        $this->getJson('/api/consultas?data_fim=2035-12-31')->assertOk();
        $this->getJson('/api/consultas?veterinario_id=3&data_inicio=2020-01-01&data_fim=2035-12-31')->assertOk();
        $this->getJson('/api/usuarios?ativo=true')->assertOk();
        $this->getJson('/api/tutores?cpf=529.982.247-25')->assertOk();
    }
}
