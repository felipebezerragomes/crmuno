<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Csrf;
use App\Core\Flash;
use App\Core\Permission;
use App\Core\Request;
use App\Core\Response;
use App\Services\ImportacaoService;

class ImportacaoController
{
    private ImportacaoService $service;

    public function __construct()
    {
        $this->service = new ImportacaoService();
    }

    public function index(): void
    {
        Permission::requireAny(['importacoes.view_all', 'importacoes.view_own']);

        Response::view('pages/importacoes/index', [
            'title' => 'Importações',
            'importacoes' => $this->service->all(),
            'canCreate' => Permission::can('importacoes.create') || Permission::can('importacoes.create_own'),
        ]);
    }

    public function create(): void
    {
        Permission::requireAny(['importacoes.create', 'importacoes.create_own']);
        $this->renderForm([], []);
    }

    public function preview(Request $request): void
    {
        Permission::requireAny(['importacoes.preview', 'importacoes.preview_own']);

        if (!$this->validCsrf($request)) {
            Response::redirect('/importacoes/nova');
        }

        $result = $this->service->preview($request->all(), $_FILES['arquivo'] ?? null);

        if (!$result['ok']) {
            $this->renderForm($request->all(), $result['errors'], 422);

            return;
        }

        Flash::success('Preview criado. Revise as linhas antes de confirmar.');
        Response::redirect('/importacoes/' . (int) $result['id']);
    }

    public function show(Request $request): void
    {
        Permission::requireAny(['importacoes.view_all', 'importacoes.view_own']);
        $data = $this->service->detail((int) $request->route('id'));

        if (!$data) {
            Flash::error('Importacao nao encontrada ou fora do seu acesso.');
            Response::redirect('/dashboard');
        }

        $view = ($data['importacao']['status'] ?? '') === 'preview'
            ? 'pages/importacoes/preview'
            : 'pages/importacoes/show';

        Response::view($view, array_merge(['title' => 'Importação #' . (int) $data['importacao']['id']], $data));
    }

    public function confirm(Request $request): void
    {
        Permission::requireAny(['importacoes.confirm', 'importacoes.confirm_own']);
        $id = (int) $request->route('id');

        if (!$this->validCsrf($request)) {
            Response::redirect('/importacoes/' . $id);
        }

        $result = $this->service->confirm($id);

        if (!$result['ok']) {
            Flash::error(reset($result['errors']) ?: 'Nao foi possivel confirmar a importacao.');
        } else {
            Flash::success('Importacao processada.');
        }

        Response::redirect('/importacoes/' . $id);
    }

    public function cancel(Request $request): void
    {
        Permission::requireAny(['importacoes.cancel', 'importacoes.cancel_own']);
        $id = (int) $request->route('id');

        if (!$this->validCsrf($request)) {
            Response::redirect('/importacoes/' . $id);
        }

        $result = $this->service->cancel($id);

        if (!$result['ok']) {
            Flash::error(reset($result['errors']) ?: 'Nao foi possivel cancelar a importacao.');
        } else {
            Flash::success('Importacao cancelada.');
        }

        Response::redirect('/importacoes/' . $id);
    }

    public function template(Request $request): void
    {
        Permission::requirePermission('importacoes.download_template');
        $type = (string) $request->route('tipo');

        if (!$this->service->canDownloadTemplate($type)) {
            Flash::error('Template nao disponivel para seu perfil.');
            Response::redirect('/importacoes');
        }

        $csv = $this->service->templateCsv($type);
        if ($csv === null) {
            Flash::error('Template nao encontrado.');
            Response::redirect('/importacoes');
        }

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $this->service->templateFilename($type) . '"');
        echo $csv;
    }

    private function renderForm(array $input, array $errors, int $status = 200): void
    {
        Response::view('pages/importacoes/form', array_merge([
            'title' => 'Nova importação',
            'input' => $input,
            'errors' => $errors,
        ], $this->service->options()), $status);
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
