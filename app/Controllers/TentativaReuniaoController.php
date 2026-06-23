<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Csrf;
use App\Core\Flash;
use App\Core\Permission;
use App\Core\Request;
use App\Core\Response;
use App\Services\TentativaReuniaoService;

class TentativaReuniaoController
{
    private TentativaReuniaoService $service;

    public function __construct()
    {
        $this->service = new TentativaReuniaoService();
    }

    public function index(Request $request): void
    {
        Permission::requireAny(['tentativas.view_all', 'tentativas.view_own']);
        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'ativo' => trim((string) $request->query('ativo', '')),
        ];

        Response::view('pages/tentativas_reuniao/index', [
            'title' => 'Tentativas de reunião',
            'tentativas' => $this->service->all($filters),
            'filters' => $filters,
        ]);
    }

    public function create(Request $request): void
    {
        Permission::requireAny(['tentativas.create', 'tentativas.create_own']);
        $tentativa = [];
        $negociacaoId = (int) $request->query('negociacao_id', 0);

        if ($negociacaoId > 0) {
            $tentativa = $this->service->prefillFromNegociacao($negociacaoId);
        }

        $this->renderForm('Registrar tentativa', '/tentativas-reuniao', $tentativa);
    }

    public function createFromNegociacao(Request $request): void
    {
        Permission::requireAny(['tentativas.create', 'tentativas.create_own']);
        $negociacaoId = (int) $request->route('id');
        $tentativa = $this->service->prefillFromNegociacao($negociacaoId);

        if (!$tentativa) {
            Flash::error('Negociacao nao encontrada ou fora da sua carteira.');
            Response::redirect('/dashboard');
        }

        $this->renderForm('Registrar tentativa', '/negociacoes/' . $negociacaoId . '/tentativas-reuniao', $tentativa);
    }

    public function store(Request $request): void
    {
        Permission::requireAny(['tentativas.create', 'tentativas.create_own']);

        if (!$this->validCsrf($request)) {
            Response::redirect('/tentativas-reuniao');
        }

        $result = $this->service->create($request->all());

        if (!$result['ok']) {
            $this->renderForm('Registrar tentativa', '/tentativas-reuniao', $request->all(), $result['errors'], 422);

            return;
        }

        Flash::success('Tentativa registrada com sucesso.');
        $this->redirectAfterAction($request, '/tentativas-reuniao');
    }

    public function storeFromNegociacao(Request $request): void
    {
        Permission::requireAny(['tentativas.create', 'tentativas.create_own']);
        $negociacaoId = (int) $request->route('id');

        if (!$this->validCsrf($request)) {
            Response::redirect('/negociacoes/' . $negociacaoId);
        }

        $input = array_merge($request->all(), ['negociacao_id' => $negociacaoId, '_redirect' => 'negociacao']);
        $result = $this->service->create($input);

        if (!$result['ok']) {
            $this->renderForm('Registrar tentativa', '/negociacoes/' . $negociacaoId . '/tentativas-reuniao', $input, $result['errors'], 422);

            return;
        }

        Flash::success('Tentativa registrada com sucesso.');
        Response::redirect('/negociacoes/' . $negociacaoId);
    }

    public function edit(Request $request): void
    {
        Permission::requireAny(['tentativas.update', 'tentativas.update_own']);
        $record = $this->service->findForCurrentUser((int) $request->route('id'));

        if (!$record) {
            Flash::error('Acesso negado.');
            Response::redirect('/dashboard');
        }

        $this->renderForm('Editar tentativa', '/tentativas-reuniao/' . $record['id'], $record);
    }

    public function update(Request $request): void
    {
        Permission::requireAny(['tentativas.update', 'tentativas.update_own']);
        $id = (int) $request->route('id');

        if (!$this->validCsrf($request)) {
            Response::redirect('/tentativas-reuniao/' . $id . '/editar');
        }

        $result = $this->service->update($id, $request->all());

        if (!$result['ok']) {
            $data = array_merge($request->all(), ['id' => $id]);
            $this->renderForm('Editar tentativa', '/tentativas-reuniao/' . $id, $data, $result['errors'], 422);

            return;
        }

        Flash::success('Tentativa atualizada com sucesso.');
        $this->redirectAfterAction($request, '/tentativas-reuniao');
    }

    public function deactivate(Request $request): void
    {
        $this->setActive($request, false, 'Tentativa desativada.');
    }

    public function activate(Request $request): void
    {
        $this->setActive($request, true, 'Tentativa ativada.');
    }

    private function setActive(Request $request, bool $active, string $message): void
    {
        Permission::requireAny(['tentativas.update', 'tentativas.update_own']);

        if (!$this->validCsrf($request)) {
            Response::redirect('/tentativas-reuniao');
        }

        $result = $this->service->setActive((int) $request->route('id'), $active);

        if (!$result['ok']) {
            Flash::error(reset($result['errors']) ?: 'Nao foi possivel atualizar a tentativa.');
        } else {
            Flash::success($message);
        }

        $this->redirectAfterAction($request, '/tentativas-reuniao');
    }

    private function renderForm(
        string $title,
        string $action,
        array $tentativa = [],
        array $errors = [],
        int $status = 200
    ): void {
        Response::view('pages/tentativas_reuniao/form', array_merge($this->service->options(), [
            'title' => $title,
            'action' => $action,
            'tentativa' => $tentativa,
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
