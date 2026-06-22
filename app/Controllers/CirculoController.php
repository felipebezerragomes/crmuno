<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Csrf;
use App\Core\Flash;
use App\Core\Permission;
use App\Core\Request;
use App\Core\Response;
use App\Services\CirculoService;

class CirculoController
{
    private CirculoService $service;

    public function __construct()
    {
        $this->service = new CirculoService();
    }

    public function index(): void
    {
        Permission::requireAny(['circulo.dashboard.view_all', 'circulo.dashboard.view_own']);
        Response::view('pages/circulo/dashboard', array_merge(['title' => 'Circulo Muno'], $this->service->dashboard()));
    }

    public function ranking(): void
    {
        $this->renderRanking('Ranking geral', 'pages/circulo/ranking', 'todos');
    }

    public function rankingArchitects(): void
    {
        $this->renderRanking('Ranking de especificadores', 'pages/circulo/ranking_arquitetos', 'arquiteto');
    }

    public function rankingOffices(): void
    {
        $this->renderRanking('Ranking de escritorios', 'pages/circulo/ranking_escritorios', 'escritorio');
    }

    public function architect(Request $request): void
    {
        Permission::requireAny(['circulo.extrato.view_all', 'circulo.extrato.view_own']);
        $data = $this->service->architectExtract((int) $request->route('id'));
        if (!$data) {
            Flash::error('Extrato nao encontrado ou fora da sua carteira.');
            Response::redirect('/circulo');
        }
        Response::view('pages/circulo/extrato_arquiteto', array_merge(['title' => 'Extrato do especificador'], $data));
    }

    public function office(Request $request): void
    {
        Permission::requireAny(['circulo.extrato.view_all', 'circulo.extrato.view_own']);
        $data = $this->service->officeExtract((int) $request->route('id'));
        if (!$data) {
            Flash::error('Extrato nao encontrado ou fora da sua carteira.');
            Response::redirect('/circulo');
        }
        Response::view('pages/circulo/extrato_escritorio', array_merge(['title' => 'Extrato do escritorio'], $data));
    }

    public function recalculateAll(Request $request): void
    {
        Permission::requirePermission('circulo.recalcular');
        if (!$this->validCsrf($request)) {
            Response::redirect('/circulo');
        }
        $count = $this->service->recalculateAll();
        Flash::success($count . ' resumo(s) recalculado(s).');
        Response::redirect('/circulo');
    }

    public function recalculateArchitect(Request $request): void
    {
        $this->recalculateEntity($request, 'arquiteto');
    }

    public function recalculateOffice(Request $request): void
    {
        $this->recalculateEntity($request, 'escritorio');
    }

    private function renderRanking(string $title, string $view, string $type): void
    {
        Permission::requireAny(['circulo.ranking.view_all', 'circulo.ranking.view_own']);
        Response::view($view, ['title' => $title, 'ranking' => $this->service->ranking($type)]);
    }

    private function recalculateEntity(Request $request, string $type): void
    {
        Permission::requirePermission('circulo.recalcular');
        $id = (int) $request->route('id');
        $target = $type === 'arquiteto' ? '/circulo/arquitetos/' . $id : '/circulo/escritorios/' . $id;
        if (!$this->validCsrf($request)) {
            Response::redirect($target);
        }
        if (!$this->service->recalculate($type, $id)) {
            Flash::error('Participante nao encontrado.');
            Response::redirect('/circulo');
        }
        Flash::success('Resumo recalculado.');
        Response::redirect($target);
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
