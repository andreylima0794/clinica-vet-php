<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * As rotas de tutores, animais e consultas só respondem com token.
 */
class RotasProtegidasTest extends TestCase
{
    public function test_rotas_do_dominio_sem_token_retornam_401(): void
    {
        foreach (['/api/tutores', '/api/animais', '/api/consultas'] as $rota) {
            $this->getJson($rota)
                ->assertStatus(401)
                ->assertJsonPath('status', 'error');
        }
    }
}
