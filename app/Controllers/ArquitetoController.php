<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Csrf;
use App\Core\Flash;
use App\Core\Permission;
use App\Core\Request;
use App\Core\Response;
use App\Core\Scope;
use App\Models\Escritorio;
use App\Models\Vendedor;
use App\Services\ArquitetoService;

class ArquitetoController
{
    private ArquitetoService $service;

    public function __construct()
    {
        $this->service = new ArquitetoService();
    }

    public function index(): void
    {
        Permission::requireAny(['arquitetos.view_all', 'arquitetos.view_own']);

        Response::view('pages/arquitetos/index', [
            'title' => 'Especificadores',
            'arquitetos' => $this->service->all(),
        ]);
    }

    public function create(): void
    {
        Permission::requireAny(['arquitetos.create', 'arquitetos.create_own']);
        $this->renderForm('Criar especificador', '/arquitetos');
    }

    public function store(Request $request): void
    {
        Permission::requireAny(['arquitetos.create', 'arquitetos.create_own']);

        if (!$this->validCsrf($request)) {
            Response::redirect('/arquitetos');
        }

        $result = $this->service->create($request->all());

        if (!$result['ok']) {
            $this->renderForm('Criar especificador', '/arquitetos', $request->all(), $result['errors'], 422);

            return;
        }

        Flash::success('Especificador criado com sucesso.');
        Response::redirect('/arquitetos');
    }

    public function edit(Request $request): void
    {
        Permission::requireAny(['arquitetos.update', 'arquitetos.update_own']);
        $record = $this->service->findForCurrentUser((int) $request->route('id'));

        if (!$record) {
            Flash::error('Acesso negado.');
            Response::redirect('/dashboard');
        }

        $this->renderForm('Editar especificador', '/arquitetos/' . $record['id'], $record);
    }

    public function update(Request $request): void
    {
        Permission::requireAny(['arquitetos.update', 'arquitetos.update_own']);
        $id = (int) $request->route('id');

        if (!$this->validCsrf($request)) {
            Response::redirect('/arquitetos/' . $id . '/editar');
        }

        $result = $this->service->update($id, $request->all());

        if (!$result['ok']) {
            $data = array_merge($request->all(), ['id' => $id]);
            $this->renderForm('Editar especificador', '/arquitetos/' . $id, $data, $result['errors'], 422);

            return;
        }

        Flash::success('Especificador atualizado com sucesso.');
        Response::redirect('/arquitetos');
    }

    public function deactivate(Request $request): void
    {
        $this->setActive($request, false, 'Especificador desativado.');
    }

    public function activate(Request $request): void
    {
        $this->setActive($request, true, 'Especificador ativado.');
    }

    private function setActive(Request $request, bool $active, string $message): void
    {
        Permission::requireAny(['arquitetos.deactivate', 'arquitetos.deactivate_own']);

        if (!$this->validCsrf($request)) {
            Response::redirect('/arquitetos');
        }

        $result = $this->service->setActive((int) $request->route('id'), $active);

        if (!$result['ok']) {
            Flash::error(reset($result['errors']) ?: 'Nao foi possivel atualizar o especificador.');
            Response::redirect('/arquitetos');
        }

        Flash::success($message);
        Response::redirect('/arquitetos');
    }

    private function renderForm(
        string $title,
        string $action,
        array $arquiteto = [],
        array $errors = [],
        int $status = 200
    ): void {
        $vendedorId = Scope::isVendedor() ? Scope::currentVendedorIdOrFail() : null;

        Response::view('pages/arquitetos/form', [
            'title' => $title,
            'action' => $action,
            'arquiteto' => $arquiteto,
            'errors' => $errors,
            'vendedores' => Scope::isAdmin() ? Vendedor::active() : [],
            'escritorios' => Escritorio::activeByScope($vendedorId),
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
