<?php

namespace App\Core;

/**
 * Cliente HTTP da API do Trabalho 3.
 *
 * Substitui a conexão direta com o banco (Database/PDO) do T2: o front-end
 * não acessa mais o MySQL, só conversa com a API em JSON.
 *
 * Toda requisição envia:
 *   Accept: application/json
 *   Authorization: Bearer <token>   (quando o usuário está logado)
 */
class ApiClient
{
    private string $baseUrl;

    public function __construct()
    {
        $config = require __DIR__ . '/../../config/config.php';
        $this->baseUrl = rtrim($config['api']['url'], '/');
    }

    public function get(string $caminho, array $query = []): mixed
    {
        // Filtros vazios não são enviados (ex.: "Todos os status").
        $query = array_filter($query, fn($valor) => $valor !== '' && $valor !== null);

        return $this->enviar('GET', $caminho . ($query ? '?' . http_build_query($query) : ''));
    }

    public function post(string $caminho, array $dados = []): mixed
    {
        return $this->enviar('POST', $caminho, $dados);
    }

    public function put(string $caminho, array $dados): mixed
    {
        return $this->enviar('PUT', $caminho, $dados);
    }

    public function delete(string $caminho): mixed
    {
        return $this->enviar('DELETE', $caminho);
    }

    /**
     * Faz a requisição e devolve o campo "data" da resposta padrão da API.
     * Qualquer resposta de erro (4xx/5xx) vira uma ApiException.
     */
    private function enviar(string $metodo, string $caminho, ?array $dados = null): mixed
    {
        $cabecalhos = ['Accept: application/json'];

        if (Auth::token() !== null) {
            $cabecalhos[] = 'Authorization: Bearer ' . Auth::token();
        }

        $curl = curl_init($this->baseUrl . $caminho);
        curl_setopt_array($curl, [
            CURLOPT_CUSTOMREQUEST => $metodo,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 15,
        ]);

        if ($dados !== null) {
            $cabecalhos[] = 'Content-Type: application/json';
            curl_setopt($curl, CURLOPT_POSTFIELDS, json_encode($dados, JSON_UNESCAPED_UNICODE));
        }

        curl_setopt($curl, CURLOPT_HTTPHEADER, $cabecalhos);

        $corpo = curl_exec($curl);
        $status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        $erroConexao = curl_error($curl);

        if ($corpo === false) {
            throw new ApiException('Não foi possível conectar à API: ' . $erroConexao);
        }

        $json = json_decode($corpo, true);

        if ($status >= 400) {
            throw new ApiException(
                $json['message'] ?? "A API respondeu com erro {$status}.",
                $status,
                is_array($json['errors'] ?? null) ? $json['errors'] : [],
            );
        }

        return $json['data'] ?? null;
    }
}
