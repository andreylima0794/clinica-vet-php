<?php

namespace App\Core;

abstract class Controller
{
    protected function render(string $view, array $data = []): void
    {
        extract($data);
        $viewPath = __DIR__ . "/../Views/{$view}.php";

        if (!file_exists($viewPath)) {
            throw new \RuntimeException("View não encontrada: {$view}");
        }

        require $viewPath;
    }

    protected function redirect(string $path): void
    {
        header("Location: {$path}");
        exit;
    }

    protected function flash(string $tipo, string $mensagem): void
    {
        $_SESSION['flash'][] = ['tipo' => $tipo, 'mensagem' => $mensagem];
    }

    /** Dados do formulário com espaços extras removidos. */
    protected function dadosDoFormulario(): array
    {
        return array_map(fn($valor) => is_string($valor) ? trim($valor) : $valor, $_POST);
    }

    /**
     * Quando a API recusa os dados (422), guarda os erros por campo e o que foi
     * digitado e volta para o formulário — mesmo comportamento do T2, mas agora
     * quem valida é a API. Outros erros seguem para o tratamento global.
     */
    protected function voltarComErros(ApiException $e, array $dados, string $formulario, array $renomear = []): void
    {
        if (!$e->ehValidacao()) {
            throw $e;
        }

        $_SESSION['erros'] = $e->errosPorCampo($renomear);

        // Erro que não é de um campo específico: mostra como mensagem no topo.
        if (!$_SESSION['erros']) {
            $this->flash('erro', $e->getMessage());
        }
        $_SESSION['old'] = $dados;
        $this->redirect($formulario);
    }
}
