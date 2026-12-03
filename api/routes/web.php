<?php

use Illuminate\Support\Facades\Route;

/*
| Este projeto é somente API: todas as rotas ficam em routes/api.php.
| A raiz apenas informa, em JSON, onde a API está (não há views HTML).
*/

Route::get('/', fn () => response()->json([
    'status' => 'success',
    'message' => 'Clínica Vet API. Use as rotas em /api (comece por POST /api/login).',
    'data' => ['api' => url('/api')],
], 200, [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
