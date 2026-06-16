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
use App\Models\Vendedor;
use App\Services\ClienteService;

class ClienteController
{
    private ClienteService $service;

    public function __construct()
    {
        $this->service = new ClienteService();
    }

    public function index(Request $request): void
    {
        Permission::requireAny(['clientes.view_all', 'clientes.view_own']);
        $search = trim((string) $request->query('q', ''));

        Response::view('pages/clientes/index', [
            'title' => 'Clientes',
            'clientes' => $this->service->all($search),
            'search' => $search,
        ]);
    }

    public function create(): void
    {
        Permission::requireAny(['clientes.create', 'clientes.create_own']);
        $this->renderForm('Criar cliente', '/clientes');
    }

    public function store(Request $request): void
    {
        Permission::requireAny(['clientes.create', 'clientes.create_own']);

        if (!$this->validCsrf($request)) {
            Response::redirect('/clientes');
        }

        $result = $this->service->create($request->all());

        if (!$result['ok']) {
            $this->renderForm('Criar cliente', '/clientes', $request->all(), $result['errors'], 422);

            return;
        }

        Flash::success('Cliente criado com sucesso.');
        Response::redirect('/clientes');
    }

    public function edit(Request $request): void
    {
        Permission::requireAny(['clientes.update', 'clientes.update_own']);
        $record = $this->service->findForCurrentUser((int) $request->route('id'));

        if (!$record) {
            Flash::error('Acesso negado.');
            Response::redirect('/dashboard');
        }

        $this->renderForm('Editar cliente', '/clientes/' . $record['id'], $record);
    }

    public function update(Request $request): void
    {
        Permission::requireAny(['clientes.update', 'clientes.update_own']);
        $id = (int) $request->route('id');

        if (!$this->validCsrf($request)) {
            Response::redirect('/clientes/' . $id . '/editar');
        }

        $result = $this->service->update($id, $request->all());

        if (!$result['ok']) {
            $data = array_merge($request->all(), ['id' => $id]);
            $this->renderForm('Editar cliente', '/clientes/' . $id, $data, $result['errors'], 422);

            return;
        }

        Flash::success('Cliente atualizado com sucesso.');
        Response::redirect('/clientes');
    }

    public function deactivate(Request $request): void
    {
        $this->setActive($request, false, 'Cliente desativado.');
    }

    public function activate(Request $request): void
    {
        $this->setActive($request, true, 'Cliente ativado.');
    }

    private function setActive(Request $request, bool $active, string $message): void
    {
        Permission::requireAny(['clientes.deactivate', 'clientes.deactivate_own']);

        if (!$this->validCsrf($request)) {
            Response::redirect('/clientes');
        }

        $result = $this->service->setActive((int) $request->route('id'), $active);

        if (!$result['ok']) {
            Flash::error(reset($result['errors']) ?: 'Nao foi possivel atualizar o cliente.');
            Response::redirect('/clientes');
        }

        Flash::success($message);
        Response::redirect('/clientes');
    }

    private function renderForm(
        string $title,
        string $action,
        array $cliente = [],
        array $errors = [],
        int $status = 200
    ): void {
        $vendedorId = Scope::isVendedor() ? Scope::currentVendedorIdOrFail() : null;

        Response::view('pages/clientes/form', [
            'title' => $title,
            'action' => $action,
            'cliente' => $cliente,
            'errors' => $errors,
            'vendedores' => Scope::isAdmin() ? Vendedor::active() : [],
            'arquitetos' => Arquiteto::activeByScope($vendedorId),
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
