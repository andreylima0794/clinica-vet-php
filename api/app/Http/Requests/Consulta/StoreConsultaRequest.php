<?php

namespace App\Http\Requests\Consulta;

/**
 * POST /api/consultas — todos os campos obrigatórios precisam ser enviados.
 */
class StoreConsultaRequest extends ConsultaRequest
{
    public function rules(): array
    {
        return $this->regras();
    }
}
