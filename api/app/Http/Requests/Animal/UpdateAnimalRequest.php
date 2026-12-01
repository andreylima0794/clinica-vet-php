<?php

namespace App\Http\Requests\Animal;

/**
 * PUT /api/animais/{id} — atualização parcial: só valida os campos enviados.
 */
class UpdateAnimalRequest extends AnimalRequest
{
    public function rules(): array
    {
        return array_map(fn (array $regras) => ['sometimes', ...$regras], $this->regras());
    }
}
