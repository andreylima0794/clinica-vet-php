<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Tutor\StoreTutorRequest;
use App\Http\Requests\Tutor\UpdateTutorRequest;
use App\Models\Tutor;
use App\Traits\ApiResponse;
use App\Traits\ValidaFiltros;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * CRUD de tutores. Todas as rotas exigem token (grupo auth:sanctum).
 *
 * Os métodos que recebem "Tutor $tutor" usam route model binding: o Laravel
 * busca o tutor pelo {tutor} da URL e, se não existir, já responde 404.
 */
class TutorController extends Controller
{
    use ApiResponse, ValidaFiltros;

    /**
     * GET /api/tutores?nome=&cpf=
     */
    public function index(Request $request): JsonResponse
    {
        $this->validarFiltros($request, [
            'nome' => ['nullable', 'string', 'max:150'],
            'cpf' => ['nullable', 'string', 'max:14'],
        ]);

        $tutores = Tutor::query()
            ->withCount('animais')   // acrescenta "animais_count" em cada tutor
            ->when($request->filled('nome'), fn ($q) => $q->where('nome', 'like', '%'.$request->nome.'%'))
            ->when($request->filled('cpf'), fn ($q) => $q->where('cpf', preg_replace('/\D/', '', $request->cpf)))
            ->orderBy('nome')
            ->get();

        return $this->success($tutores, 'Lista de tutores.');
    }

    /**
     * POST /api/tutores
     */
    public function store(StoreTutorRequest $request): JsonResponse
    {
        // validated(): só os campos que passaram pela validação.
        $tutor = Tutor::create($request->validated());

        return $this->success($tutor, 'Tutor cadastrado com sucesso.', 201);
    }

    /**
     * GET /api/tutores/{id} — traz junto os animais do tutor.
     */
    public function show(Tutor $tutor): JsonResponse
    {
        return $this->success($tutor->load('animais'), 'Tutor encontrado.');
    }

    /**
     * PUT /api/tutores/{id}
     */
    public function update(UpdateTutorRequest $request, Tutor $tutor): JsonResponse
    {
        $tutor->update($request->validated());

        return $this->success($tutor->fresh(), 'Tutor atualizado com sucesso.');
    }

    /**
     * DELETE /api/tutores/{id}
     * Tutor com animais não pode ser excluído (o banco também impede: restrictOnDelete).
     */
    public function destroy(Tutor $tutor): JsonResponse
    {
        if ($tutor->animais()->exists()) {
            return $this->error('Não é possível excluir: o tutor possui animais cadastrados.', 409);
        }

        $tutor->delete();

        return $this->success(null, 'Tutor excluído com sucesso.');
    }
}
