<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Csrf;
use App\Core\Flash;
use App\Core\Permission;
use App\Core\Request;
use App\Core\Response;
use App\Services\CirculoLancamentoService;

class CirculoLancamentoController
{
    private CirculoLancamentoService $service;

    public function __construct()
    {
        $this->service = new CirculoLancamentoService();
    }

    public function index(Request $request): void
    {
        Permission::requireAny(['circulo.lancamentos.view_all', 'circulo.lancamentos.view_own']);
        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'entidade_tipo' => trim((string) $request->query('entidade_tipo', '')),
            'tipo' => trim((string) $request->query('tipo', '')),
        ];
        Response::view('pages/circulo/lancamentos/index', [
            'title' => 'Lancamentos do Circulo',
            'lancamentos' => $this->service->all($filters),
            'filters' => $filters,
            'canCreate' => Permission::can('circulo.lancamentos.create'),
            'canReverse' => Permission::can('circulo.lancamentos.estornar'),
        ]);
    }

    public function create(): void
    {
        Permission::requirePermission('circulo.lancamentos.create');
        $this->renderForm([]);
    }

    public function store(Request $request): void
    {
        Permission::requirePermission('circulo.lancamentos.create');
        if (!$this->validCsrf($request)) {
            Response::redirect('/circulo/lancamentos');
        }
        $result = $this->service->createManual($request->all());
        if (!$result['ok']) {
            $this->renderForm($request->all(), $result['errors'], 422);
            return;
        }
        Flash::success('Lancamento criado.');
        Response::redirect('/circulo/lancamentos');
    }

    public function reverse(Request $request): void
    {
        Permission::requirePermission('circulo.lancamentos.estornar');
        if (!$this->validCsrf($request)) {
            Response::redirect('/circulo/lancamentos');
        }
        $result = $this->service->reverse(
            (int) $request->route('id'),
            trim((string) $request->input('motivo_estorno', ''))
        );
        if ($result['ok']) {
            Flash::success('Lancamento estornado.');
        } else {
            Flash::error(reset($result['errors']) ?: 'Nao foi possivel estornar.');
        }
        Response::redirect('/circulo/lancamentos');
    }

    private function renderForm(array $lancamento, array $errors = [], int $status = 200): void
    {
        Response::view('pages/circulo/lancamentos/form', array_merge($this->service->options(), [
            'title' => 'Novo lancamento',
            'action' => '/circulo/lancamentos',
            'lancamento' => $lancamento,
            'errors' => $errors,
        ]), $status);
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
