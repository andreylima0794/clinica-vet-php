<?php

namespace App\Http\Requests\Consulta;

/**
 * PUT /api/consultas/{id} — atualização parcial: só valida os campos enviados.
 */
class UpdateConsultaRequest extends ConsultaRequest
{
    public function rules(): array
    {
        return array_map(fn (array $regras) => ['sometimes', ...$regras], $this->regras());
    }
}
