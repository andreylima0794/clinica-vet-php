<?php

namespace App\Repositories;

use App\Core\ApiRepository;
use App\Entities\Tutor;

/** Tutores via API: GET/POST/PUT /api/tutores */
class TutorRepository extends ApiRepository
{
    protected string $recurso = '/tutores';

    protected function paraEntidade(array $item): Tutor
    {
        return Tutor::fromArray($item);
    }

    /** @return Tutor[] */
    public function all(): array
    {
        return $this->paraEntidades($this->api->get($this->recurso));
    }

    /** Envia os dados como vieram do formulário: quem valida e padroniza é a API. */
    public function create(array $dados): int
    {
        return $this->api->post($this->recurso, $dados)['id'];
    }

    public function update(int $id, array $dados): void
    {
        $this->api->put("{$this->recurso}/{$id}", $dados);
    }
}
