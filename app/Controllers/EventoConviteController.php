<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Csrf;
use App\Core\Flash;
use App\Core\Permission;
use App\Core\Request;
use App\Core\Response;
use App\Services\EventoConviteService;

class EventoConviteController
{
    private EventoConviteService $service;

    public function __construct()
    {
        $this->service = new EventoConviteService();
    }

    public function index(Request $request): void
    {
        Permission::requireAny(['eventos.convites.view_all', 'eventos.convites.view_own']);
        $eventoId = (int) $request->route('id');
        $evento = $this->service->eventForCurrentUser($eventoId);
        if (!$evento) {
            Flash::error('Acesso negado.');
            Response::redirect('/dashboard');
        }

        Response::view('pages/evento_convites/index', [
            'title' => 'Convites do evento',
            'evento' => $evento,
            'convites' => $this->service->all($eventoId),
            'canCreate' => Permission::can('eventos.convites.create') || Permission::can('eventos.convites.create_own'),
            'canUpdate' => Permission::can('eventos.convites.update') || Permission::can('eventos.convites.update_own'),
            'canPresence' => Permission::can('eventos.convites.presence') || Permission::can('eventos.convites.presence_own'),
        ]);
    }

    public function create(Request $request): void
    {
        Permission::requireAny(['eventos.convites.create', 'eventos.convites.create_own']);
        $eventoId = (int) $request->route('id');
        $evento = $this->service->eventForCurrentUser($eventoId);
        if (!$evento) {
            Flash::error('Acesso negado.');
            Response::redirect('/dashboard');
        }
        $this->renderForm($evento, 'Criar convite', '/eventos/' . $eventoId . '/convites');
    }

    public function store(Request $request): void
    {
        Permission::requireAny(['eventos.convites.create', 'eventos.convites.create_own']);
        $eventoId = (int) $request->route('id');
        if (!$this->validCsrf($request)) {
            Response::redirect('/eventos/' . $eventoId . '/convites');
        }
        $evento = $this->service->eventForCurrentUser($eventoId);
        if (!$evento) {
            Flash::error('Acesso negado.');
            Response::redirect('/dashboard');
        }
        $result = $this->service->create($eventoId, $request->all());
        if (!$result['ok']) {
            $this->renderForm($evento, 'Criar convite', '/eventos/' . $eventoId . '/convites', $request->all(), $result['errors'], 422);
            return;
        }
        Flash::success('Convite criado com sucesso.');
        Response::redirect('/eventos/' . $eventoId . '/convites');
    }

    public function edit(Request $request): void
    {
        Permission::requireAny(['eventos.convites.update', 'eventos.convites.update_own']);
        $eventoId = (int) $request->route('id');
        $convite = $this->service->findForCurrentUser($eventoId, (int) $request->route('conviteId'));
        $evento = $this->service->eventForCurrentUser($eventoId);
        if (!$evento || !$convite) {
            Flash::error('Acesso negado.');
            Response::redirect('/dashboard');
        }
        $this->renderForm($evento, 'Editar convite', '/eventos/' . $eventoId . '/convites/' . (int) $convite['id'], $convite);
    }

    public function update(Request $request): void
    {
        Permission::requireAny(['eventos.convites.update', 'eventos.convites.update_own']);
        $eventoId = (int) $request->route('id');
        $conviteId = (int) $request->route('conviteId');
        if (!$this->validCsrf($request)) {
            Response::redirect('/eventos/' . $eventoId . '/convites');
        }
        $evento = $this->service->eventForCurrentUser($eventoId);
        if (!$evento) {
            Flash::error('Acesso negado.');
            Response::redirect('/dashboard');
        }
        $result = $this->service->update($eventoId, $conviteId, $request->all());
        if (!$result['ok']) {
            $this->renderForm($evento, 'Editar convite', '/eventos/' . $eventoId . '/convites/' . $conviteId, array_merge($request->all(), ['id' => $conviteId]), $result['errors'], 422);
            return;
        }
        Flash::success('Convite atualizado com sucesso.');
        Response::redirect('/eventos/' . $eventoId . '/convites');
    }

    public function confirm(Request $request): void
    {
        Permission::requireAny(['eventos.convites.update', 'eventos.convites.update_own']);
        $this->action($request, 'confirm', 'Convite confirmado.');
    }

    public function refuse(Request $request): void
    {
        Permission::requireAny(['eventos.convites.update', 'eventos.convites.update_own']);
        $this->action($request, 'refuse', 'Convite recusado.');
    }

    public function present(Request $request): void
    {
        Permission::requireAny(['eventos.convites.presence', 'eventos.convites.presence_own']);
        $this->action($request, 'present', 'Presenca confirmada.');
    }

    public function absent(Request $request): void
    {
        Permission::requireAny(['eventos.convites.presence', 'eventos.convites.presence_own']);
        $this->action($request, 'absent', 'Ausencia confirmada.');
    }

    public function deactivate(Request $request): void
    {
        Permission::requireAny(['eventos.convites.update', 'eventos.convites.update_own']);
        $this->activeAction($request, false, 'Convite desativado.');
    }

    public function activate(Request $request): void
    {
        Permission::requireAny(['eventos.convites.update', 'eventos.convites.update_own']);
        $this->activeAction($request, true, 'Convite ativado.');
    }

    private function action(Request $request, string $action, string $message): void
    {
        $eventoId = (int) $request->route('id');
        $conviteId = (int) $request->route('conviteId');
        if (!$this->validCsrf($request)) {
            Response::redirect('/eventos/' . $eventoId . '/convites');
        }
        $result = match ($action) {
            'confirm' => $this->service->confirm($eventoId, $conviteId),
            'refuse' => $this->service->refuse($eventoId, $conviteId),
            'present' => $this->service->present($eventoId, $conviteId),
            'absent' => $this->service->absent($eventoId, $conviteId),
            default => ['ok' => false, 'errors' => ['geral' => 'Acao invalida.']],
        };
        if (!$result['ok']) {
            Flash::error(reset($result['errors']) ?: 'Nao foi possivel atualizar o convite.');
        } else {
            Flash::success($message);
        }
        Response::redirect('/eventos/' . $eventoId . '/convites');
    }

    private function activeAction(Request $request, bool $active, string $message): void
    {
        $eventoId = (int) $request->route('id');
        if (!$this->validCsrf($request)) {
            Response::redirect('/eventos/' . $eventoId . '/convites');
        }
        $result = $this->service->setActive($eventoId, (int) $request->route('conviteId'), $active);
        if (!$result['ok']) {
            Flash::error(reset($result['errors']) ?: 'Nao foi possivel atualizar o convite.');
        } else {
            Flash::success($message);
        }
        Response::redirect('/eventos/' . $eventoId . '/convites');
    }

    private function renderForm(array $evento, string $title, string $action, array $convite = [], array $errors = [], int $status = 200): void
    {
        Response::view('pages/evento_convites/form', array_merge($this->service->options(), [
            'title' => $title,
            'action' => $action,
            'evento' => $evento,
            'convite' => $convite,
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
