<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Csrf;
use App\Core\Flash;
use App\Core\Permission;
use App\Core\Request;
use App\Core\Response;
use App\Services\AtividadeService;

class AtividadeController
{
    private AtividadeService $service;

    public function __construct()
    {
        $this->service = new AtividadeService();
    }

    public function index(Request $request): void
    {
        Permission::requireAny(['atividades.view_all', 'atividades.view_own']);
        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'status' => trim((string) $request->query('status', '')),
            'ativo' => trim((string) $request->query('ativo', '')),
        ];

        Response::view('pages/atividades/index', [
            'title' => 'Atividades',
            'atividades' => $this->service->all($filters),
            'filters' => $filters,
        ]);
    }

    public function create(Request $request): void
    {
        Permission::requireAny(['atividades.create', 'atividades.create_own']);
        $atividade = [];
        $negociacaoId = (int) $request->query('negociacao_id', 0);

        if ($negociacaoId > 0) {
            $atividade = $this->service->prefillFromNegociacao($negociacaoId);
        }

        $this->renderForm('Criar atividade', '/atividades', $atividade);
    }

    public function createFromNegociacao(Request $request): void
    {
        Permission::requireAny(['atividades.create', 'atividades.create_own']);
        $negociacaoId = (int) $request->route('id');
        $atividade = $this->service->prefillFromNegociacao($negociacaoId);

        if (!$atividade) {
            Flash::error('Negociacao nao encontrada ou fora da sua carteira.');
            Response::redirect('/dashboard');
        }

        $this->renderForm('Criar atividade', '/negociacoes/' . $negociacaoId . '/atividades', $atividade);
    }

    public function store(Request $request): void
    {
        Permission::requireAny(['atividades.create', 'atividades.create_own']);

        if (!$this->validCsrf($request)) {
            Response::redirect('/atividades');
        }

        $result = $this->service->create($request->all());

        if (!$result['ok']) {
            $this->renderForm('Criar atividade', '/atividades', $request->all(), $result['errors'], 422);

            return;
        }

        Flash::success('Atividade criada com sucesso.');
        $this->redirectAfterAction($request, '/atividades');
    }

    public function storeFromNegociacao(Request $request): void
    {
        Permission::requireAny(['atividades.create', 'atividades.create_own']);
        $negociacaoId = (int) $request->route('id');

        if (!$this->validCsrf($request)) {
            Response::redirect('/negociacoes/' . $negociacaoId);
        }

        $input = array_merge($request->all(), ['negociacao_id' => $negociacaoId, '_redirect' => 'negociacao']);
        $result = $this->service->create($input);

        if (!$result['ok']) {
            $this->renderForm('Criar atividade', '/negociacoes/' . $negociacaoId . '/atividades', $input, $result['errors'], 422);

            return;
        }

        Flash::success('Atividade criada com sucesso.');
        Response::redirect('/negociacoes/' . $negociacaoId);
    }

    public function edit(Request $request): void
    {
        Permission::requireAny(['atividades.update', 'atividades.update_own']);
        $record = $this->service->findForCurrentUser((int) $request->route('id'));

        if (!$record) {
            Flash::error('Acesso negado.');
            Response::redirect('/dashboard');
        }

        $this->renderForm('Editar atividade', '/atividades/' . $record['id'], $record);
    }

    public function update(Request $request): void
    {
        Permission::requireAny(['atividades.update', 'atividades.update_own']);
        $id = (int) $request->route('id');

        if (!$this->validCsrf($request)) {
            Response::redirect('/atividades/' . $id . '/editar');
        }

        $result = $this->service->update($id, $request->all());

        if (!$result['ok']) {
            $data = array_merge($request->all(), ['id' => $id]);
            $this->renderForm('Editar atividade', '/atividades/' . $id, $data, $result['errors'], 422);

            return;
        }

        Flash::success('Atividade atualizada com sucesso.');
        $this->redirectAfterAction($request, '/atividades');
    }

    public function complete(Request $request): void
    {
        Permission::requireAny(['atividades.complete', 'atividades.complete_own']);
        $this->statusAction($request, 'complete', 'Atividade marcada como realizada.');
    }

    public function cancel(Request $request): void
    {
        Permission::requireAny(['atividades.cancel', 'atividades.cancel_own']);
        $this->statusAction($request, 'cancel', 'Atividade cancelada.');
    }

    public function deactivate(Request $request): void
    {
        $this->setActive($request, false, 'Atividade desativada.');
    }

    public function activate(Request $request): void
    {
        $this->setActive($request, true, 'Atividade ativada.');
    }

    private function statusAction(Request $request, string $action, string $message): void
    {
        if (!$this->validCsrf($request)) {
            Response::redirect('/atividades');
        }

        $id = (int) $request->route('id');
        $result = $action === 'complete' ? $this->service->complete($id) : $this->service->cancel($id);

        if (!$result['ok']) {
            Flash::error(reset($result['errors']) ?: 'Nao foi possivel atualizar a atividade.');
        } else {
            Flash::success($message);
        }

        $this->redirectAfterAction($request, '/atividades');
    }

    private function setActive(Request $request, bool $active, string $message): void
    {
        Permission::requireAny(['atividades.update', 'atividades.update_own']);

        if (!$this->validCsrf($request)) {
            Response::redirect('/atividades');
        }

        $result = $this->service->setActive((int) $request->route('id'), $active);

        if (!$result['ok']) {
            Flash::error(reset($result['errors']) ?: 'Nao foi possivel atualizar a atividade.');
        } else {
            Flash::success($message);
        }

        $this->redirectAfterAction($request, '/atividades');
    }

    private function renderForm(
        string $title,
        string $action,
        array $atividade = [],
        array $errors = [],
        int $status = 200
    ): void {
        Response::view('pages/atividades/form', array_merge($this->service->options(), [
            'title' => $title,
            'action' => $action,
            'atividade' => $atividade,
            'errors' => $errors,
        ]), $status);
    }

    private function validCsrf(Request $request): bool
    {
        if (Csrf::verify((string) $request->input('_csrf_token', ''))) {
            return true;
        }

        Flash::error('Sessao expirada. Tente novamente.');

        return false;
    }

    private function redirectAfterAction(Request $request, string $default): void
    {
        $negociacaoId = (int) $request->input('negociacao_id', 0);

        if ((string) $request->input('_redirect', '') === 'negociacao' && $negociacaoId > 0) {
            Response::redirect('/negociacoes/' . $negociacaoId);
        }

        Response::redirect($default);
    }
}
