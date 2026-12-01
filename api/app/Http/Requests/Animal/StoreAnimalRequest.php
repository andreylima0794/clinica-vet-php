<?php

namespace App\Http\Requests\Animal;

/**
 * POST /api/animais — todos os campos obrigatórios precisam ser enviados.
 */
class StoreAnimalRequest extends AnimalRequest
{
    public function rules(): array
    {
        return $this->regras();
    }
}
