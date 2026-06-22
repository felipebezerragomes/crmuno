<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Csrf;
use App\Core\Flash;
use App\Core\Permission;
use App\Core\Request;
use App\Core\Response;
use App\Services\CirculoRegraService;

class CirculoRegraController
{
    private CirculoRegraService $service;

    public function __construct()
    {
        $this->service = new CirculoRegraService();
    }

    public function index(): void
    {
        Permission::requirePermission('circulo.regras.view');
        Response::view('pages/circulo/regras/index', ['title' => 'Regras do Circulo', 'regras' => $this->service->all()]);
    }

    public function create(): void
    {
        Permission::requirePermission('circulo.regras.create');
        $this->renderForm('Criar regra', '/circulo/regras');
    }

    public function store(Request $request): void
    {
        Permission::requirePermission('circulo.regras.create');
        if (!$this->validCsrf($request)) {
            Response::redirect('/circulo/regras');
        }
        $result = $this->service->create($request->all());
        if (!$result['ok']) {
            $this->renderForm('Criar regra', '/circulo/regras', $request->all(), $result['errors'], 422);
            return;
        }
        Flash::success('Regra criada.');
        Response::redirect('/circulo/regras');
    }

    public function edit(Request $request): void
    {
        Permission::requirePermission('circulo.regras.update');
        $record = $this->service->find((int) $request->route('id'));
        if (!$record) {
            Flash::error('Regra nao encontrada.');
            Response::redirect('/circulo/regras');
        }
        $this->renderForm('Editar regra', '/circulo/regras/' . (int) $record['id'], $record);
    }

    public function update(Request $request): void
    {
        Permission::requirePermission('circulo.regras.update');
        $id = (int) $request->route('id');
        if (!$this->validCsrf($request)) {
            Response::redirect('/circulo/regras');
        }
        $result = $this->service->update($id, $request->all());
        if (!$result['ok']) {
            $this->renderForm('Editar regra', '/circulo/regras/' . $id, array_merge($request->all(), ['id' => $id]), $result['errors'], 422);
            return;
        }
        Flash::success('Regra atualizada.');
        Response::redirect('/circulo/regras');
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
        Permission::requirePermission('circulo.regras.deactivate');
        if (!$this->validCsrf($request)) {
            Response::redirect('/circulo/regras');
        }
        $result = $this->service->setActive((int) $request->route('id'), $active);
        if ($result['ok']) {
            Flash::success('Regra atualizada.');
        } else {
            Flash::error(reset($result['errors']) ?: 'Falha ao atualizar.');
        }
        Response::redirect('/circulo/regras');
    }

    private function renderForm(string $title, string $action, array $regra = [], array $errors = [], int $status = 200): void
    {
        Response::view('pages/circulo/regras/form', compact('title', 'action', 'regra', 'errors'), $status);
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
