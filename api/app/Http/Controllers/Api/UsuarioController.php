<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Usuario\StoreUsuarioRequest;
use App\Http\Requests\Usuario\UpdateUsuarioRequest;
use App\Models\User;
use App\Traits\ApiResponse;
use App\Traits\ValidaFiltros;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * CRUD de usuários do sistema. Todas as rotas exigem perfil admin.
 */
class UsuarioController extends Controller
{
    use ApiResponse, ValidaFiltros;

    /**
     * GET /api/usuarios?nome=&perfil=&ativo=
     */
    public function index(Request $request): JsonResponse
    {
        $this->validarFiltros($request, [
            'nome' => ['nullable', 'string', 'max:150'],
            'perfil' => ['nullable', Rule::in(User::PERFIS)],
            'ativo' => ['nullable', 'in:0,1,true,false'],
        ]);

        $usuarios = User::query()
            ->when($request->filled('nome'), fn ($q) => $q->where('name', 'like', '%'.$request->nome.'%'))
            ->when($request->filled('perfil'), fn ($q) => $q->where('perfil', $request->perfil))
            ->when($request->has('ativo'), fn ($q) => $q->where('ativo', $request->boolean('ativo')))
            ->orderBy('name')
            ->get();

        return $this->success($usuarios, 'Lista de usuários.');
    }

    /**
     * POST /api/usuarios
     */
    public function store(StoreUsuarioRequest $request): JsonResponse
    {
        $usuario = User::create($request->validated());

        return $this->success($usuario, 'Usuário criado com sucesso.', 201);
    }

    /**
     * GET /api/usuarios/{id}
     */
    public function show(User $usuario): JsonResponse
    {
        return $this->success($usuario, 'Usuário encontrado.');
    }

    /**
     * PUT /api/usuarios/{id}
     */
    public function update(UpdateUsuarioRequest $request, User $usuario): JsonResponse
    {
        $dados = $request->validated();

        if ($usuario->is($request->user()) && $this->tiraPropriaPermissao($dados)) {
            return $this->error('Você não pode inativar nem remover o perfil admin da sua própria conta.', 422);
        }

        $usuario->update($dados);

        // Usuário inativado perde o acesso imediatamente.
        if (! $usuario->ativo) {
            $usuario->tokens()->delete();
        }

        return $this->success($usuario->fresh(), 'Usuário atualizado com sucesso.');
    }

    /**
     * DELETE /api/usuarios/{id}
     * Soft delete: preserva o histórico (ex.: consultas do veterinário).
     */
    public function destroy(Request $request, User $usuario): JsonResponse
    {
        if ($usuario->is($request->user())) {
            return $this->error('Você não pode excluir a sua própria conta.', 422);
        }

        $usuario->tokens()->delete();
        $usuario->delete();

        return $this->success(null, 'Usuário removido com sucesso.');
    }

    /**
     * GET /api/veterinarios — lista enxuta para o agendamento de consultas.
     * Disponível para qualquer usuário autenticado.
     */
    public function veterinarios(): JsonResponse
    {
        $veterinarios = User::where('perfil', User::PERFIL_VETERINARIO)
            ->where('ativo', true)
            ->orderBy('name')
            ->get(['id', 'name', 'email']);

        return $this->success($veterinarios, 'Lista de veterinários ativos.');
    }

    private function tiraPropriaPermissao(array $dados): bool
    {
        $inativando = array_key_exists('ativo', $dados) && ! $dados['ativo'];
        $trocandoPerfil = isset($dados['perfil']) && $dados['perfil'] !== User::PERFIL_ADMIN;

        return $inativando || $trocandoPerfil;
    }
}
