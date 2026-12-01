<?php

namespace App\Http\Requests\Animal;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Base das validações de animal, compartilhada por StoreAnimalRequest (POST)
 * e UpdateAnimalRequest (PUT).
 */
abstract class AnimalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function regras(): array
    {
        return [
            // exists: o tutor informado precisa existir na tabela tutores.
            'tutor_id' => ['required', 'integer', Rule::exists('tutores', 'id')],
            'nome' => ['required', 'string', 'max:100'],
            'especie' => ['required', 'string', 'max:50'],
            'raca' => ['nullable', 'string', 'max:50'],
            // Data de nascimento não pode ser no futuro nem antes de 1900.
            'data_nascimento' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:1900-01-01', 'before_or_equal:today'],
            // Peso positivo (maior que zero) e que caiba na coluna decimal(5,2).
            'peso' => ['nullable', 'numeric', 'gt:0', 'max:999.99'],
        ];
    }

    public function messages(): array
    {
        return [
            'tutor_id.required' => 'Informe o tutor.',
            'tutor_id.integer' => 'O tutor deve ser informado pelo id (número).',
            'tutor_id.exists' => 'Tutor não encontrado.',
            'nome.required' => 'Informe o nome do animal.',
            'especie.required' => 'Informe a espécie.',
            'data_nascimento.date_format' => 'Data de nascimento inválida. Use o formato AAAA-MM-DD.',
            'data_nascimento.after_or_equal' => 'A data de nascimento deve ser a partir de 01/01/1900.',
            'data_nascimento.before_or_equal' => 'A data de nascimento não pode ser no futuro.',
            'peso.numeric' => 'O peso deve ser um número.',
            'peso.gt' => 'O peso deve ser maior que zero.',
            'peso.max' => 'O peso deve ser no máximo 999,99 kg.',
            'string' => 'Formato inválido.',
            'max' => 'Texto maior que o permitido (máximo :max caracteres).',
        ];
    }
}
