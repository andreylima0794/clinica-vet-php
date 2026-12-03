<?php

namespace App\Controllers;

use App\Core\ApiException;
use App\Core\Auth;
use App\Core\Controller;
use App\Repositories\UsuarioRepository;

class UsuarioController extends Controller
{
    private UsuarioRepository $usuarios;

    public function __construct()
    {
        $this->usuarios = new UsuarioRepository();
    }

    public function index(): void
    {
        Auth::requireRole('admin');
        $this->render('usuarios/index', ['usuarios' => $this->usuarios->all()]);
    }

    public function create(): void
    {
        Auth::requireRole('admin');
        $temErro = !empty($_SESSION['flash']);
        $this->render('usuarios/form', [
            'usuario' => null,
            'old' => $temErro ? ($_SESSION['old'] ?? []) : [],
        ]);
        unset($_SESSION['old']);
    }

    public function store(): void
    {
        Auth::requireRole('admin');
        $dados = $this->dadosDoFormulario();

        try {
            // Os nomes dos campos da API seguem o padrão do Laravel (name, password...).
            $this->usuarios->create([
                'name' => $dados['nome'] ?? '',
                'email' => $dados['email'] ?? '',
                'perfil' => $dados['perfil'] ?? '',
                'password' => $_POST['senha'] ?? '',
                'password_confirmation' => $_POST['senha_confirmacao'] ?? '',
            ]);
        } catch (ApiException $e) {
            $this->voltarComMensagem($e, $dados, '/usuarios/novo');
        }

        $this->flash('sucesso', 'Usuário cadastrado com sucesso.');
        $this->redirect('/usuarios');
    }

    public function edit(string $id): void
    {
        Auth::requireRole('admin');
        $id = (int) $id;
        $usuario = $this->usuarios->find($id);

        if (!$usuario) {
            $this->flash('erro', 'Usuário não encontrado.');
            $this->redirect('/usuarios');
        }

        $temErro = !empty($_SESSION['flash']);
        $this->render('usuarios/form', [
            'usuario' => $usuario,
            'old' => $temErro ? ($_SESSION['old'] ?? []) : [],
        ]);
        unset($_SESSION['old']);
    }

    public function update(string $id): void
    {
        Auth::requireRole('admin');
        $id = (int) $id;
        $dados = $this->dadosDoFormulario();

        try {
            $this->usuarios->update($id, [
                'name' => $dados['nome'] ?? '',
                'email' => $dados['email'] ?? '',
                'perfil' => $dados['perfil'] ?? '',
            ]);
        } catch (ApiException $e) {
            $this->voltarComMensagem($e, $dados, "/usuarios/editar/{$id}");
        }

        $this->flash('sucesso', 'Usuário atualizado com sucesso.');
        $this->redirect('/usuarios');
    }

    public function inativar(string $id): void
    {
        Auth::requireRole('admin');
        $usuario = $this->usuarios->find((int) $id);

        if ($usuario) {
            try {
                $this->usuarios->setAtivo($usuario, !$usuario->ativo);
            } catch (ApiException $e) {
                // Ex.: o admin tentando inativar a própria conta (a API recusa com 422).
                $this->flash('erro', $e->getMessage());
            }
        }

        $this->redirect('/usuarios');
    }

    /**
     * O formulário de usuários do T2 mostra os erros numa mensagem só (flash),
     * então as mensagens da API são juntadas num texto.
     */
    private function voltarComMensagem(ApiException $e, array $dados, string $formulario): void
    {
        if (!$e->ehValidacao()) {
            throw $e;
        }

        $this->flash('erro', $e->mensagens());
        unset($dados['senha'], $dados['senha_confirmacao']);
        $_SESSION['old'] = $dados;
        $this->redirect($formulario);
    }
}
