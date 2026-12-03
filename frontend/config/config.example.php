<?php
// Copie este arquivo para config/config.php e ajuste o endereço da API.
// config/config.php NÃO deve ser versionado (já está no .gitignore).
//
// Este front-end não acessa o banco de dados: todos os dados vêm da API do
// Trabalho 3 (pasta api/), que precisa estar rodando.

return [
    'api' => [
        // Endereço da API, incluindo o /api do final.
        'url' => 'http://127.0.0.1:8000/api',
    ],

    'app' => [
        'name' => 'Clínica Vet',
        'url' => 'http://localhost:8080',
    ],
];
