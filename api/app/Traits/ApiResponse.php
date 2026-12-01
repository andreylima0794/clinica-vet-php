<?php

namespace App\Traits;

use Illuminate\Http\JsonResponse;

/**
 * Padrão único de resposta da API.
 *
 * Sucesso: { "status": "success", "message": "...", "data": ... }
 * Erro:    { "status": "error",   "message": "...", "errors": ... }
 */
trait ApiResponse
{
    protected function success(mixed $data = null, string $message = 'OK', int $code = 200): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'message' => $message,
            'data' => $data,
        ], $code, [], JSON_UNESCAPED_UNICODE);
    }

    protected function error(string $message, int $code = 400, mixed $errors = null): JsonResponse
    {
        return response()->json([
            'status' => 'error',
            'message' => $message,
            'errors' => $errors,
        ], $code, [], JSON_UNESCAPED_UNICODE);
    }
}
