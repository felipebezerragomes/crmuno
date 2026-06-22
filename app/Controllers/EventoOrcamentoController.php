<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Csrf;
use App\Core\Flash;
use App\Core\Permission;
use App\Core\Request;
use App\Core\Response;
use App\Services\EventoOrcamentoService;

class EventoOrcamentoController
{
    private EventoOrcamentoService $service;

    public function __construct()
    {
        $this->service = new EventoOrcamentoService();
    }

    public function index(Request $request): void
    {
        Permission::requireAny(['eventos.orcamento.view_all', 'eventos.orcamento.view_own']);
        $eventoId = (int) $request->route('id');
        $evento = $this->service->eventForCurrentUser($eventoId);
        if (!$evento) {
            Flash::error('Acesso negado.');
            Response::redirect('/dashboard');
        }

        Response::view('pages/evento_orcamentos/index', [
            'title' => 'Custos do evento',
            'evento' => $evento,
            'custos' => $this->service->all($eventoId),
            'canCreate' => Permission::can('eventos.orcamento.create') || Permission::can('eventos.orcamento.create_own'),
            'canUpdate' => Permission::can('eventos.orcamento.update') || Permission::can('eventos.orcamento.update_own'),
            'canCancel' => Permission::can('eventos.orcamento.cancel') || Permission::can('eventos.orcamento.cancel_own'),
        ]);
    }

    public function create(Request $request): void
    {
        Permission::requireAny(['eventos.orcamento.create', 'eventos.orcamento.create_own']);
        $eventoId = (int) $request->route('id');
        $evento = $this->service->eventForCurrentUser($eventoId);
        if (!$evento) {
            Flash::error('Acesso negado.');
            Response::redirect('/dashboard');
        }
        $this->renderForm($evento, 'Criar custo do evento', '/eventos/' . $eventoId . '/orcamento');
    }

    public function store(Request $request): void
    {
        Permission::requireAny(['eventos.orcamento.create', 'eventos.orcamento.create_own']);
        $eventoId = (int) $request->route('id');
        if (!$this->validCsrf($request)) {
            Response::redirect('/eventos/' . $eventoId . '/orcamento');
        }
        $evento = $this->service->eventForCurrentUser($eventoId);
        if (!$evento) {
            Flash::error('Acesso negado.');
            Response::redirect('/dashboard');
        }
        $result = $this->service->create($eventoId, $request->all());
        if (!$result['ok']) {
            $this->renderForm($evento, 'Criar custo do evento', '/eventos/' . $eventoId . '/orcamento', $request->all(), $result['errors'], 422);
            return;
        }
        Flash::success('Custo criado com sucesso.');
        Response::redirect('/eventos/' . $eventoId . '/orcamento');
    }

    public function edit(Request $request): void
    {
        Permission::requireAny(['eventos.orcamento.update', 'eventos.orcamento.update_own']);
        $eventoId = (int) $request->route('id');
        $custo = $this->service->findForCurrentUser($eventoId, (int) $request->route('orcamentoId'));
        $evento = $this->service->eventForCurrentUser($eventoId);
        if (!$evento || !$custo) {
            Flash::error('Acesso negado.');
            Response::redirect('/dashboard');
        }
        $this->renderForm($evento, 'Editar custo do evento', '/eventos/' . $eventoId . '/orcamento/' . (int) $custo['id'], $custo);
    }

    public function update(Request $request): void
    {
        Permission::requireAny(['eventos.orcamento.update', 'eventos.orcamento.update_own']);
        $eventoId = (int) $request->route('id');
        $custoId = (int) $request->route('orcamentoId');
        if (!$this->validCsrf($request)) {
            Response::redirect('/eventos/' . $eventoId . '/orcamento');
        }
        $evento = $this->service->eventForCurrentUser($eventoId);
        if (!$evento) {
            Flash::error('Acesso negado.');
            Response::redirect('/dashboard');
        }
        $result = $this->service->update($eventoId, $custoId, $request->all());
        if (!$result['ok']) {
            $this->renderForm($evento, 'Editar custo do evento', '/eventos/' . $eventoId . '/orcamento/' . $custoId, array_merge($request->all(), ['id' => $custoId]), $result['errors'], 422);
            return;
        }
        Flash::success('Custo atualizado com sucesso.');
        Response::redirect('/eventos/' . $eventoId . '/orcamento');
    }

    public function cancel(Request $request): void
    {
        Permission::requireAny(['eventos.orcamento.cancel', 'eventos.orcamento.cancel_own']);
        $this->action($request, 'cancel', 'Custo cancelado.');
    }

    public function deactivate(Request $request): void
    {
        Permission::requireAny(['eventos.orcamento.update', 'eventos.orcamento.update_own']);
        $this->action($request, 'deactivate', 'Custo desativado.');
    }

    public function activate(Request $request): void
    {
        Permission::requireAny(['eventos.orcamento.update', 'eventos.orcamento.update_own']);
        $this->action($request, 'activate', 'Custo ativado.');
    }

    private function action(Request $request, string $action, string $message): void
    {
        $eventoId = (int) $request->route('id');
        $custoId = (int) $request->route('orcamentoId');
        if (!$this->validCsrf($request)) {
            Response::redirect('/eventos/' . $eventoId . '/orcamento');
        }
        $result = match ($action) {
            'cancel' => $this->service->cancel($eventoId, $custoId),
            'deactivate' => $this->service->setActive($eventoId, $custoId, false),
            'activate' => $this->service->setActive($eventoId, $custoId, true),
            default => ['ok' => false, 'errors' => ['geral' => 'Acao invalida.']],
        };
        if (!$result['ok']) {
            Flash::error(reset($result['errors']) ?: 'Nao foi possivel atualizar o custo.');
        } else {
            Flash::success($message);
        }
        Response::redirect('/eventos/' . $eventoId . '/orcamento');
    }

    private function renderForm(array $evento, string $title, string $action, array $custo = [], array $errors = [], int $status = 200): void
    {
        Response::view('pages/evento_orcamentos/form', [
            'title' => $title,
            'action' => $action,
            'evento' => $evento,
            'custo' => $custo,
            'errors' => $errors,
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
}
