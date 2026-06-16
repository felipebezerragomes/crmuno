<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Permission;
use App\Core\Response;

class UsuarioController
{
    public function index(): void
    {
        Auth::requireLogin();

        if (!Permission::can('usuarios.view')) {
            http_response_code(403);
            Response::plain('Acesso negado.');

            return;
        }

        Response::plain('Cadastro de usuários será implementado na próxima etapa.');
    }
}
