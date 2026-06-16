<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Csrf;
use App\Core\Flash;
use App\Core\Permission;
use App\Core\Request;
use App\Core\Response;
use App\Models\Arquiteto;
use App\Models\Vendedor;
use App\Services\UsuarioService;

class UsuarioController
{
    private UsuarioService $service;

    public function __construct()
    {
        $this->service = new UsuarioService();
    }

    public function index(): void
    {
        Permission::requirePermission('usuarios.view');

        Response::view('pages/usuarios/index', [
            'title' => 'Usuarios',
            'usuarios' => $this->service->all(),
        ]);
    }

    public function create(): void
    {
        Permission::requirePermission('usuarios.create');
        $this->renderForm('Criar usuario', '/usuarios');
    }

    public function store(Request $request): void
    {
        Permission::requirePermission('usuarios.create');

        if (!$this->validCsrf($request)) {
            Response::redirect('/usuarios');
        }

        $result = $this->service->create($request->all());

        if (!$result['ok']) {
            $this->renderForm('Criar usuario', '/usuarios', $request->all(), $result['errors'], 422);

            return;
        }

        Flash::success('Usuario criado com sucesso.');
        Response::redirect('/usuarios');
    }

    public function edit(Request $request): void
    {
        Permission::requirePermission('usuarios.update');
        $usuario = $this->service->find((int) $request->route('id'));

        if (!$usuario) {
            Flash::error('Usuario nao encontrado.');
            Response::redirect('/usuarios');
        }

        $this->renderForm('Editar usuario', '/usuarios/' . $usuario['id'], $usuario);
    }

    public function update(Request $request): void
    {
        Permission::requirePermission('usuarios.update');
        $id = (int) $request->route('id');

        if (!$this->validCsrf($request)) {
            Response::redirect('/usuarios/' . $id . '/editar');
        }

        $result = $this->service->update($id, $request->all());

        if (!$result['ok']) {
            $data = array_merge($request->all(), ['id' => $id]);
            $this->renderForm('Editar usuario', '/usuarios/' . $id, $data, $result['errors'], 422);

            return;
        }

        Flash::success('Usuario atualizado com sucesso.');
        Response::redirect('/usuarios');
    }

    public function deactivate(Request $request): void
    {
        $this->setActive($request, false, 'Usuario desativado.');
    }

    public function activate(Request $request): void
    {
        $this->setActive($request, true, 'Usuario ativado.');
    }

    public function password(Request $request): void
    {
        Permission::requirePermission('usuarios.password');
        $usuario = $this->service->find((int) $request->route('id'));

        if (!$usuario) {
            Flash::error('Usuario nao encontrado.');
            Response::redirect('/usuarios');
        }

        Response::view('pages/usuarios/senha', [
            'title' => 'Alterar senha',
            'usuario' => $usuario,
            'errors' => [],
        ]);
    }

    public function updatePassword(Request $request): void
    {
        Permission::requirePermission('usuarios.password');
        $id = (int) $request->route('id');

        if (!$this->validCsrf($request)) {
            Response::redirect('/usuarios/' . $id . '/senha');
        }

        $result = $this->service->changePassword($id, $request->all());

        if (!$result['ok']) {
            Response::view('pages/usuarios/senha', [
                'title' => 'Alterar senha',
                'usuario' => $this->service->find($id),
                'errors' => $result['errors'],
            ], 422);

            return;
        }

        Flash::success('Senha alterada com sucesso.');
        Response::redirect('/usuarios');
    }

    private function setActive(Request $request, bool $active, string $message): void
    {
        Permission::requirePermission('usuarios.deactivate');
        $id = (int) $request->route('id');

        if (!$this->validCsrf($request)) {
            Response::redirect('/usuarios');
        }

        $result = $this->service->setActive($id, $active);

        if (!$result['ok']) {
            Flash::error(reset($result['errors']) ?: 'Nao foi possivel atualizar o usuario.');
            Response::redirect('/usuarios');
        }

        Flash::success($message);
        Response::redirect('/usuarios');
    }

    private function renderForm(
        string $title,
        string $action,
        array $usuario = [],
        array $errors = [],
        int $status = 200
    ): void {
        Response::view('pages/usuarios/form', [
            'title' => $title,
            'action' => $action,
            'usuario' => $usuario,
            'errors' => $errors,
            'vendedores' => Vendedor::active(),
            'arquitetos' => Arquiteto::activeByScope(),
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
