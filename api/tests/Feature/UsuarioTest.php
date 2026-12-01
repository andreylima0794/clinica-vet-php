<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class UsuarioTest extends TestCase
{
    use RefreshDatabase;

    private function comoAdmin(): User
    {
        $admin = User::factory()->admin()->create();
        Sanctum::actingAs($admin);

        return $admin;
    }

    private function dadosValidos(array $extra = []): array
    {
        return array_merge([
            'name' => 'Maria Veterinária',
            'email' => 'maria@clinica.test',
            'password' => 'senha1234',
            'password_confirmation' => 'senha1234',
            'perfil' => 'veterinario',
        ], $extra);
    }

    public function test_sem_token_retorna_401(): void
    {
        $this->getJson('/api/usuarios')->assertStatus(401);
    }

    public function test_atendente_nao_pode_gerenciar_usuarios(): void
    {
        Sanctum::actingAs(User::factory()->create(['perfil' => 'atendente']));

        $this->getJson('/api/usuarios')->assertStatus(403);
        $this->postJson('/api/usuarios', $this->dadosValidos())->assertStatus(403);
    }

    public function test_admin_cria_usuario_com_senha_em_hash_e_oculta(): void
    {
        $this->comoAdmin();

        $this->postJson('/api/usuarios', $this->dadosValidos())
            ->assertStatus(201)
            ->assertJsonPath('data.email', 'maria@clinica.test')
            ->assertJsonMissingPath('data.password');

        $salvo = User::where('email', 'maria@clinica.test')->first();
        $this->assertNotSame('senha1234', $salvo->password);
        $this->assertTrue(password_verify('senha1234', $salvo->password));
    }

    public function test_validacao_de_criacao(): void
    {
        $admin = $this->comoAdmin();

        $this->postJson('/api/usuarios', [
            'email' => $admin->email,           // repetido
            'password' => 'curta',              // fraca e sem confirmação
            'perfil' => 'gerente',              // perfil inexistente
        ])
            ->assertStatus(422)
            ->assertJsonPath('status', 'error')
            ->assertJsonValidationErrors(['name', 'email', 'password', 'perfil'], 'errors');
    }

    public function test_nao_aceita_campos_fora_do_fillable(): void
    {
        $this->comoAdmin();

        $this->postJson('/api/usuarios', $this->dadosValidos(['id' => 999, 'deleted_at' => now()]))
            ->assertStatus(201);

        $this->assertDatabaseMissing('users', ['id' => 999]);
        $this->assertNull(User::where('email', 'maria@clinica.test')->first()->deleted_at);
    }

    public function test_listagem_com_filtro_por_perfil(): void
    {
        $this->comoAdmin();
        User::factory()->veterinario()->count(2)->create();
        User::factory()->create(['perfil' => 'atendente']);

        $this->getJson('/api/usuarios?perfil=veterinario')
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_mostrar_usuario_inexistente_retorna_404(): void
    {
        $this->comoAdmin();

        $this->getJson('/api/usuarios/9999')->assertStatus(404);
    }

    public function test_atualizacao_parcial(): void
    {
        $this->comoAdmin();
        $usuario = User::factory()->create(['name' => 'Nome Antigo']);

        $this->putJson("/api/usuarios/{$usuario->id}", ['name' => 'Nome Novo'])
            ->assertOk()
            ->assertJsonPath('data.name', 'Nome Novo')
            ->assertJsonPath('data.email', $usuario->email);
    }

    public function test_inativar_usuario_revoga_os_tokens(): void
    {
        $this->comoAdmin();
        $usuario = User::factory()->create();
        $usuario->createToken('api');

        $this->putJson("/api/usuarios/{$usuario->id}", ['ativo' => false])->assertOk();

        $this->assertSame(0, $usuario->tokens()->count());
    }

    public function test_exclusao_e_logica_soft_delete(): void
    {
        $this->comoAdmin();
        $usuario = User::factory()->create();

        $this->deleteJson("/api/usuarios/{$usuario->id}")->assertOk();

        $this->assertSoftDeleted('users', ['id' => $usuario->id]);
        $this->getJson("/api/usuarios/{$usuario->id}")->assertStatus(404);
    }

    public function test_admin_nao_pode_se_excluir_nem_se_rebaixar(): void
    {
        $admin = $this->comoAdmin();

        $this->deleteJson("/api/usuarios/{$admin->id}")->assertStatus(422);
        $this->putJson("/api/usuarios/{$admin->id}", ['perfil' => 'atendente'])->assertStatus(422);
        $this->putJson("/api/usuarios/{$admin->id}", ['ativo' => false])->assertStatus(422);
    }

    public function test_qualquer_autenticado_lista_veterinarios_ativos(): void
    {
        Sanctum::actingAs(User::factory()->create(['perfil' => 'atendente']));
        User::factory()->veterinario()->count(2)->create();
        User::factory()->veterinario()->inativo()->create();

        $this->getJson('/api/veterinarios')
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }
}
