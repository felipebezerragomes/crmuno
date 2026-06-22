<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Csrf;
use App\Core\Flash;
use App\Core\Permission;
use App\Core\Request;
use App\Core\Response;
use App\Models\EventoConvite;
use App\Models\EventoOrcamento;
use App\Models\HistoricoComercial;
use App\Services\EventoService;

class EventoController
{
    private EventoService $service;

    public function __construct()
    {
        $this->service = new EventoService();
    }

    public function index(Request $request): void
    {
        Permission::requireAny(['eventos.view_all', 'eventos.view_own']);
        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'status' => trim((string) $request->query('status', '')),
            'categoria' => trim((string) $request->query('categoria', '')),
            'ativo' => trim((string) $request->query('ativo', '')),
        ];

        Response::view('pages/eventos/index', [
            'title' => 'Eventos',
            'eventos' => $this->service->all($filters),
            'filters' => $filters,
            'canCreate' => Permission::can('eventos.create') || Permission::can('eventos.create_own'),
        ]);
    }

    public function create(): void
    {
        Permission::requireAny(['eventos.create', 'eventos.create_own']);
        $this->renderForm('Criar evento', '/eventos');
    }

    public function store(Request $request): void
    {
        Permission::requireAny(['eventos.create', 'eventos.create_own']);
        if (!$this->validCsrf($request)) {
            Response::redirect('/eventos');
        }

        $result = $this->service->create($request->all());
        if (!$result['ok']) {
            $this->renderForm('Criar evento', '/eventos', $request->all(), $result['errors'], 422);
            return;
        }

        Flash::success('Evento criado com sucesso.');
        Response::redirect('/eventos/' . (int) $result['id']);
    }

    public function show(Request $request): void
    {
        Permission::requireAny(['eventos.view_all', 'eventos.view_own']);
        $record = $this->service->findForCurrentUser((int) $request->route('id'));
        if (!$record) {
            Flash::error('Acesso negado.');
            Response::redirect('/dashboard');
        }

        Response::view('pages/eventos/show', [
            'title' => 'Evento',
            'evento' => $record,
            'convites' => EventoConvite::byEvento((int) $record['id']),
            'convitesResumo' => EventoConvite::summary((int) $record['id']),
            'custos' => EventoOrcamento::byEvento((int) $record['id']),
            'historicos' => HistoricoComercial::byEntity('evento', (int) $record['id']),
            'canUpdate' => Permission::can('eventos.update') || Permission::can('eventos.update_own'),
            'canCancel' => Permission::can('eventos.cancel') || Permission::can('eventos.cancel_own'),
            'canComplete' => Permission::can('eventos.complete') || Permission::can('eventos.complete_own'),
            'canDeactivate' => Permission::can('eventos.deactivate') || Permission::can('eventos.deactivate_own'),
            'canCreateInvite' => Permission::can('eventos.convites.create') || Permission::can('eventos.convites.create_own'),
            'canCreateCost' => Permission::can('eventos.orcamento.create') || Permission::can('eventos.orcamento.create_own'),
        ]);
    }

    public function edit(Request $request): void
    {
        Permission::requireAny(['eventos.update', 'eventos.update_own']);
        $record = $this->service->findForCurrentUser((int) $request->route('id'));
        if (!$record) {
            Flash::error('Acesso negado.');
            Response::redirect('/dashboard');
        }
        if (!in_array($record['status'], ['rascunho', 'agendado'], true)) {
            Flash::error('Evento realizado ou cancelado nao permite edicao principal.');
            Response::redirect('/eventos/' . (int) $record['id']);
        }

        $this->renderForm('Editar evento', '/eventos/' . (int) $record['id'], $record);
    }

    public function update(Request $request): void
    {
        Permission::requireAny(['eventos.update', 'eventos.update_own']);
        $id = (int) $request->route('id');
        if (!$this->validCsrf($request)) {
            Response::redirect('/eventos/' . $id . '/editar');
        }

        $result = $this->service->update($id, $request->all());
        if (!$result['ok']) {
            $this->renderForm('Editar evento', '/eventos/' . $id, array_merge($request->all(), ['id' => $id]), $result['errors'], 422);
            return;
        }

        Flash::success('Evento atualizado com sucesso.');
        Response::redirect('/eventos/' . $id);
    }

    public function cancel(Request $request): void
    {
        Permission::requireAny(['eventos.cancel', 'eventos.cancel_own']);
        $this->statusAction($request, 'cancel', 'Evento cancelado.');
    }

    public function complete(Request $request): void
    {
        Permission::requireAny(['eventos.complete', 'eventos.complete_own']);
        $this->statusAction($request, 'complete', 'Evento marcado como realizado.');
    }

    public function deactivate(Request $request): void
    {
        $this->setActive($request, false, 'Evento desativado.');
    }

    public function activate(Request $request): void
    {
        $this->setActive($request, true, 'Evento ativado.');
    }

    private function statusAction(Request $request, string $action, string $message): void
    {
        $id = (int) $request->route('id');
        if (!$this->validCsrf($request)) {
            Response::redirect('/eventos/' . $id);
        }
        $result = $action === 'complete' ? $this->service->complete($id) : $this->service->cancel($id);
        if (!$result['ok']) {
            Flash::error(reset($result['errors']) ?: 'Nao foi possivel atualizar o evento.');
        } else {
            Flash::success($message);
        }
        Response::redirect('/eventos/' . $id);
    }

    private function setActive(Request $request, bool $active, string $message): void
    {
        Permission::requireAny(['eventos.deactivate', 'eventos.deactivate_own']);
        $id = (int) $request->route('id');
        if (!$this->validCsrf($request)) {
            Response::redirect('/eventos/' . $id);
        }
        $result = $this->service->setActive($id, $active);
        if (!$result['ok']) {
            Flash::error(reset($result['errors']) ?: 'Nao foi possivel atualizar o evento.');
        } else {
            Flash::success($message);
        }
        Response::redirect('/eventos/' . $id);
    }

    private function renderForm(string $title, string $action, array $evento = [], array $errors = [], int $status = 200): void
    {
        Response::view('pages/eventos/form', array_merge($this->service->options(), [
            'title' => $title,
            'action' => $action,
            'evento' => $evento,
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
