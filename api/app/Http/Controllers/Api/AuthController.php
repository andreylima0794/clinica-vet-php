<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

/**
 * Autenticação da API por token (Laravel Sanctum).
 *
 * O cliente faz login, recebe um token e o envia nas próximas requisições
 * no cabeçalho "Authorization: Bearer <token>".
 */
class AuthController extends Controller
{
    use ApiResponse;

    public function login(LoginRequest $request): JsonResponse
    {
        $user = User::where('email', $request->email)->first();

        // Mensagem genérica: não revela se o erro foi no e-mail ou na senha.
        if (! $user || ! Hash::check($request->password, $user->password)) {
            return $this->error('Credenciais inválidas.', 401);
        }

        if (! $user->ativo) {
            return $this->error('Usuário inativo. Procure o administrador.', 403);
        }

        $minutos = config('sanctum.expiration');
        $expiraEm = $minutos ? now()->addMinutes($minutos) : null;

        // O Sanctum guarda apenas o hash do token no banco.
        $token = $user->createToken('api', ['*'], $expiraEm)->plainTextToken;

        return $this->success([
            'token' => $token,
            'tipo' => 'Bearer',
            'expira_em' => $expiraEm?->toIso8601String(),
            'usuario' => $user,
        ], 'Login realizado com sucesso.');
    }

    public function me(Request $request): JsonResponse
    {
        return $this->success($request->user(), 'Usuário autenticado.');
    }

    public function logout(Request $request): JsonResponse
    {
        // Apaga só o token usado nesta requisição; outros dispositivos continuam logados.
        $request->user()->currentAccessToken()->delete();

        return $this->success(null, 'Logout realizado com sucesso.');
    }
}
