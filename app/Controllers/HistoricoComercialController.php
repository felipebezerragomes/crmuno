<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Permission;
use App\Core\Request;
use App\Core\Response;
use App\Services\HistoricoComercialService;

class HistoricoComercialController
{
    private HistoricoComercialService $service;

    public function __construct()
    {
        $this->service = new HistoricoComercialService();
    }

    public function index(Request $request): void
    {
        Permission::requireAny(['historico.view_all', 'historico.view_own']);
        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'tipo_evento' => trim((string) $request->query('tipo_evento', '')),
        ];

        Response::view('pages/historico_comercial/index', [
            'title' => 'Historico comercial',
            'historicos' => $this->service->all($filters),
            'filters' => $filters,
        ]);
    }
}
