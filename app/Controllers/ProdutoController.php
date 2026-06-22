<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Csrf;
use App\Core\Flash;
use App\Core\Permission;
use App\Core\Request;
use App\Core\Response;
use App\Services\ProdutoService;

class ProdutoController
{
    private ProdutoService $service;

    public function __construct()
    {
        $this->service = new ProdutoService();
    }

    public function index(Request $request): void
    {
        Permission::requireAny(['produtos.view_all', 'produtos.view_active']);
        $search = trim((string) $request->query('q', ''));

        Response::view('pages/produtos/index', [
            'title' => 'Produtos',
            'produtos' => $this->service->all($search),
            'search' => $search,
            'canManage' => Permission::can('produtos.create') || Permission::can('produtos.update'),
        ]);
    }

    public function create(): void
    {
        Permission::requirePermission('produtos.create');
        $this->renderForm('Criar produto', '/produtos');
    }

    public function store(Request $request): void
    {
        Permission::requirePermission('produtos.create');

        if (!$this->validCsrf($request)) {
            Response::redirect('/produtos');
        }

        $result = $this->service->create($request->all());

        if (!$result['ok']) {
            $this->renderForm('Criar produto', '/produtos', $request->all(), $result['errors'], 422);

            return;
        }

        Flash::success('Produto criado com sucesso.');
        Response::redirect('/produtos');
    }

    public function edit(Request $request): void
    {
        Permission::requirePermission('produtos.update');
        $record = $this->service->find((int) $request->route('id'));

        if (!$record) {
            Flash::error('Produto nao encontrado.');
            Response::redirect('/produtos');
        }

        $this->renderForm('Editar produto', '/produtos/' . $record['id'], $record);
    }

    public function update(Request $request): void
    {
        Permission::requirePermission('produtos.update');
        $id = (int) $request->route('id');

        if (!$this->validCsrf($request)) {
            Response::redirect('/produtos/' . $id . '/editar');
        }

        $result = $this->service->update($id, $request->all());

        if (!$result['ok']) {
            $data = array_merge($request->all(), ['id' => $id]);
            $this->renderForm('Editar produto', '/produtos/' . $id, $data, $result['errors'], 422);

            return;
        }

        Flash::success('Produto atualizado com sucesso.');
        Response::redirect('/produtos');
    }

    public function deactivate(Request $request): void
    {
        $this->setActive($request, false, 'Produto desativado.');
    }

    public function activate(Request $request): void
    {
        $this->setActive($request, true, 'Produto ativado.');
    }

    private function setActive(Request $request, bool $active, string $message): void
    {
        Permission::requirePermission('produtos.deactivate');

        if (!$this->validCsrf($request)) {
            Response::redirect('/produtos');
        }

        $result = $this->service->setActive((int) $request->route('id'), $active);

        if (!$result['ok']) {
            Flash::error(reset($result['errors']) ?: 'Nao foi possivel atualizar o produto.');
        } else {
            Flash::success($message);
        }

        Response::redirect('/produtos');
    }

    private function renderForm(
        string $title,
        string $action,
        array $produto = [],
        array $errors = [],
        int $status = 200
    ): void {
        Response::view('pages/produtos/form', [
            'title' => $title,
            'action' => $action,
            'produto' => $produto,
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
