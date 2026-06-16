<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Csrf;
use App\Core\Flash;
use App\Core\Permission;
use App\Core\Request;
use App\Core\Response;
use App\Services\ArquitetoService;
use App\Services\VendedorService;

class ArquitetoController
{
    private ArquitetoService $arquitetos;

    public function __construct()
    {
        $this->arquitetos = new ArquitetoService();
    }

    public function index(): void
    {
        Permission::requirePermission('arquitetos.view');

        Response::view('pages/arquitetos/index', [
            'title' => 'Especificadores',
            'arquitetos' => $this->arquitetos->all(),
        ]);
    }

    public function create(): void
    {
        Permission::requirePermission('arquitetos.create');
        $this->renderForm('Criar especificador', '/arquitetos', null, []);
    }

    public function store(Request $request): void
    {
        Permission::requirePermission('arquitetos.create');

        if (!$this->validCsrf($request)) {
            Response::redirect('/arquitetos/novo');
        }

        $result = $this->arquitetos->create($request->all());

        if (!$result['ok']) {
            $this->renderForm('Criar especificador', '/arquitetos', $result['data'] ?? $request->all(), $result['errors'], 422);

            return;
        }

        Flash::success('Especificador criado com sucesso.');
        Response::redirect('/arquitetos');
    }

    public function edit(Request $request): void
    {
        Permission::requirePermission('arquitetos.update');

        $arquiteto = $this->findOrRedirect((int) $request->route('id'));
        $this->renderForm('Editar especificador', '/arquitetos/' . $arquiteto['id'], $arquiteto, [], 200, true);
    }

    public function update(Request $request): void
    {
        Permission::requirePermission('arquitetos.update');

        $id = (int) $request->route('id');
        $arquiteto = $this->findOrRedirect($id);

        if (!$this->validCsrf($request)) {
            Response::redirect('/arquitetos/' . $id . '/editar');
        }

        $result = $this->arquitetos->update($id, $request->all());

        if (!$result['ok']) {
            $data = array_merge($arquiteto, $result['data'] ?? []);
            $this->renderForm('Editar especificador', '/arquitetos/' . $id, $data, $result['errors'], 422, true);

            return;
        }

        Flash::success('Especificador atualizado com sucesso.');
        Response::redirect('/arquitetos');
    }

    public function deactivate(Request $request): void
    {
        Permission::requirePermission('arquitetos.deactivate');
        $this->changeStatus($request, false);
    }

    public function activate(Request $request): void
    {
        Permission::requirePermission('arquitetos.deactivate');
        $this->changeStatus($request, true);
    }

    private function changeStatus(Request $request, bool $active): void
    {
        if (!$this->validCsrf($request)) {
            Response::redirect('/arquitetos');
        }

        $result = $this->arquitetos->setActive((int) $request->route('id'), $active);
        $result['ok']
            ? Flash::success($active ? 'Especificador ativado.' : 'Especificador desativado.')
            : Flash::error($result['message']);

        Response::redirect('/arquitetos');
    }

    private function renderForm(string $title, string $action, ?array $arquiteto, array $errors, int $status = 200, bool $editing = false): void
    {
        Response::view('pages/arquitetos/form', [
            'title' => $title,
            'action' => $action,
            'arquiteto' => $arquiteto,
            'errors' => $errors,
            'editing' => $editing,
            'vendedores' => (new VendedorService())->active(),
        ], $status);
    }

    private function findOrRedirect(int $id): array
    {
        $arquiteto = $this->arquitetos->find($id);

        if (!$arquiteto) {
            Flash::error('Especificador não encontrado.');
            Response::redirect('/arquitetos');
        }

        return $arquiteto;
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
