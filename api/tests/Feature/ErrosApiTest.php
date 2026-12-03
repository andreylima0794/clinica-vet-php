<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Garante que os erros da API sempre voltam em JSON no formato padrão.
 */
class ErrosApiTest extends TestCase
{
    public function test_rota_inexistente_retorna_404_em_json(): void
    {
        $this->getJson('/api/rota-que-nao-existe')
            ->assertStatus(404)
            ->assertJson(['status' => 'error', 'message' => 'Recurso não encontrado.']);
    }

    public function test_rota_protegida_sem_token_retorna_401_em_json(): void
    {
        $this->get('/api/me')
            ->assertStatus(401)
            ->assertJson(['status' => 'error'])
            ->assertHeader('Content-Type', 'application/json');
    }

    public function test_raiz_do_site_responde_json_e_nao_html(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/json')
            ->assertJson(['status' => 'success']);
    }

    public function test_metodo_nao_permitido_retorna_405_em_json(): void
    {
        $this->deleteJson('/api/me')
            ->assertStatus(405)
            ->assertJson(['status' => 'error']);
    }
}
