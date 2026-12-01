<?php

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // API não tem tela de login: visitante sem token recebe 401, não redirecionamento.
        $middleware->redirectGuestsTo(fn () => null);

        // Uso nas rotas: ->middleware('perfil:admin')
        $middleware->alias([
            'perfil' => \App\Http\Middleware\VerificaPerfil::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Toda rota /api/* responde em JSON, nunca em HTML.
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Converte os erros para o mesmo formato do trait ApiResponse.
        $exceptions->render(function (Throwable $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            $erro = fn (string $mensagem, int $codigo, mixed $errors = null) => response()->json([
                'status' => 'error',
                'message' => $mensagem,
                'errors' => $errors,
            ], $codigo, [], JSON_UNESCAPED_UNICODE);

            return match (true) {
                $e instanceof ValidationException => $erro('Dados inválidos.', 422, $e->errors()),
                $e instanceof AuthenticationException => $erro('Não autenticado. Envie um token válido.', 401),
                $e instanceof AuthorizationException,
                $e instanceof AccessDeniedHttpException => $erro('Você não tem permissão para esta ação.', 403),
                $e instanceof ModelNotFoundException,
                $e instanceof NotFoundHttpException => $erro('Recurso não encontrado.', 404),
                $e instanceof MethodNotAllowedHttpException => $erro('Método HTTP não permitido nesta rota.', 405),
                $e instanceof ThrottleRequestsException => $erro('Muitas tentativas. Aguarde um minuto e tente novamente.', 429),
                $e instanceof HttpExceptionInterface =>$erro($e->getMessage() ?: 'Erro na requisição.', $e->getStatusCode()),
                // Erro inesperado: registra no log, mas não expõe detalhes do código.
                default => $erro('Erro interno do servidor.', 500),
            };
        });
    })->create();
