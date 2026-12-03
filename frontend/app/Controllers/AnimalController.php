<?php

namespace App\Controllers;

use App\Core\ApiException;
use App\Core\Auth;
use App\Core\Controller;
use App\Entities\Animal;
use App\Repositories\AnimalRepository;
use App\Repositories\TutorRepository;

class AnimalController extends Controller
{
    private AnimalRepository $animais;
    private TutorRepository $tutores;

    public function __construct()
    {
        $this->animais = new AnimalRepository();
        $this->tutores = new TutorRepository();
    }

    public function index(): void
    {
        Auth::requireLogin();
        $this->render('animais/index', ['animais' => $this->animais->all()]);
    }

    public function novo(): void
    {
        Auth::requireLogin();
        $this->formulario(null);
    }

    public function criar(): void
    {
        Auth::requireLogin();
        $this->salvar(null);
    }

    public function editar(string $id): void
    {
        Auth::requireLogin();
        $this->formulario($this->buscar((int) $id));
    }

    public function atualizar(string $id): void
    {
        Auth::requireLogin();
        $this->salvar($this->buscar((int) $id)->id);
    }

    private function formulario(?Animal $animal): void
    {
        $this->render('animais/form', [
            'animal' => $animal,
            'tutores' => $this->tutores->all(),
            'old' => $_SESSION['old'] ?? [],
            'erros' => $_SESSION['erros'] ?? [],
        ]);
        unset($_SESSION['old'], $_SESSION['erros']);
    }

    /** A validação (tutor existente, peso positivo, nascimento não futuro) é feita pela API. */
    private function salvar(?int $id): void
    {
        $dados = $this->dadosDoFormulario();

        try {
            if ($id) {
                $this->animais->update($id, $dados);
                $this->flash('sucesso', 'Animal atualizado com sucesso.');
            } else {
                $this->animais->create($dados);
                $this->flash('sucesso', 'Animal cadastrado com sucesso.');
            }
        } catch (ApiException $e) {
            $this->voltarComErros($e, $dados, $id ? "/animais/editar/{$id}" : '/animais/novo');
        }

        $this->redirect('/animais');
    }

    /** Busca o animal pelo id ou volta para a listagem com mensagem de erro. */
    private function buscar(int $id): Animal
    {
        $animal = $this->animais->find($id);

        if (!$animal) {
            $this->flash('erro', 'Animal não encontrado.');
            $this->redirect('/animais');
        }

        return $animal;
    }
}
