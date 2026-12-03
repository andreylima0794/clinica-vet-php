<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Animal\StoreAnimalRequest;
use App\Http\Requests\Animal\UpdateAnimalRequest;
use App\Models\Animal;
use App\Traits\ApiResponse;
use App\Traits\ValidaFiltros;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * CRUD de animais. Todas as rotas exigem token (grupo auth:sanctum).
 */
class AnimalController extends Controller
{
    use ApiResponse, ValidaFiltros;

    /**
     * GET /api/animais?nome=&especie=&tutor_id=
     */
    public function index(Request $request): JsonResponse
    {
        $this->validarFiltros($request, [
            'nome' => ['nullable', 'string', 'max:100'],
            'especie' => ['nullable', 'string', 'max:50'],
            'tutor_id' => ['nullable', 'integer'],
        ]);

        $animais = Animal::query()
            ->with('tutor')   // carrega o tutor de cada animal junto
            ->when($request->filled('nome'), fn ($q) => $q->where('nome', 'like', '%'.$request->nome.'%'))
            ->when($request->filled('especie'), fn ($q) => $q->where('especie', $request->especie))
            ->when($request->filled('tutor_id'), fn ($q) => $q->where('tutor_id', $request->tutor_id))
            ->orderBy('nome')
            ->get();

        return $this->success($animais, 'Lista de animais.');
    }

    /**
     * POST /api/animais
     */
    public function store(StoreAnimalRequest $request): JsonResponse
    {
        $animal = Animal::create($request->validated());

        return $this->success($animal->load('tutor'), 'Animal cadastrado com sucesso.', 201);
    }

    /**
     * GET /api/animais/{id} — traz o tutor e o histórico de consultas.
     */
    public function show(Animal $animal): JsonResponse
    {
        $animal->load(['tutor', 'consultas' => fn ($q) => $q->with('veterinario:id,name')->orderByDesc('data_hora')]);

        return $this->success($animal, 'Animal encontrado.');
    }

    /**
     * PUT /api/animais/{id}
     */
    public function update(UpdateAnimalRequest $request, Animal $animal): JsonResponse
    {
        $animal->update($request->validated());

        return $this->success($animal->fresh('tutor'), 'Animal atualizado com sucesso.');
    }

    /**
     * DELETE /api/animais/{id}
     * Animal com consultas não pode ser excluído, para preservar o histórico.
     */
    public function destroy(Animal $animal): JsonResponse
    {
        if ($animal->consultas()->exists()) {
            return $this->error('Não é possível excluir: o animal possui consultas registradas.', 409);
        }

        $animal->delete();

        return $this->success(null, 'Animal excluído com sucesso.');
    }
}
