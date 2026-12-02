<?php

use App\Http\Controllers\Api\AnimalController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ConsultaController;
use App\Http\Controllers\Api\TutorController;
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

    // Tutores, animais e consultas: qualquer usuário autenticado.
    // apiResource gera GET (lista e um), POST, PUT e DELETE de cada recurso.
    // parameters(): nome do parâmetro na URL no singular em português
    // (sem isso o Laravel tentaria "tutore" e "animai").
    Route::apiResource('tutores', TutorController::class)
        ->parameters(['tutores' => 'tutor']);

    Route::apiResource('animais', AnimalController::class)
        ->parameters(['animais' => 'animal']);

    Route::apiResource('consultas', ConsultaController::class)
        ->parameters(['consultas' => 'consulta']);
});
