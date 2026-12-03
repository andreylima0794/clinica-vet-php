<?php

namespace App\Controllers;

use App\Core\ApiException;
use App\Core\Auth;
use App\Core\Controller;
use App\Entities\Consulta;
use App\Repositories\AnimalRepository;
use App\Repositories\ConsultaRepository;

class ConsultaController extends Controller
{
    private ConsultaRepository $consultas;
    private AnimalRepository $animais;

    public function __construct()
    {
        $this->consultas = new ConsultaRepository();
        $this->animais = new AnimalRepository();
    }

    public function index(): void
    {
        Auth::requireLogin();

        $filtros = [
            'status' => $_GET['status'] ?? '',
            'veterinario_id' => $_GET['veterinario_id'] ?? '',
            'data_inicio' => $_GET['data_inicio'] ?? '',
            'data_fim' => $_GET['data_fim'] ?? '',
        ];

        try {
            $consultas = $this->consultas->all($filtros);
        } catch (ApiException $e) {
            if (!$e->ehValidacao()) {
                throw $e;
            }
            // Filtro recusado pela API (ex.: data final antes da inicial)
            $this->flash('erro', $e->mensagens());
            $consultas = [];
        }

        $this->render('consultas/index', [
            'consultas' => $consultas,
            'veterinarios' => $this->consultas->veterinarios(),
            'filtros' => $filtros,
        ]);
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

    private function formulario(?Consulta $consulta): void
    {
        $this->render('consultas/form', [
            'consulta' => $consulta,
            'animais' => $this->animais->all(),
            'veterinarios' => $this->consultas->veterinarios(),
            'old' => $_SESSION['old'] ?? [],
            'erros' => $_SESSION['erros'] ?? [],
        ]);
        unset($_SESSION['old'], $_SESSION['erros']);
    }

    /**
     * O formulário tem data e hora separadas; a API recebe "data_hora" (AAAA-MM-DD HH:MM).
     * A validação (horário duplicado, consulta no passado, veterinário ativo) é feita pela API.
     */
    private function salvar(?int $id): void
    {
        $dados = $this->dadosDoFormulario();

        $payload = [
            'animal_id' => $dados['animal_id'] ?? '',
            'veterinario_id' => $dados['veterinario_id'] ?? '',
            'data_hora' => trim(($dados['data'] ?? '') . ' ' . ($dados['hora'] ?? '')),
            'status' => $dados['status'] ?? Consulta::STATUS_AGENDADA,
            'observacoes' => $dados['observacoes'] ?? '',
        ];

        try {
            if ($id) {
                $this->consultas->update($id, $payload);
                $this->flash('sucesso', 'Consulta atualizada com sucesso.');
            } else {
                $this->consultas->create($payload);
                $this->flash('sucesso', 'Consulta agendada com sucesso.');
            }
        } catch (ApiException $e) {
            // O erro de "data_hora" aparece embaixo do campo de data do formulário.
            $this->voltarComErros($e, $dados, $id ? "/consultas/editar/{$id}" : '/consultas/novo', ['data_hora' => 'data']);
        }

        $this->redirect('/consultas');
    }

    /** Busca a consulta pelo id ou volta para a listagem com mensagem de erro. */
    private function buscar(int $id): Consulta
    {
        $consulta = $this->consultas->find($id);

        if (!$consulta) {
            $this->flash('erro', 'Consulta não encontrada.');
            $this->redirect('/consultas');
        }

        return $consulta;
    }
}
