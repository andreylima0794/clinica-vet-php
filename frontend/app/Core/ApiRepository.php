<?php

namespace App\Core;

/**
 * Classe base dos repositórios do front-end.
 *
 * No T2 cada repositório executava SQL com PDO. Aqui cada um chama a rota
 * correspondente da API e transforma o JSON na mesma entidade do T2, por isso
 * os controllers e as views continuam praticamente iguais.
 */
abstract class ApiRepository
{
    protected ApiClient $api;

    /** Recurso da API, ex.: "/tutores". */
    protected string $recurso;

    public function __construct()
    {
        $this->api = new ApiClient();
    }

    /** Converte um item do JSON da API na entidade do repositório. */
    abstract protected function paraEntidade(array $item): object;

    public function find(int $id): ?object
    {
        try {
            return $this->paraEntidade($this->api->get("{$this->recurso}/{$id}"));
        } catch (ApiException $e) {
            if ($e->status === 404) {
                return null;
            }
            throw $e;
        }
    }

    protected function paraEntidades(array $itens): array
    {
        return array_map(fn(array $item) => $this->paraEntidade($item), $itens);
    }
}
