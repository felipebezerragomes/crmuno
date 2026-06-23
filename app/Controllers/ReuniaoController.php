<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Csrf;
use App\Core\Flash;
use App\Core\Permission;
use App\Core\Request;
use App\Core\Response;
use App\Services\ReuniaoService;

class ReuniaoController
{
    private ReuniaoService $service;

    public function __construct()
    {
        $this->service = new ReuniaoService();
    }

    public function index(Request $request): void
    {
        Permission::requireAny(['reunioes.view_all', 'reunioes.view_own']);
        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'status' => trim((string) $request->query('status', '')),
            'ativo' => trim((string) $request->query('ativo', '')),
        ];

        Response::view('pages/reunioes/index', [
            'title' => 'Reuniões',
            'reunioes' => $this->service->all($filters),
            'filters' => $filters,
        ]);
    }

    public function create(Request $request): void
    {
        Permission::requireAny(['reunioes.create', 'reunioes.create_own']);
        $reuniao = [];
        $negociacaoId = (int) $request->query('negociacao_id', 0);

        if ($negociacaoId > 0) {
            $reuniao = $this->service->prefillFromNegociacao($negociacaoId);
        }

        $this->renderForm('Agendar reuniao', '/reunioes', $reuniao);
    }

    public function createFromNegociacao(Request $request): void
    {
        Permission::requireAny(['reunioes.create', 'reunioes.create_own']);
        $negociacaoId = (int) $request->route('id');
        $reuniao = $this->service->prefillFromNegociacao($negociacaoId);

        if (!$reuniao) {
            Flash::error('Negociacao nao encontrada ou fora da sua carteira.');
            Response::redirect('/dashboard');
        }

        $this->renderForm('Agendar reuniao', '/negociacoes/' . $negociacaoId . '/reunioes', $reuniao);
    }

    public function store(Request $request): void
    {
        Permission::requireAny(['reunioes.create', 'reunioes.create_own']);

        if (!$this->validCsrf($request)) {
            Response::redirect('/reunioes');
        }

        $result = $this->service->create($request->all());

        if (!$result['ok']) {
            $this->renderForm('Agendar reuniao', '/reunioes', $request->all(), $result['errors'], 422);

            return;
        }

        Flash::success('Reuniao criada com sucesso.');
        $this->redirectAfterAction($request, '/reunioes/' . (int) $result['id']);
    }

    public function storeFromNegociacao(Request $request): void
    {
        Permission::requireAny(['reunioes.create', 'reunioes.create_own']);
        $negociacaoId = (int) $request->route('id');

        if (!$this->validCsrf($request)) {
            Response::redirect('/negociacoes/' . $negociacaoId);
        }

        $input = array_merge($request->all(), ['negociacao_id' => $negociacaoId, '_redirect' => 'negociacao']);
        $result = $this->service->create($input);

        if (!$result['ok']) {
            $this->renderForm('Agendar reuniao', '/negociacoes/' . $negociacaoId . '/reunioes', $input, $result['errors'], 422);

            return;
        }

        Flash::success('Reuniao criada com sucesso.');
        Response::redirect('/negociacoes/' . $negociacaoId);
    }

    public function show(Request $request): void
    {
        Permission::requireAny(['reunioes.view_all', 'reunioes.view_own']);
        $record = $this->service->findForCurrentUser((int) $request->route('id'));

        if (!$record) {
            Flash::error('Acesso negado.');
            Response::redirect('/dashboard');
        }

        Response::view('pages/reunioes/show', [
            'title' => 'Reunião',
            'reuniao' => $record,
        ]);
    }

    public function edit(Request $request): void
    {
        Permission::requireAny(['reunioes.update', 'reunioes.update_own']);
        $record = $this->service->findForCurrentUser((int) $request->route('id'));

        if (!$record) {
            Flash::error('Acesso negado.');
            Response::redirect('/dashboard');
        }

        $this->renderForm('Editar reuniao', '/reunioes/' . $record['id'], $record);
    }

    public function update(Request $request): void
    {
        Permission::requireAny(['reunioes.update', 'reunioes.update_own']);
        $id = (int) $request->route('id');

        if (!$this->validCsrf($request)) {
            Response::redirect('/reunioes/' . $id . '/editar');
        }

        $result = $this->service->update($id, $request->all());

        if (!$result['ok']) {
            $data = array_merge($request->all(), ['id' => $id]);
            $this->renderForm('Editar reuniao', '/reunioes/' . $id, $data, $result['errors'], 422);

            return;
        }

        Flash::success('Reuniao atualizada com sucesso.');
        $this->redirectAfterAction($request, '/reunioes/' . $id);
    }

    public function complete(Request $request): void
    {
        Permission::requireAny(['reunioes.complete', 'reunioes.complete_own']);

        if (!$this->validCsrf($request)) {
            Response::redirect('/reunioes');
        }

        $id = (int) $request->route('id');
        $result = $this->service->complete($id, $request->all());

        if (!$result['ok']) {
            Flash::error(reset($result['errors']) ?: 'Nao foi possivel realizar a reuniao.');
        } else {
            Flash::success('Reuniao marcada como realizada.');
        }

        $this->redirectAfterAction($request, '/reunioes/' . $id);
    }

    public function cancel(Request $request): void
    {
        Permission::requireAny(['reunioes.cancel', 'reunioes.cancel_own']);

        if (!$this->validCsrf($request)) {
            Response::redirect('/reunioes');
        }

        $id = (int) $request->route('id');
        $result = $this->service->cancel($id);

        if (!$result['ok']) {
            Flash::error(reset($result['errors']) ?: 'Nao foi possivel cancelar a reuniao.');
        } else {
            Flash::success('Reuniao cancelada.');
        }

        $this->redirectAfterAction($request, '/reunioes/' . $id);
    }

    public function deactivate(Request $request): void
    {
        $this->setActive($request, false, 'Reuniao desativada.');
    }

    public function activate(Request $request): void
    {
        $this->setActive($request, true, 'Reuniao ativada.');
    }

    private function setActive(Request $request, bool $active, string $message): void
    {
        Permission::requireAny(['reunioes.update', 'reunioes.update_own']);

        if (!$this->validCsrf($request)) {
            Response::redirect('/reunioes');
        }

        $result = $this->service->setActive((int) $request->route('id'), $active);

        if (!$result['ok']) {
            Flash::error(reset($result['errors']) ?: 'Nao foi possivel atualizar a reuniao.');
        } else {
            Flash::success($message);
        }

        $this->redirectAfterAction($request, '/reunioes');
    }

    private function renderForm(
        string $title,
        string $action,
        array $reuniao = [],
        array $errors = [],
        int $status = 200
    ): void {
        Response::view('pages/reunioes/form', array_merge($this->service->options(), [
            'title' => $title,
            'action' => $action,
            'reuniao' => $reuniao,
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
