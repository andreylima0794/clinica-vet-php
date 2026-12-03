<?php

namespace App\Core;

use RuntimeException;

/**
 * Erro devolvido pela API (ou falha ao falar com ela).
 *
 * - status: código HTTP da resposta (0 quando nem foi possível conectar)
 * - erros:  erros de validação por campo, quando a API responde 422
 */
class ApiException extends RuntimeException
{
    public function __construct(
        string $mensagem,
        public readonly int $status = 0,
        public readonly array $erros = [],
    ) {
        parent::__construct($mensagem, $status);
    }

    public function ehValidacao(): bool
    {
        return $this->status === 422;
    }

    /** Todas as mensagens de validação num texto só (ou a mensagem geral, se não houver). */
    public function mensagens(): string
    {
        return implode(" ", $this->errosPorCampo()) ?: $this->getMessage();
    }

    /** Erros no formato do T2: um texto por campo (o primeiro que a API informou). */
    public function errosPorCampo(array $renomear = []): array
    {
        $resultado = [];

        foreach ($this->erros as $campo => $mensagens) {
            $campo = $renomear[$campo] ?? $campo;
            $resultado[$campo] ??= is_array($mensagens) ? (string) reset($mensagens) : (string) $mensagens;
        }

        return $resultado;
    }
}
