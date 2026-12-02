<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Regra de validação personalizada: CPF com dígitos verificadores corretos.
 * Mesmo cálculo (módulo 11) do Validator do T2.
 *
 * Uso nas regras: 'cpf' => ['required', new Cpf]
 */
class Cpf implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! self::valido((string) $value)) {
            $fail('CPF inválido.');
        }
    }

    public static function valido(string $cpf): bool
    {
        $numeros = preg_replace('/\D/', '', $cpf);

        // Precisa ter 11 dígitos e não pode ser tudo igual (ex.: 111.111.111-11).
        if (strlen($numeros) !== 11 || preg_match('/^(\d)\1{10}$/', $numeros)) {
            return false;
        }

        // Calcula o 10º e o 11º dígito e compara com os informados.
        for ($posicao = 9; $posicao <= 10; $posicao++) {
            $soma = 0;
            for ($indice = 0; $indice < $posicao; $indice++) {
                $soma += (int) $numeros[$indice] * (($posicao + 1) - $indice);
            }
            $digito = (($soma * 10) % 11) % 10;

            if ($digito !== (int) $numeros[$posicao]) {
                return false;
            }
        }

        return true;
    }
}
