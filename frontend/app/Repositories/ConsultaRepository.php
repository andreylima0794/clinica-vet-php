<?php

namespace App\Repositories;

use App\Core\ApiRepository;
use App\Entities\Consulta;

/** Consultas via API: GET/POST/PUT /api/consultas e GET /api/veterinarios */
class ConsultaRepository extends ApiRepository
{
    protected string $recurso = '/consultas';

    /** A API devolve animal e veterinário aninhados; a entidade do T2 espera os nomes. */
    protected function paraEntidade(array $item): Consulta
    {
        $item['animal_nome'] = $item['animal']['nome'] ?? null;
        $item['veterinario_nome'] = $item['veterinario']['name'] ?? null;

        return Consulta::fromArray($item);
    }

    /**
     * Os filtros (status, veterinario_id, data_inicio, data_fim) são repassados
     * para a API, que faz a busca no banco.
     *
     * @return Consulta[]
     */
    public function all(array $filtros = []): array
    {
        return $this->paraEntidades($this->api->get($this->recurso, $filtros));
    }

    /** Veterinários ativos para os selects, no formato do T2: [['id' => 3, 'nome' => '...']] */
    public function veterinarios(): array
    {
        return array_map(
            fn(array $v) => ['id' => $v['id'], 'nome' => $v['name']],
            $this->api->get('/veterinarios'),
        );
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
