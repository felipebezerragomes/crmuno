<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Csrf;
use App\Core\Flash;
use App\Core\Permission;
use App\Core\Request;
use App\Core\Response;
use App\Services\VendedorService;

class VendedorController
{
    private VendedorService $service;

    public function __construct()
    {
        $this->service = new VendedorService();
    }

    public function index(): void
    {
        Permission::requirePermission('vendedores.view');

        Response::view('pages/vendedores/index', [
            'title' => 'Vendedores',
            'vendedores' => $this->service->all(),
        ]);
    }

    public function create(): void
    {
        Permission::requirePermission('vendedores.create');
        $this->renderForm('Criar vendedor', '/vendedores');
    }

    public function store(Request $request): void
    {
        Permission::requirePermission('vendedores.create');

        if (!$this->validCsrf($request)) {
            Response::redirect('/vendedores');
        }

        $result = $this->service->create($request->all());

        if (!$result['ok']) {
            $this->renderForm('Criar vendedor', '/vendedores', $request->all(), $result['errors'], 422);

            return;
        }

        Flash::success('Vendedor criado com sucesso.');
        Response::redirect('/vendedores');
    }

    public function edit(Request $request): void
    {
        Permission::requirePermission('vendedores.update');
        $vendedor = $this->service->find((int) $request->route('id'));

        if (!$vendedor) {
            Flash::error('Vendedor nao encontrado.');
            Response::redirect('/vendedores');
        }

        $this->renderForm('Editar vendedor', '/vendedores/' . $vendedor['id'], $vendedor);
    }

    public function update(Request $request): void
    {
        Permission::requirePermission('vendedores.update');
        $id = (int) $request->route('id');

        if (!$this->validCsrf($request)) {
            Response::redirect('/vendedores/' . $id . '/editar');
        }

        $result = $this->service->update($id, $request->all());

        if (!$result['ok']) {
            $data = array_merge($request->all(), ['id' => $id]);
            $this->renderForm('Editar vendedor', '/vendedores/' . $id, $data, $result['errors'], 422);

            return;
        }

        Flash::success('Vendedor atualizado com sucesso.');
        Response::redirect('/vendedores');
    }

    public function deactivate(Request $request): void
    {
        $this->setActive($request, false, 'Vendedor desativado.');
    }

    public function activate(Request $request): void
    {
        $this->setActive($request, true, 'Vendedor ativado.');
    }

    private function setActive(Request $request, bool $active, string $message): void
    {
        Permission::requirePermission('vendedores.deactivate');
        $id = (int) $request->route('id');

        if (!$this->validCsrf($request)) {
            Response::redirect('/vendedores');
        }

        $result = $this->service->setActive($id, $active);

        if (!$result['ok']) {
            Flash::error(reset($result['errors']) ?: 'Nao foi possivel atualizar o vendedor.');
            Response::redirect('/vendedores');
        }

        Flash::success($message);
        Response::redirect('/vendedores');
    }

    private function renderForm(
        string $title,
        string $action,
        array $vendedor = [],
        array $errors = [],
        int $status = 200
    ): void {
        Response::view('pages/vendedores/form', [
            'title' => $title,
            'action' => $action,
            'vendedor' => $vendedor,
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
