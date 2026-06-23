<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Csrf;
use App\Core\Flash;
use App\Core\Permission;
use App\Core\Request;
use App\Core\Response;
use App\Services\CirculoCategoriaService;

class CirculoCategoriaController
{
    private CirculoCategoriaService $service;

    public function __construct()
    {
        $this->service = new CirculoCategoriaService();
    }

    public function index(): void
    {
        Permission::requirePermission('circulo.categorias.view');
        Response::view('pages/circulo/categorias/index', [
            'title' => 'Categorias do Círculo',
            'categorias' => $this->service->all(),
        ]);
    }

    public function create(): void
    {
        Permission::requirePermission('circulo.categorias.create');
        $this->renderForm('Criar categoria', '/circulo/categorias');
    }

    public function store(Request $request): void
    {
        Permission::requirePermission('circulo.categorias.create');
        if (!$this->validCsrf($request)) {
            Response::redirect('/circulo/categorias');
        }
        $result = $this->service->create($request->all());
        if (!$result['ok']) {
            $this->renderForm('Criar categoria', '/circulo/categorias', $request->all(), $result['errors'], 422);
            return;
        }
        Flash::success('Categoria criada.');
        Response::redirect('/circulo/categorias');
    }

    public function edit(Request $request): void
    {
        Permission::requirePermission('circulo.categorias.update');
        $record = $this->service->find((int) $request->route('id'));
        if (!$record) {
            Flash::error('Categoria nao encontrada.');
            Response::redirect('/circulo/categorias');
        }
        $this->renderForm('Editar categoria', '/circulo/categorias/' . (int) $record['id'], $record);
    }

    public function update(Request $request): void
    {
        Permission::requirePermission('circulo.categorias.update');
        $id = (int) $request->route('id');
        if (!$this->validCsrf($request)) {
            Response::redirect('/circulo/categorias');
        }
        $result = $this->service->update($id, $request->all());
        if (!$result['ok']) {
            $this->renderForm('Editar categoria', '/circulo/categorias/' . $id, array_merge($request->all(), ['id' => $id]), $result['errors'], 422);
            return;
        }
        Flash::success('Categoria atualizada.');
        Response::redirect('/circulo/categorias');
    }

    public function deactivate(Request $request): void
    {
        $this->active($request, false);
    }

    public function activate(Request $request): void
    {
        $this->active($request, true);
    }

    private function active(Request $request, bool $active): void
    {
        Permission::requirePermission('circulo.categorias.deactivate');
        if (!$this->validCsrf($request)) {
            Response::redirect('/circulo/categorias');
        }
        $result = $this->service->setActive((int) $request->route('id'), $active);
        if ($result['ok']) {
            Flash::success('Categoria atualizada.');
        } else {
            Flash::error(reset($result['errors']) ?: 'Falha ao atualizar.');
        }
        Response::redirect('/circulo/categorias');
    }

    private function renderForm(string $title, string $action, array $categoria = [], array $errors = [], int $status = 200): void
    {
        Response::view('pages/circulo/categorias/form', compact('title', 'action', 'categoria', 'errors'), $status);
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
