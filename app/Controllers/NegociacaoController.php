<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Csrf;
use App\Core\Flash;
use App\Core\Permission;
use App\Core\Request;
use App\Core\Response;
use App\Core\Scope;
use App\Models\Arquiteto;
use App\Models\Atividade;
use App\Models\Cliente;
use App\Models\Escritorio;
use App\Models\FunilEtapa;
use App\Models\HistoricoComercial;
use App\Models\Orcamento;
use App\Models\Reuniao;
use App\Models\TentativaReuniao;
use App\Models\Vendedor;
use App\Services\NegociacaoService;

class NegociacaoController
{
    private NegociacaoService $service;

    public function __construct()
    {
        $this->service = new NegociacaoService();
    }

    public function index(Request $request): void
    {
        Permission::requireAny(['negociacoes.view_all', 'negociacoes.view_own']);
        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'status' => trim((string) $request->query('status', '')),
            'etapa_id' => trim((string) $request->query('etapa_id', '')),
            'ativo' => trim((string) $request->query('ativo', '')),
        ];

        Response::view('pages/negociacoes/index', [
            'title' => 'Negociacoes',
            'negociacoes' => $this->service->all($filters),
            'filters' => $filters,
            'etapas' => FunilEtapa::active(),
            'canCreate' => Permission::can('negociacoes.create') || Permission::can('negociacoes.create_own'),
        ]);
    }

    public function create(): void
    {
        Permission::requireAny(['negociacoes.create', 'negociacoes.create_own']);
        $this->renderForm('Criar negociacao', '/negociacoes');
    }

    public function store(Request $request): void
    {
        Permission::requireAny(['negociacoes.create', 'negociacoes.create_own']);

        if (!$this->validCsrf($request)) {
            Response::redirect('/negociacoes');
        }

        $result = $this->service->create($request->all());

        if (!$result['ok']) {
            $this->renderForm('Criar negociacao', '/negociacoes', $request->all(), $result['errors'], 422);

            return;
        }

        Flash::success('Negociacao criada com sucesso.');
        Response::redirect('/negociacoes/' . (int) $result['id']);
    }

    public function show(Request $request): void
    {
        Permission::requireAny(['negociacoes.view_all', 'negociacoes.view_own']);
        $record = $this->service->findForCurrentUser((int) $request->route('id'));

        if (!$record) {
            Flash::error('Acesso negado.');
            Response::redirect('/dashboard');
        }

        Response::view('pages/negociacoes/show', [
            'title' => 'Negociacao',
            'negociacao' => $record,
            'etapasAbertas' => FunilEtapa::activeForNegotiation(),
            'atividades' => Atividade::byNegociacao((int) $record['id']),
            'tentativas' => TentativaReuniao::byNegociacao((int) $record['id']),
            'reunioes' => Reuniao::byNegociacao((int) $record['id']),
            'orcamentos' => Orcamento::byNegociacao((int) $record['id']),
            'historicos' => HistoricoComercial::byNegociacao((int) $record['id']),
            'canUpdate' => Permission::can('negociacoes.update') || Permission::can('negociacoes.update_own'),
            'canChangeStage' => Permission::can('negociacoes.change_stage') || Permission::can('negociacoes.change_stage_own'),
            'canClose' => Permission::can('negociacoes.close') || Permission::can('negociacoes.close_own'),
            'canReopen' => Permission::can('negociacoes.reopen') || Permission::can('negociacoes.reopen_own'),
            'canCreateAtividade' => Permission::can('atividades.create') || Permission::can('atividades.create_own'),
            'canCompleteAtividade' => Permission::can('atividades.complete') || Permission::can('atividades.complete_own'),
            'canCancelAtividade' => Permission::can('atividades.cancel') || Permission::can('atividades.cancel_own'),
            'canCreateTentativa' => Permission::can('tentativas.create') || Permission::can('tentativas.create_own'),
            'canCreateReuniao' => Permission::can('reunioes.create') || Permission::can('reunioes.create_own'),
            'canCompleteReuniao' => Permission::can('reunioes.complete') || Permission::can('reunioes.complete_own'),
            'canCancelReuniao' => Permission::can('reunioes.cancel') || Permission::can('reunioes.cancel_own'),
            'canCreateOrcamento' => Permission::can('orcamentos.create') || Permission::can('orcamentos.create_own'),
        ]);
    }

    public function edit(Request $request): void
    {
        Permission::requireAny(['negociacoes.update', 'negociacoes.update_own']);
        $record = $this->service->findForCurrentUser((int) $request->route('id'));

        if (!$record) {
            Flash::error('Acesso negado.');
            Response::redirect('/dashboard');
        }

        $this->renderForm('Editar negociacao', '/negociacoes/' . $record['id'], $record);
    }

    public function update(Request $request): void
    {
        Permission::requireAny(['negociacoes.update', 'negociacoes.update_own']);
        $id = (int) $request->route('id');

        if (!$this->validCsrf($request)) {
            Response::redirect('/negociacoes/' . $id . '/editar');
        }

        $result = $this->service->update($id, $request->all());

        if (!$result['ok']) {
            $data = array_merge($request->all(), ['id' => $id]);
            $this->renderForm('Editar negociacao', '/negociacoes/' . $id, $data, $result['errors'], 422);

            return;
        }

        Flash::success('Negociacao atualizada com sucesso.');
        Response::redirect('/negociacoes/' . $id);
    }

    public function changeStage(Request $request): void
    {
        Permission::requireAny(['negociacoes.change_stage', 'negociacoes.change_stage_own']);

        if (!$this->validCsrf($request)) {
            Response::redirect('/negociacoes');
        }

        $id = (int) $request->route('id');
        $result = $this->service->changeStage($id, (int) $request->input('etapa_id', 0));

        if (!$result['ok']) {
            Flash::error(reset($result['errors']) ?: 'Nao foi possivel mudar a etapa.');
        } else {
            Flash::success('Etapa atualizada.');
        }

        $this->redirectAfterAction($request, $id);
    }

    public function win(Request $request): void
    {
        $this->close($request, true);
    }

    public function lose(Request $request): void
    {
        $this->close($request, false);
    }

    public function reopen(Request $request): void
    {
        Permission::requireAny(['negociacoes.reopen', 'negociacoes.reopen_own']);

        if (!$this->validCsrf($request)) {
            Response::redirect('/negociacoes');
        }

        $id = (int) $request->route('id');
        $result = $this->service->reopen($id);

        if (!$result['ok']) {
            Flash::error(reset($result['errors']) ?: 'Nao foi possivel reabrir.');
        } else {
            Flash::success('Negociacao reaberta.');
        }

        $this->redirectAfterAction($request, $id);
    }

    public function deactivate(Request $request): void
    {
        $this->setActive($request, false, 'Negociacao desativada.');
    }

    public function activate(Request $request): void
    {
        $this->setActive($request, true, 'Negociacao ativada.');
    }

    private function close(Request $request, bool $won): void
    {
        Permission::requireAny(['negociacoes.close', 'negociacoes.close_own']);

        if (!$this->validCsrf($request)) {
            Response::redirect('/negociacoes');
        }

        $id = (int) $request->route('id');
        $result = $won
            ? $this->service->closeWon($id)
            : $this->service->closeLost($id, (string) $request->input('motivo_perda', ''));

        if (!$result['ok']) {
            Flash::error(reset($result['errors']) ?: 'Nao foi possivel encerrar.');
        } else {
            Flash::success($won ? 'Negociacao marcada como ganha.' : 'Negociacao marcada como perdida.');
        }

        $this->redirectAfterAction($request, $id);
    }

    private function setActive(Request $request, bool $active, string $message): void
    {
        Permission::requireAny(['negociacoes.update', 'negociacoes.update_own']);

        if (!$this->validCsrf($request)) {
            Response::redirect('/negociacoes');
        }

        $id = (int) $request->route('id');
        $result = $this->service->setActive($id, $active);

        if (!$result['ok']) {
            Flash::error(reset($result['errors']) ?: 'Nao foi possivel atualizar a negociacao.');
        } else {
            Flash::success($message);
        }

        $this->redirectAfterAction($request, $id);
    }

    private function renderForm(
        string $title,
        string $action,
        array $negociacao = [],
        array $errors = [],
        int $status = 200
    ): void {
        $vendedorId = Scope::isVendedor() ? Scope::currentVendedorIdOrFail() : null;
        $isClosed = isset($negociacao['status']) && $negociacao['status'] !== 'aberta';

        Response::view('pages/negociacoes/form', [
            'title' => $title,
            'action' => $action,
            'negociacao' => $negociacao,
            'errors' => $errors,
            'vendedores' => Scope::isAdmin() ? Vendedor::active() : [],
            'clientes' => Cliente::activeByScope($vendedorId),
            'arquitetos' => Arquiteto::activeByScope($vendedorId),
            'escritorios' => Escritorio::activeByScope($vendedorId),
            'etapas' => $isClosed ? FunilEtapa::active() : FunilEtapa::activeForNegotiation(),
            'isAdmin' => Scope::isAdmin(),
        ], $status);
    }

    private function validCsrf(Request $request): bool
    {
        if (Csrf::verify((string) $request->input('_csrf_token', ''))) {
            return true;
        }

        Flash::error('Sessao expirada. Tente novamente.');

        return false;
    }

    private function redirectAfterAction(Request $request, int $id): void
    {
        $target = (string) $request->input('_redirect', 'show');

        if ($target === 'funil') {
            Response::redirect('/funil');
        }

        if ($target === 'index') {
            Response::redirect('/negociacoes');
        }

        Response::redirect('/negociacoes/' . $id);
    }
}
