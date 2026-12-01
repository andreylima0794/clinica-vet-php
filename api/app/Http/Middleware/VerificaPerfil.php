<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Libera a rota apenas para os perfis informados.
 * Uso: ->middleware('perfil:admin') ou ->middleware('perfil:admin,atendente')
 *
 * 401 = não autenticado (quem é você?)  |  403 = autenticado, mas sem permissão.
 */
class VerificaPerfil
{
    public function handle(Request $request, Closure $next, string ...$perfis): Response
    {
        if (! $request->user()?->temPerfil(...$perfis)) {
            throw new AccessDeniedHttpException();
        }

        return $next($request);
    }
}
