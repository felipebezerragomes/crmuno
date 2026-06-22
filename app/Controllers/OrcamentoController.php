<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Csrf;
use App\Core\Flash;
use App\Core\Permission;
use App\Core\Request;
use App\Core\Response;
use App\Models\HistoricoComercial;
use App\Models\OrcamentoItem;
use App\Services\OrcamentoItemService;
use App\Services\OrcamentoService;

class OrcamentoController
{
    private OrcamentoService $service;

    public function __construct()
    {
        $this->service = new OrcamentoService();
    }

    public function index(Request $request): void
    {
        Permission::requireAny(['orcamentos.view_all', 'orcamentos.view_own']);
        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'status' => trim((string) $request->query('status', '')),
            'ativo' => trim((string) $request->query('ativo', '')),
        ];

        Response::view('pages/orcamentos/index', [
            'title' => 'Orcamentos',
            'orcamentos' => $this->service->all($filters),
            'filters' => $filters,
            'canCreate' => Permission::can('orcamentos.create') || Permission::can('orcamentos.create_own'),
        ]);
    }

    public function create(Request $request): void
    {
        Permission::requireAny(['orcamentos.create', 'orcamentos.create_own']);
        $orcamento = [];
        $negociacaoId = (int) $request->query('negociacao_id', 0);

        if ($negociacaoId > 0) {
            $orcamento = $this->service->prefillFromNegociacao($negociacaoId);
        }

        $this->renderForm('Criar orcamento', '/orcamentos', $orcamento);
    }

    public function createFromNegociacao(Request $request): void
    {
        Permission::requireAny(['orcamentos.create', 'orcamentos.create_own']);
        $negociacaoId = (int) $request->route('id');
        $orcamento = $this->service->prefillFromNegociacao($negociacaoId);

        if (!$orcamento) {
            Flash::error('Negociacao nao encontrada ou fora da sua carteira.');
            Response::redirect('/dashboard');
        }

        $this->renderForm('Criar orcamento', '/negociacoes/' . $negociacaoId . '/orcamentos', $orcamento);
    }

    public function store(Request $request): void
    {
        Permission::requireAny(['orcamentos.create', 'orcamentos.create_own']);

        if (!$this->validCsrf($request)) {
            Response::redirect('/orcamentos');
        }

        $result = $this->service->create($request->all());

        if (!$result['ok']) {
            $this->renderForm('Criar orcamento', '/orcamentos', $request->all(), $result['errors'], 422);

            return;
        }

        Flash::success('Orcamento criado com sucesso.');
        Response::redirect('/orcamentos/' . (int) $result['id']);
    }

    public function storeFromNegociacao(Request $request): void
    {
        Permission::requireAny(['orcamentos.create', 'orcamentos.create_own']);
        $negociacaoId = (int) $request->route('id');

        if (!$this->validCsrf($request)) {
            Response::redirect('/negociacoes/' . $negociacaoId);
        }

        $input = array_merge($request->all(), ['negociacao_id' => $negociacaoId, '_redirect' => 'negociacao']);
        $result = $this->service->create($input);

        if (!$result['ok']) {
            $this->renderForm('Criar orcamento', '/negociacoes/' . $negociacaoId . '/orcamentos', $input, $result['errors'], 422);

            return;
        }

        Flash::success('Orcamento criado com sucesso.');
        Response::redirect('/orcamentos/' . (int) $result['id']);
    }

    public function show(Request $request): void
    {
        Permission::requireAny(['orcamentos.view_all', 'orcamentos.view_own']);
        $record = $this->service->findForCurrentUser((int) $request->route('id'));

        if (!$record) {
            Flash::error('Acesso negado.');
            Response::redirect('/dashboard');
        }

        Response::view('pages/orcamentos/show', [
            'title' => 'Orcamento',
            'orcamento' => $record,
            'itens' => OrcamentoItem::byOrcamento((int) $record['id']),
            'historicos' => HistoricoComercial::byOrcamento((int) $record['id']),
            'produtos' => (new OrcamentoItemService())->products(),
            'canItems' => Permission::can('orcamentos.items') || Permission::can('orcamentos.items_own'),
            'canUpdate' => Permission::can('orcamentos.update') || Permission::can('orcamentos.update_own'),
            'canSend' => Permission::can('orcamentos.send') || Permission::can('orcamentos.send_own'),
            'canApprove' => Permission::can('orcamentos.approve') || Permission::can('orcamentos.approve_own'),
            'canRefuse' => Permission::can('orcamentos.refuse') || Permission::can('orcamentos.refuse_own'),
            'canCancel' => Permission::can('orcamentos.cancel') || Permission::can('orcamentos.cancel_own'),
            'canDuplicate' => Permission::can('orcamentos.create') || Permission::can('orcamentos.create_own'),
        ]);
    }

    public function edit(Request $request): void
    {
        Permission::requireAny(['orcamentos.update', 'orcamentos.update_own']);
        $record = $this->service->findForCurrentUser((int) $request->route('id'));

        if (!$record) {
            Flash::error('Acesso negado.');
            Response::redirect('/dashboard');
        }

        if ($record['status'] !== 'rascunho') {
            Flash::error('Somente orcamento em rascunho pode ser editado.');
            Response::redirect('/orcamentos/' . (int) $record['id']);
        }

        $this->renderForm('Editar orcamento', '/orcamentos/' . $record['id'], $record);
    }

    public function update(Request $request): void
    {
        Permission::requireAny(['orcamentos.update', 'orcamentos.update_own']);
        $id = (int) $request->route('id');

        if (!$this->validCsrf($request)) {
            Response::redirect('/orcamentos/' . $id . '/editar');
        }

        $result = $this->service->update($id, $request->all());

        if (!$result['ok']) {
            $data = array_merge($request->all(), ['id' => $id]);
            $this->renderForm('Editar orcamento', '/orcamentos/' . $id, $data, $result['errors'], 422);

            return;
        }

        Flash::success('Orcamento atualizado com sucesso.');
        Response::redirect('/orcamentos/' . $id);
    }

    public function send(Request $request): void
    {
        Permission::requireAny(['orcamentos.send', 'orcamentos.send_own']);
        $this->statusAction($request, 'send', 'Orcamento marcado como enviado.');
    }

    public function approve(Request $request): void
    {
        Permission::requireAny(['orcamentos.approve', 'orcamentos.approve_own']);
        $this->statusAction($request, 'approve', 'Orcamento aprovado.');
    }

    public function refuse(Request $request): void
    {
        Permission::requireAny(['orcamentos.refuse', 'orcamentos.refuse_own']);
        $this->statusAction($request, 'refuse', 'Orcamento recusado.');
    }

    public function cancel(Request $request): void
    {
        Permission::requireAny(['orcamentos.cancel', 'orcamentos.cancel_own']);
        $this->statusAction($request, 'cancel', 'Orcamento cancelado.');
    }

    public function duplicate(Request $request): void
    {
        Permission::requireAny(['orcamentos.create', 'orcamentos.create_own']);

        if (!$this->validCsrf($request)) {
            Response::redirect('/orcamentos');
        }

        $result = $this->service->duplicate((int) $request->route('id'));

        if (!$result['ok']) {
            Flash::error(reset($result['errors']) ?: 'Nao foi possivel duplicar o orcamento.');
            Response::redirect('/orcamentos');
        }

        Flash::success('Orcamento duplicado com sucesso.');
        Response::redirect('/orcamentos/' . (int) $result['id']);
    }

    private function statusAction(Request $request, string $action, string $message): void
    {
        if (!$this->validCsrf($request)) {
            Response::redirect('/orcamentos');
        }

        $id = (int) $request->route('id');
        $result = match ($action) {
            'send' => $this->service->send($id),
            'approve' => $this->service->approve($id),
            'refuse' => $this->service->refuse($id, (string) $request->input('motivo_recusa', '')),
            'cancel' => $this->service->cancel($id),
            default => ['ok' => false, 'errors' => ['geral' => 'Acao invalida.']],
        };

        if (!$result['ok']) {
            Flash::error(reset($result['errors']) ?: 'Nao foi possivel atualizar o orcamento.');
        } else {
            Flash::success($message);
        }

        Response::redirect('/orcamentos/' . $id);
    }

    private function renderForm(
        string $title,
        string $action,
        array $orcamento = [],
        array $errors = [],
        int $status = 200
    ): void {
        Response::view('pages/orcamentos/form', array_merge($this->service->options(), [
            'title' => $title,
            'action' => $action,
            'orcamento' => $orcamento,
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
}
