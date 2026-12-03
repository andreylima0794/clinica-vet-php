<?php

namespace App\Repositories;

use App\Core\ApiRepository;
use App\Entities\Animal;

/** Animais via API: GET/POST/PUT /api/animais */
class AnimalRepository extends ApiRepository
{
    protected string $recurso = '/animais';

    /** A API devolve o tutor aninhado; a entidade do T2 espera "tutor_nome". */
    protected function paraEntidade(array $item): Animal
    {
        $item['tutor_nome'] = $item['tutor']['nome'] ?? null;

        return Animal::fromArray($item);
    }

    /** @return Animal[] */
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
}
