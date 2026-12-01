<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\UsuarioController;
use Illuminate\Support\Facades\Route;

/*
| Rotas da API (prefixo /api aplicado automaticamente pelo Laravel).
*/

// Pública: até 5 tentativas de login por minuto (protege contra força bruta).
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');

// Protegidas: exigem "Authorization: Bearer <token>".
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::get('/veterinarios', [UsuarioController::class, 'veterinarios']);

    // Gestão de usuários: somente perfil admin.
    Route::apiResource('usuarios', UsuarioController::class)
        ->parameters(['usuarios' => 'usuario'])
        ->middleware('perfil:admin');

    // Rotas de tutores, animais e consultas (frente do Davi) entram aqui,
    // dentro deste grupo, para ficarem protegidas pelo token.
});
