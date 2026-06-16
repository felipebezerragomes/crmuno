<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Csrf;
use App\Core\Flash;
use App\Core\Permission;
use App\Core\Request;
use App\Core\Response;
use App\Core\Scope;
use App\Models\Vendedor;
use App\Services\EscritorioService;

class EscritorioController
{
    private EscritorioService $service;

    public function __construct()
    {
        $this->service = new EscritorioService();
    }

    public function index(Request $request): void
    {
        Permission::requireAny(['escritorios.view_all', 'escritorios.view_own']);
        $search = trim((string) $request->query('q', ''));

        Response::view('pages/escritorios/index', [
            'title' => 'Escritorios',
            'escritorios' => $this->service->all($search),
            'search' => $search,
        ]);
    }

    public function create(): void
    {
        Permission::requireAny(['escritorios.create', 'escritorios.create_own']);
        $this->renderForm('Criar escritorio', '/escritorios');
    }

    public function store(Request $request): void
    {
        Permission::requireAny(['escritorios.create', 'escritorios.create_own']);

        if (!$this->validCsrf($request)) {
            Response::redirect('/escritorios');
        }

        $result = $this->service->create($request->all());

        if (!$result['ok']) {
            $this->renderForm('Criar escritorio', '/escritorios', $request->all(), $result['errors'], 422);

            return;
        }

        Flash::success('Escritorio criado com sucesso.');
        Response::redirect('/escritorios');
    }

    public function edit(Request $request): void
    {
        Permission::requireAny(['escritorios.update', 'escritorios.update_own']);
        $record = $this->service->findForCurrentUser((int) $request->route('id'));

        if (!$record) {
            Flash::error('Acesso negado.');
            Response::redirect('/dashboard');
        }

        $this->renderForm('Editar escritorio', '/escritorios/' . $record['id'], $record);
    }

    public function update(Request $request): void
    {
        Permission::requireAny(['escritorios.update', 'escritorios.update_own']);
        $id = (int) $request->route('id');

        if (!$this->validCsrf($request)) {
            Response::redirect('/escritorios/' . $id . '/editar');
        }

        $result = $this->service->update($id, $request->all());

        if (!$result['ok']) {
            $data = array_merge($request->all(), ['id' => $id]);
            $this->renderForm('Editar escritorio', '/escritorios/' . $id, $data, $result['errors'], 422);

            return;
        }

        Flash::success('Escritorio atualizado com sucesso.');
        Response::redirect('/escritorios');
    }

    public function deactivate(Request $request): void
    {
        $this->setActive($request, false, 'Escritorio desativado.');
    }

    public function activate(Request $request): void
    {
        $this->setActive($request, true, 'Escritorio ativado.');
    }

    private function setActive(Request $request, bool $active, string $message): void
    {
        Permission::requireAny(['escritorios.deactivate', 'escritorios.deactivate_own']);

        if (!$this->validCsrf($request)) {
            Response::redirect('/escritorios');
        }

        $result = $this->service->setActive((int) $request->route('id'), $active);

        if (!$result['ok']) {
            Flash::error(reset($result['errors']) ?: 'Nao foi possivel atualizar o escritorio.');
            Response::redirect('/escritorios');
        }

        Flash::success($message);
        Response::redirect('/escritorios');
    }

    private function renderForm(
        string $title,
        string $action,
        array $escritorio = [],
        array $errors = [],
        int $status = 200
    ): void {
        Response::view('pages/escritorios/form', [
            'title' => $title,
            'action' => $action,
            'escritorio' => $escritorio,
            'errors' => $errors,
            'vendedores' => Scope::isAdmin() ? Vendedor::active() : [],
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
}
