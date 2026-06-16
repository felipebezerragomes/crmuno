<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Flash;
use App\Core\Permission;
use App\Core\Request;
use App\Core\Response;
use App\Services\ArquitetoService;
use App\Services\UsuarioService;
use App\Services\VendedorService;

class UsuarioController
{
    private UsuarioService $usuarios;

    public function __construct()
    {
        $this->usuarios = new UsuarioService();
    }

    public function index(): void
    {
        Permission::requirePermission('usuarios.view');

        Response::view('pages/usuarios/index', [
            'title' => 'Usuários',
            'usuarios' => $this->usuarios->all(),
        ]);
    }

    public function create(): void
    {
        Permission::requirePermission('usuarios.create');

        $this->renderForm('Criar usuário', '/usuarios', null, [], []);
    }

    public function store(Request $request): void
    {
        Permission::requirePermission('usuarios.create');

        if (!$this->validCsrf($request)) {
            Response::redirect('/usuarios/novo');
        }

        $result = $this->usuarios->create($request->all());

        if (!$result['ok']) {
            $this->renderForm('Criar usuário', '/usuarios', $result['data'] ?? $request->all(), $result['errors'], [], 422);

            return;
        }

        Flash::success('Usuário criado com sucesso.');
        Response::redirect('/usuarios');
    }

    public function edit(Request $request): void
    {
        Permission::requirePermission('usuarios.update');

        $user = $this->findOrRedirect((int) $request->route('id'));
        $this->renderForm('Editar usuário', '/usuarios/' . $user['id'], $user, [], [], 200, true);
    }

    public function update(Request $request): void
    {
        Permission::requirePermission('usuarios.update');

        $id = (int) $request->route('id');
        $user = $this->findOrRedirect($id);

        if (!$this->validCsrf($request)) {
            Response::redirect('/usuarios/' . $id . '/editar');
        }

        $result = $this->usuarios->update($id, $request->all());

        if (!$result['ok']) {
            $data = array_merge($user, $result['data'] ?? []);
            $this->renderForm('Editar usuário', '/usuarios/' . $id, $data, $result['errors'], [], 422, true);

            return;
        }

        $updated = $this->usuarios->find($id);

        if ($updated && Auth::id() === $id) {
            Auth::login($updated);
        }

        Flash::success('Usuário atualizado com sucesso.');
        Response::redirect('/usuarios');
    }

    public function deactivate(Request $request): void
    {
        Permission::requirePermission('usuarios.deactivate');
        $id = (int) $request->route('id');

        if (!$this->validCsrf($request)) {
            Response::redirect('/usuarios');
        }

        $result = $this->usuarios->setActive($id, false);
        $result['ok'] ? Flash::success('Usuário desativado.') : Flash::error($result['message']);
        Response::redirect('/usuarios');
    }

    public function activate(Request $request): void
    {
        Permission::requirePermission('usuarios.deactivate');
        $id = (int) $request->route('id');

        if (!$this->validCsrf($request)) {
            Response::redirect('/usuarios');
        }

        $result = $this->usuarios->setActive($id, true);
        $result['ok'] ? Flash::success('Usuário ativado.') : Flash::error($result['message']);
        Response::redirect('/usuarios');
    }

    public function password(Request $request): void
    {
        Permission::requirePermission('usuarios.password');

        $user = $this->findOrRedirect((int) $request->route('id'));

        Response::view('pages/usuarios/senha', [
            'title' => 'Trocar senha',
            'usuario' => $user,
            'errors' => [],
        ]);
    }

    public function updatePassword(Request $request): void
    {
        Permission::requirePermission('usuarios.password');

        $id = (int) $request->route('id');
        $user = $this->findOrRedirect($id);

        if (!$this->validCsrf($request)) {
            Response::redirect('/usuarios/' . $id . '/senha');
        }

        $result = $this->usuarios->changePassword($id, $request->all());

        if (!$result['ok']) {
            Response::view('pages/usuarios/senha', [
                'title' => 'Trocar senha',
                'usuario' => $user,
                'errors' => $result['errors'],
            ], 422);

            return;
        }

        Flash::success('Senha alterada com sucesso.');
        Response::redirect('/usuarios');
    }

    private function renderForm(
        string $title,
        string $action,
        ?array $usuario,
        array $errors,
        array $extra = [],
        int $status = 200,
        bool $editing = false
    ): void {
        Response::view('pages/usuarios/form', array_merge([
            'title' => $title,
            'action' => $action,
            'usuario' => $usuario,
            'errors' => $errors,
            'editing' => $editing,
            'vendedores' => (new VendedorService())->active(),
            'arquitetos' => (new ArquitetoService())->active(),
        ], $extra), $status);
    }

    private function findOrRedirect(int $id): array
    {
        $user = $this->usuarios->find($id);

        if (!$user) {
            Flash::error('Usuário não encontrado.');
            Response::redirect('/usuarios');
        }

        return $user;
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
