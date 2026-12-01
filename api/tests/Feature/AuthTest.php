<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_correto_devolve_token_e_esconde_a_senha(): void
    {
        $user = User::factory()->create(['email' => 'vet@clinica.test']);

        $resposta = $this->postJson('/api/login', [
            'email' => 'vet@clinica.test',
            'password' => 'password',
        ]);

        $resposta->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.tipo', 'Bearer')
            ->assertJsonPath('data.usuario.id', $user->id)
            ->assertJsonMissingPath('data.usuario.password');

        $this->assertNotEmpty($resposta->json('data.token'));
    }

    public function test_login_com_senha_errada_retorna_401_generico(): void
    {
        User::factory()->create(['email' => 'vet@clinica.test']);

        $this->postJson('/api/login', ['email' => 'vet@clinica.test', 'password' => 'errada'])
            ->assertStatus(401)
            ->assertJson(['status' => 'error', 'message' => 'Credenciais inválidas.']);
    }

    public function test_login_com_email_inexistente_retorna_a_mesma_mensagem(): void
    {
        $this->postJson('/api/login', ['email' => 'ninguem@clinica.test', 'password' => 'password'])
            ->assertStatus(401)
            ->assertJson(['message' => 'Credenciais inválidas.']);
    }

    public function test_login_sem_campos_retorna_422_com_erros(): void
    {
        $this->postJson('/api/login', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email', 'password']);
    }

    public function test_usuario_inativo_nao_consegue_logar(): void
    {
        User::factory()->inativo()->create(['email' => 'inativo@clinica.test']);

        $this->postJson('/api/login', ['email' => 'inativo@clinica.test', 'password' => 'password'])
            ->assertStatus(403);
    }

    public function test_me_com_token_devolve_o_usuario(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('api')->plainTextToken;

        $this->withToken($token)->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('data.email', $user->email);
    }

    public function test_me_sem_token_retorna_401(): void
    {
        $this->getJson('/api/me')->assertStatus(401);
    }

    public function test_logout_revoga_o_token(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('api')->plainTextToken;

        $this->withToken($token)->postJson('/api/logout')->assertOk();
        $this->assertDatabaseCount('personal_access_tokens', 0);

        // O guard guarda o usuário em memória durante o teste; limpa para simular nova requisição.
        $this->app['auth']->forgetGuards();

        $this->withToken($token)->getJson('/api/me')->assertStatus(401);
    }

    public function test_token_expirado_nao_e_aceito(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('api', ['*'], now()->subMinute())->plainTextToken;

        $this->withToken($token)->getJson('/api/me')->assertStatus(401);
    }

    public function test_login_bloqueia_apos_5_tentativas_por_minuto(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/login', ['email' => 'x@clinica.test', 'password' => 'errada'])->assertStatus(401);
        }

        $this->postJson('/api/login', ['email' => 'x@clinica.test', 'password' => 'errada'])
            ->assertStatus(429)
            ->assertJsonPath('status', 'error');
    }
}
