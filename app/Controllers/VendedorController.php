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
    private VendedorService $vendedores;

    public function __construct()
    {
        $this->vendedores = new VendedorService();
    }

    public function index(): void
    {
        Permission::requirePermission('vendedores.view');

        Response::view('pages/vendedores/index', [
            'title' => 'Vendedores',
            'vendedores' => $this->vendedores->all(),
        ]);
    }

    public function create(): void
    {
        Permission::requirePermission('vendedores.create');
        $this->renderForm('Criar vendedor', '/vendedores', null, []);
    }

    public function store(Request $request): void
    {
        Permission::requirePermission('vendedores.create');

        if (!$this->validCsrf($request)) {
            Response::redirect('/vendedores/novo');
        }

        $result = $this->vendedores->create($request->all());

        if (!$result['ok']) {
            $this->renderForm('Criar vendedor', '/vendedores', $result['data'] ?? $request->all(), $result['errors'], 422);

            return;
        }

        Flash::success('Vendedor criado com sucesso.');
        Response::redirect('/vendedores');
    }

    public function edit(Request $request): void
    {
        Permission::requirePermission('vendedores.update');

        $vendedor = $this->findOrRedirect((int) $request->route('id'));
        $this->renderForm('Editar vendedor', '/vendedores/' . $vendedor['id'], $vendedor, [], 200, true);
    }

    public function update(Request $request): void
    {
        Permission::requirePermission('vendedores.update');

        $id = (int) $request->route('id');
        $vendedor = $this->findOrRedirect($id);

        if (!$this->validCsrf($request)) {
            Response::redirect('/vendedores/' . $id . '/editar');
        }

        $result = $this->vendedores->update($id, $request->all());

        if (!$result['ok']) {
            $data = array_merge($vendedor, $result['data'] ?? []);
            $this->renderForm('Editar vendedor', '/vendedores/' . $id, $data, $result['errors'], 422, true);

            return;
        }

        Flash::success('Vendedor atualizado com sucesso.');
        Response::redirect('/vendedores');
    }

    public function deactivate(Request $request): void
    {
        Permission::requirePermission('vendedores.deactivate');
        $this->changeStatus($request, false);
    }

    public function activate(Request $request): void
    {
        Permission::requirePermission('vendedores.deactivate');
        $this->changeStatus($request, true);
    }

    private function changeStatus(Request $request, bool $active): void
    {
        if (!$this->validCsrf($request)) {
            Response::redirect('/vendedores');
        }

        $result = $this->vendedores->setActive((int) $request->route('id'), $active);
        $result['ok']
            ? Flash::success($active ? 'Vendedor ativado.' : 'Vendedor desativado.')
            : Flash::error($result['message']);

        Response::redirect('/vendedores');
    }

    private function renderForm(string $title, string $action, ?array $vendedor, array $errors, int $status = 200, bool $editing = false): void
    {
        Response::view('pages/vendedores/form', [
            'title' => $title,
            'action' => $action,
            'vendedor' => $vendedor,
            'errors' => $errors,
            'editing' => $editing,
        ], $status);
    }

    private function findOrRedirect(int $id): array
    {
        $vendedor = $this->vendedores->find($id);

        if (!$vendedor) {
            Flash::error('Vendedor não encontrado.');
            Response::redirect('/vendedores');
        }

        return $vendedor;
    }

    private function validCsrf(Request $request): bool
    {
        if (Csrf::verify((string) $request->input('_csrf_token', ''))) {
            return true;
        }

        Flash::error('Sessão expirada. Tente novamente.');

        return false;
    }
}
