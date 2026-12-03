<?php

namespace App\Core;

/**
 * Sessão do usuário no front-end.
 *
 * Diferença para o T2: a senha não é mais conferida aqui. O login é feito na
 * API (POST /api/login), que devolve um token. O token fica guardado na sessão
 * do PHP e é enviado em todas as requisições seguintes.
 */
class Auth
{
    public static function login(array $usuario, string $token): void
    {
        session_regenerate_id(true);
        $_SESSION['api_token'] = $token;
        $_SESSION['usuario_id'] = $usuario['id'];
        $_SESSION['usuario_nome'] = $usuario['name'];
        $_SESSION['usuario_perfil'] = $usuario['perfil'];
    }

    public static function logout(): void
    {
        $_SESSION = [];
        session_destroy();
    }

    public static function token(): ?string
    {
        return $_SESSION['api_token'] ?? null;
    }

    public static function check(): bool
    {
        return isset($_SESSION['usuario_id'], $_SESSION['api_token']);
    }

    public static function user(): ?array
    {
        if (!self::check()) {
            return null;
        }

        return [
            'id' => $_SESSION['usuario_id'],
            'nome' => $_SESSION['usuario_nome'],
            'perfil' => $_SESSION['usuario_perfil'],
        ];
    }

    public static function requireLogin(): void
    {
        if (!self::check()) {
            header('Location: /login');
            exit;
        }
    }

    /**
     * Esconde as telas de admin de quem não é admin. A API também bloqueia
     * (403), então a regra vale mesmo que alguém chame a API direto.
     */
    public static function requireRole(string $perfil): void
    {
        self::requireLogin();

        if ($_SESSION['usuario_perfil'] !== $perfil) {
            http_response_code(403);
            require __DIR__ . '/../Views/layout/403.php';
            exit;
        }
    }
}
