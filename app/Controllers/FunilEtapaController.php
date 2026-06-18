<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Csrf;
use App\Core\Flash;
use App\Core\Permission;
use App\Core\Request;
use App\Core\Response;
use App\Services\FunilEtapaService;

class FunilEtapaController
{
    private FunilEtapaService $service;

    public function __construct()
    {
        $this->service = new FunilEtapaService();
    }

    public function index(): void
    {
        Permission::requirePermission('funil.manage');

        Response::view('pages/funil/etapas', [
            'title' => 'Etapas do funil',
            'etapas' => $this->service->all(),
        ]);
    }

    public function create(): void
    {
        Permission::requirePermission('funil.manage');
        $this->renderForm('Criar etapa', '/funil/etapas');
    }

    public function store(Request $request): void
    {
        Permission::requirePermission('funil.manage');

        if (!$this->validCsrf($request)) {
            Response::redirect('/funil/etapas');
        }

        $result = $this->service->create($request->all());

        if (!$result['ok']) {
            $this->renderForm('Criar etapa', '/funil/etapas', $request->all(), $result['errors'], 422);

            return;
        }

        Flash::success('Etapa criada com sucesso.');
        Response::redirect('/funil/etapas');
    }

    public function edit(Request $request): void
    {
        Permission::requirePermission('funil.manage');
        $record = $this->service->find((int) $request->route('id'));

        if (!$record) {
            Flash::error('Etapa nao encontrada.');
            Response::redirect('/funil/etapas');
        }

        $this->renderForm('Editar etapa', '/funil/etapas/' . $record['id'], $record);
    }

    public function update(Request $request): void
    {
        Permission::requirePermission('funil.manage');
        $id = (int) $request->route('id');

        if (!$this->validCsrf($request)) {
            Response::redirect('/funil/etapas/' . $id . '/editar');
        }

        $result = $this->service->update($id, $request->all());

        if (!$result['ok']) {
            $data = array_merge($request->all(), ['id' => $id]);
            $this->renderForm('Editar etapa', '/funil/etapas/' . $id, $data, $result['errors'], 422);

            return;
        }

        Flash::success('Etapa atualizada com sucesso.');
        Response::redirect('/funil/etapas');
    }

    public function deactivate(Request $request): void
    {
        $this->setActive($request, false, 'Etapa desativada.');
    }

    public function activate(Request $request): void
    {
        $this->setActive($request, true, 'Etapa ativada.');
    }

    private function setActive(Request $request, bool $active, string $message): void
    {
        Permission::requirePermission('funil.manage');

        if (!$this->validCsrf($request)) {
            Response::redirect('/funil/etapas');
        }

        $result = $this->service->setActive((int) $request->route('id'), $active);

        if (!$result['ok']) {
            Flash::error(reset($result['errors']) ?: 'Nao foi possivel atualizar a etapa.');
            Response::redirect('/funil/etapas');
        }

        Flash::success($message);
        Response::redirect('/funil/etapas');
    }

    private function renderForm(
        string $title,
        string $action,
        array $etapa = [],
        array $errors = [],
        int $status = 200
    ): void {
        Response::view('pages/funil/etapa-form', [
            'title' => $title,
            'action' => $action,
            'etapa' => $etapa,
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
