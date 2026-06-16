<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Response;
use App\Models\Usuario;

class PerfilController
{
    public function index(): void
    {
        Auth::requireLogin();

        Response::view('pages/perfil', [
            'title' => 'Perfil',
            'usuario' => Usuario::find((int) Auth::id()),
        ]);
    }
}
