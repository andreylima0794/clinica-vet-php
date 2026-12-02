<?php

namespace App\Http\Requests\Tutor;

/**
 * PUT /api/tutores/{id} — atualização parcial: só valida os campos enviados.
 * "sometimes" na frente de cada regra = "valide apenas se o campo vier na requisição".
 */
class UpdateTutorRequest extends TutorRequest
{
    public function rules(): array
    {
        return array_map(fn (array $regras) => ['sometimes', ...$regras], $this->regras());
    }
}
