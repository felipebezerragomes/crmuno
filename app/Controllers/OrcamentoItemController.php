<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Csrf;
use App\Core\Flash;
use App\Core\Permission;
use App\Core\Request;
use App\Core\Response;
use App\Services\OrcamentoItemService;

class OrcamentoItemController
{
    private OrcamentoItemService $service;

    public function __construct()
    {
        $this->service = new OrcamentoItemService();
    }

    public function store(Request $request): void
    {
        Permission::requireAny(['orcamentos.items', 'orcamentos.items_own']);
        $orcamentoId = (int) $request->route('id');

        if (!$this->validCsrf($request)) {
            Response::redirect('/orcamentos/' . $orcamentoId);
        }

        $result = $this->service->create($orcamentoId, $request->all());

        if (!$result['ok']) {
            Flash::error(reset($result['errors']) ?: 'Nao foi possivel adicionar o item.');
        } else {
            Flash::success('Item adicionado com sucesso.');
        }

        Response::redirect('/orcamentos/' . $orcamentoId);
    }

    public function edit(Request $request): void
    {
        Permission::requireAny(['orcamentos.items', 'orcamentos.items_own']);
        $orcamentoId = (int) $request->route('id');
        $item = $this->service->findForCurrentUser($orcamentoId, (int) $request->route('itemId'));

        if (!$item) {
            Flash::error('Acesso negado.');
            Response::redirect('/dashboard');
        }

        Response::view('pages/orcamentos/item-form', [
            'title' => 'Editar item',
            'action' => '/orcamentos/' . $orcamentoId . '/itens/' . (int) $item['id'],
            'orcamentoId' => $orcamentoId,
            'item' => $item,
            'produtos' => $this->service->products(),
            'errors' => [],
        ]);
    }

    public function update(Request $request): void
    {
        Permission::requireAny(['orcamentos.items', 'orcamentos.items_own']);
        $orcamentoId = (int) $request->route('id');
        $itemId = (int) $request->route('itemId');

        if (!$this->validCsrf($request)) {
            Response::redirect('/orcamentos/' . $orcamentoId);
        }

        $result = $this->service->update($orcamentoId, $itemId, $request->all());

        if (!$result['ok']) {
            Response::view('pages/orcamentos/item-form', [
                'title' => 'Editar item',
                'action' => '/orcamentos/' . $orcamentoId . '/itens/' . $itemId,
                'orcamentoId' => $orcamentoId,
                'item' => array_merge($request->all(), ['id' => $itemId]),
                'produtos' => $this->service->products(),
                'errors' => $result['errors'],
            ], 422);

            return;
        }

        Flash::success('Item atualizado com sucesso.');
        Response::redirect('/orcamentos/' . $orcamentoId);
    }

    public function remove(Request $request): void
    {
        Permission::requireAny(['orcamentos.items', 'orcamentos.items_own']);
        $orcamentoId = (int) $request->route('id');

        if (!$this->validCsrf($request)) {
            Response::redirect('/orcamentos/' . $orcamentoId);
        }

        $result = $this->service->remove($orcamentoId, (int) $request->route('itemId'));

        if (!$result['ok']) {
            Flash::error(reset($result['errors']) ?: 'Nao foi possivel remover o item.');
        } else {
            Flash::success('Item removido com sucesso.');
        }

        Response::redirect('/orcamentos/' . $orcamentoId);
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
