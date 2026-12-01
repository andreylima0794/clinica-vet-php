<?php

namespace App\Http\Requests\Tutor;

/**
 * POST /api/tutores — todos os campos obrigatórios precisam ser enviados.
 */
class StoreTutorRequest extends TutorRequest
{
    public function rules(): array
    {
        return $this->regras();
    }
}
