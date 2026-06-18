<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Permission;
use App\Core\Response;
use App\Services\FunilService;

class FunilController
{
    private FunilService $service;

    public function __construct()
    {
        $this->service = new FunilService();
    }

    public function index(): void
    {
        Permission::requireAny(['funil.view_all', 'funil.view_own']);
        $board = $this->service->board();

        Response::view('pages/funil/index', [
            'title' => 'Funil',
            'columns' => $board['columns'],
            'stats' => $board['stats'],
            'etapasAbertas' => $board['etapasAbertas'],
            'canManageEtapas' => Permission::can('funil.manage'),
        ]);
    }
}
