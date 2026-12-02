<?php

namespace App\Http\Requests\Consulta;

use App\Models\Consulta;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Base das validações de consulta, compartilhada por StoreConsultaRequest (POST)
 * e UpdateConsultaRequest (PUT).
 *
 * As regras simples ficam em regras(). As que dependem de vários campos juntos
 * (horário duplicado e consulta agendada no passado) ficam em after().
 */
abstract class ConsultaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function regras(): array
    {
        return [
            'animal_id' => ['required', 'integer', Rule::exists('animais', 'id')],
            // Só aceita usuário com perfil veterinario, ativo e não excluído.
            'veterinario_id' => ['required', 'integer', Rule::exists('users', 'id')
                ->where('perfil', User::PERFIL_VETERINARIO)
                ->where('ativo', 1)
                ->whereNull('deleted_at')],
            'data_hora' => ['required', 'date_format:Y-m-d H:i'],
            // Opcional no cadastro: se não vier, a consulta fica "agendada".
            'status' => ['sometimes', 'required', Rule::in(Consulta::STATUS)],
            'observacoes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * Validações executadas depois das regras acima.
     * Usam os dados enviados e, na edição, completam com os dados atuais da consulta.
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                // Se algum desses campos já tem erro, não adianta checar o horário.
                if ($validator->errors()->hasAny(['veterinario_id', 'data_hora', 'status'])) {
                    return;
                }

                $consulta = $this->route('consulta'); // null no cadastro (POST)

                // Na edição, só verifica se mudou algo que afeta o horário.
                if ($consulta && ! $this->hasAny(['veterinario_id', 'data_hora', 'status'])) {
                    return;
                }

                $veterinarioId = (int) $this->input('veterinario_id', $consulta?->veterinario_id);
                $status = $this->input('status', $consulta?->status ?? Consulta::STATUS_AGENDADA);
                $dataHora = $this->filled('data_hora')
                    ? Carbon::parse($this->input('data_hora'))->startOfMinute()
                    : $consulta?->data_hora;

                if (! $veterinarioId || ! $dataHora) {
                    return;
                }

                // Consultas realizadas ou canceladas podem ter data no passado; agendadas não.
                if ($status === Consulta::STATUS_AGENDADA && $dataHora->isPast()) {
                    $validator->errors()->add('data_hora', 'Uma consulta agendada não pode ser marcada no passado.');

                    return;
                }

                // Consulta cancelada libera o horário, então não gera conflito.
                if ($status !== Consulta::STATUS_CANCELADA
                    && Consulta::horarioOcupado($veterinarioId, $dataHora, $consulta?->id)) {
                    $validator->errors()->add('data_hora', 'Este veterinário já tem consulta marcada nesse horário.');
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'animal_id.required' => 'Informe o animal.',
            'animal_id.integer' => 'O animal deve ser informado pelo id (número).',
            'animal_id.exists' => 'Animal não encontrado.',
            'veterinario_id.required' => 'Informe o veterinário.',
            'veterinario_id.integer' => 'O veterinário deve ser informado pelo id (número).',
            'veterinario_id.exists' => 'Veterinário não encontrado ou inativo.',
            'data_hora.required' => 'Informe a data e o horário.',
            'data_hora.date_format' => 'Data e horário inválidos. Use o formato AAAA-MM-DD HH:MM, ex.: 2027-01-15 14:00.',
            'status.required' => 'Informe o status.',
            'status.in' => 'Status inválido. Use: agendada, realizada ou cancelada.',
            'observacoes.string' => 'Formato inválido.',
            'observacoes.max' => 'As observações devem ter no máximo 2000 caracteres.',
        ];
    }
}
