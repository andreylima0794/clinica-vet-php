<?php

namespace App\Repositories;

use App\Core\ApiRepository;
use App\Entities\Usuario;

/** Usuários via API: GET/POST/PUT /api/usuarios (somente admin) */
class UsuarioRepository extends ApiRepository
{
    protected string $recurso = '/usuarios';

    /** Na API o nome do usuário se chama "name" (padrão do Laravel). */
    protected function paraEntidade(array $item): Usuario
    {
        $item['nome'] = $item['name'];

        return Usuario::fromArray($item);
    }

    /** @return Usuario[] */
    public function all(): array
    {
        return $this->paraEntidades($this->api->get($this->recurso));
    }

    public function create(array $dados): int
    {
        return $this->api->post($this->recurso, $dados)['id'];
    }

    public function update(int $id, array $dados): void
    {
        $this->api->put("{$this->recurso}/{$id}", $dados);
    }

    public function setAtivo(Usuario $usuario, bool $ativo): void
    {
        $this->api->put("{$this->recurso}/{$usuario->id}", ['ativo' => $ativo]);
    }
}
