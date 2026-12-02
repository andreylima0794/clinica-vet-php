<?php

namespace App\Http\Requests\Tutor;

use App\Rules\Cpf;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Base das validações de tutor, compartilhada por StoreTutorRequest (POST)
 * e UpdateTutorRequest (PUT). Cada filho só decide como usar as regras.
 */
abstract class TutorRequest extends FormRequest
{
    public const UFS = [
        'AC', 'AL', 'AP', 'AM', 'BA', 'CE', 'DF', 'ES', 'GO', 'MA', 'MT', 'MS', 'MG', 'PA',
        'PB', 'PR', 'PE', 'PI', 'RJ', 'RN', 'RS', 'RO', 'RR', 'SC', 'SP', 'SE', 'TO',
    ];

    public function authorize(): bool
    {
        return true; // qualquer usuário autenticado pode cadastrar tutores (o token é exigido na rota)
    }

    /**
     * Roda antes da validação: padroniza os dados enviados.
     * CPF só com números, UF em maiúsculo, CEP no formato 00000-000.
     */
    protected function prepareForValidation(): void
    {
        $dados = [];

        if ($this->has('cpf') && is_scalar($this->cpf)) {
            $dados['cpf'] = preg_replace('/\D/', '', (string) $this->cpf);
        }

        if ($this->has('estado') && is_scalar($this->estado)) {
            $dados['estado'] = strtoupper(trim((string) $this->estado));
        }

        if ($this->has('cep') && is_scalar($this->cep)) {
            $numeros = preg_replace('/\D/', '', (string) $this->cep);
            $dados['cep'] = strlen($numeros) === 8 ? substr($numeros, 0, 5).'-'.substr($numeros, 5) : $this->cep;
        }

        // Aceita o número da casa enviado como número no JSON (ex.: 120).
        if ($this->has('numero') && is_int($this->numero)) {
            $dados['numero'] = (string) $this->numero;
        }

        $this->merge($dados);
    }

    /**
     * Regras completas de um tutor. "bail" para no primeiro erro do campo,
     * para não acusar "CPF já cadastrado" quando o CPF nem é válido.
     */
    protected function regras(): array
    {
        return [
            'nome' => ['required', 'string', 'min:3', 'max:150'],
            // ignore(): na edição, o próprio tutor não conta como CPF repetido.
            'cpf' => ['bail', 'required', 'string', new Cpf, Rule::unique('tutores', 'cpf')->ignore($this->route('tutor'))],
            'telefone' => ['nullable', 'string', 'regex:/^\(?\d{2}\)?\s?9?\d{4}-?\d{4}$/'],
            'cep' => ['required', 'string', 'regex:/^\d{5}-\d{3}$/'],
            'logradouro' => ['required', 'string', 'max:150'],
            'numero' => ['required', 'string', 'max:20'],
            'complemento' => ['nullable', 'string', 'max:100'],
            'bairro' => ['required', 'string', 'max:100'],
            'cidade' => ['required', 'string', 'max:100'],
            'estado' => ['required', Rule::in(self::UFS)],
        ];
    }

    public function messages(): array
    {
        return [
            'nome.required' => 'Informe o nome.',
            'nome.min' => 'O nome deve ter ao menos 3 caracteres.',
            'nome.max' => 'O nome deve ter no máximo 150 caracteres.',
            'cpf.required' => 'Informe o CPF.',
            'cpf.unique' => 'Já existe um tutor cadastrado com esse CPF.',
            'telefone.regex' => 'Telefone inválido. Ex.: (42) 99999-1234.',
            'cep.required' => 'Informe o CEP.',
            'cep.regex' => 'CEP inválido. Ex.: 84010-000.',
            'logradouro.required' => 'Informe o logradouro.',
            'numero.required' => 'Informe o número.',
            'bairro.required' => 'Informe o bairro.',
            'cidade.required' => 'Informe a cidade.',
            'estado.required' => 'Informe a UF.',
            'estado.in' => 'UF inválida. Use a sigla do estado, ex.: PR.',
            // Sem o nome do campo: valem para qualquer campo.
            'string' => 'Formato inválido.',
            'max' => 'Texto maior que o permitido (máximo :max caracteres).',
        ];
    }
}
