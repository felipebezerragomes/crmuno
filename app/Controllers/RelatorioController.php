<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Permission;
use App\Core\Request;
use App\Core\Response;
use App\Services\RelatorioService;

class RelatorioController
{
    private RelatorioService $service;

    public function __construct()
    {
        $this->service = new RelatorioService();
    }

    public function index(Request $request): void
    {
        Permission::requireAny(['relatorios.view_all', 'relatorios.view_own']);

        Response::view('pages/relatorios/index', array_merge(
            ['title' => 'Relatórios'],
            $this->service->build([
                'inicio' => $request->query('inicio', ''),
                'fim' => $request->query('fim', ''),
                'vendedor_id' => $request->query('vendedor_id', ''),
                'tipo' => $request->query('tipo', 'completo'),
            ])
        ));
    }
}
