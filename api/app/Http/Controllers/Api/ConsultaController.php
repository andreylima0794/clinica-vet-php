<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Consulta\StoreConsultaRequest;
use App\Http\Requests\Consulta\UpdateConsultaRequest;
use App\Models\Consulta;
use App\Traits\ApiResponse;
use App\Traits\ValidaFiltros;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * CRUD de consultas. Todas as rotas exigem token (grupo auth:sanctum).
 */
class ConsultaController extends Controller
{
    use ApiResponse, ValidaFiltros;

    /** Relacionamentos que acompanham a consulta nas respostas. */
    private const RELACOES = ['animal.tutor', 'veterinario:id,name,email'];

    /**
     * GET /api/consultas?status=&veterinario_id=&animal_id=&data_inicio=&data_fim=
     * Mesmos filtros da listagem do T2.
     */
    public function index(Request $request): JsonResponse
    {
        $this->validarFiltros($request, [
            'status' => ['nullable', Rule::in(Consulta::STATUS)],
            'veterinario_id' => ['nullable', 'integer'],
            'animal_id' => ['nullable', 'integer'],
            'data_inicio' => ['nullable', 'date_format:Y-m-d'],
            'data_fim' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:data_inicio'],
        ]);

        $consultas = Consulta::query()
            ->with(self::RELACOES)
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('veterinario_id'), fn ($q) => $q->where('veterinario_id', $request->veterinario_id))
            ->when($request->filled('animal_id'), fn ($q) => $q->where('animal_id', $request->animal_id))
            ->when($request->filled('data_inicio'), fn ($q) => $q->where('data_hora', '>=', $request->data_inicio.' 00:00:00'))
            ->when($request->filled('data_fim'), fn ($q) => $q->where('data_hora', '<=', $request->data_fim.' 23:59:59'))
            ->orderByDesc('data_hora')
            ->get();

        return $this->success($consultas, 'Lista de consultas.');
    }

    /**
     * POST /api/consultas
     */
    public function store(StoreConsultaRequest $request): JsonResponse
    {
        $consulta = Consulta::create($request->validated());

        return $this->success($consulta->load(self::RELACOES), 'Consulta agendada com sucesso.', 201);
    }

    /**
     * GET /api/consultas/{id}
     */
    public function show(Consulta $consulta): JsonResponse
    {
        return $this->success($consulta->load(self::RELACOES), 'Consulta encontrada.');
    }

    /**
     * PUT /api/consultas/{id} — também usado para marcar como realizada ou cancelada.
     */
    public function update(UpdateConsultaRequest $request, Consulta $consulta): JsonResponse
    {
        $consulta->update($request->validated());

        return $this->success($consulta->fresh(self::RELACOES), 'Consulta atualizada com sucesso.');
    }

    /**
     * DELETE /api/consultas/{id}
     */
    public function destroy(Consulta $consulta): JsonResponse
    {
        $consulta->delete();

        return $this->success(null, 'Consulta excluída com sucesso.');
    }
}
