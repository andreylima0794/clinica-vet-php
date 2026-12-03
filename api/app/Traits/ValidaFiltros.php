<?php

namespace App\Traits;

use Illuminate\Http\Request;

/**
 * Valida os filtros da query string das listagens (GET /api/...?nome=&status=...).
 *
 * Sem isto, um filtro enviado como lista (ex.: ?nome[]=a) chegava ao banco como
 * array e a API respondia 500. Com a validação, a resposta é 422 no formato padrão.
 */
trait ValidaFiltros
{
    protected function validarFiltros(Request $request, array $regras): void
    {
        $request->validate($regras, [
            'string' => 'O filtro :attribute deve ser um texto.',
            'max' => 'O filtro :attribute deve ter no máximo :max caracteres.',
            'integer' => 'O filtro :attribute deve ser um número inteiro.',
            'in' => 'Valor inválido para o filtro :attribute.',
            'date_format' => 'O filtro :attribute deve estar no formato AAAA-MM-DD.',
            'after_or_equal' => 'O filtro :attribute deve ser igual ou posterior a :date.',
        ]);
    }
}
