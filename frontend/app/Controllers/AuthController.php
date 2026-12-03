<?php

namespace App\Controllers;

use App\Core\ApiClient;
use App\Core\ApiException;
use App\Core\Auth;
use App\Core\Controller;

class AuthController extends Controller
{
    public function showLogin(): void
    {
        if (Auth::check()) {
            $this->redirect($this->paginaInicial());
        }

        $this->render('auth/login', ['old' => $_SESSION['old'] ?? []]);
        unset($_SESSION['old']);
    }

    /** Faz o login na API (POST /api/login) e guarda o token na sessão. */
    public function login(): void
    {
        $email = trim($_POST['email'] ?? '');
        $senha = $_POST['senha'] ?? '';

        if ($email === '' || $senha === '') {
            $this->flash('erro', 'Preencha e-mail e senha.');
            $_SESSION['old'] = ['email' => $email];
            $this->redirect('/login');
        }

        try {
            $resposta = (new ApiClient())->post('/login', ['email' => $email, 'password' => $senha]);
        } catch (ApiException $e) {
            // 401: credenciais erradas | 403: usuário inativo | 429: muitas tentativas
            $this->flash('erro', $e->status === 401 ? 'E-mail ou senha inválidos.' : $e->getMessage());
            $_SESSION['old'] = ['email' => $email];
            $this->redirect('/login');
        }

        Auth::login($resposta['usuario'], $resposta['token']);
        $this->redirect($this->paginaInicial());
    }

    /** Revoga o token na API (POST /api/logout) e encerra a sessão. */
    public function logout(): void
    {
        try {
            (new ApiClient())->post('/logout');
        } catch (ApiException) {
            // Token já expirado ou API fora do ar: a sessão local é encerrada mesmo assim.
        }

        Auth::logout();
        $this->redirect('/login');
    }

    private function paginaInicial(): string
    {
        $usuario = Auth::user();

        return $usuario !== null && $usuario['perfil'] === 'admin' ? '/usuarios' : '/consultas';
    }
}
