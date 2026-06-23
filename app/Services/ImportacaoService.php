<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Permission;
use App\Core\Scope;
use App\Models\Importacao;
use App\Models\ImportacaoLinha;
use App\Models\Vendedor;
use Throwable;

class ImportacaoService
{
    private const ADMIN_TYPES = ['vendedores', 'escritorios', 'arquitetos', 'clientes', 'produtos'];
    private const VENDEDOR_TYPES = ['arquitetos', 'clientes'];

    private ImportacaoCsvService $csv;
    private ImportacaoTemplateService $templates;
    private ImportacaoValidadorService $validator;
    private ImportacaoProcessadorService $processor;
    private HistoricoComercialService $history;

    public function __construct()
    {
        $this->csv = new ImportacaoCsvService();
        $this->templates = new ImportacaoTemplateService();
        $this->validator = new ImportacaoValidadorService();
        $this->processor = new ImportacaoProcessadorService();
        $this->history = new HistoricoComercialService();
    }

    public function all(): array
    {
        $vendedorId = Scope::isVendedor() ? Scope::currentVendedorIdOrFail() : null;

        return Importacao::allWithScope($vendedorId);
    }

    public function options(): array
    {
        $app = require BASE_PATH . '/config/app.php';

        return [
            'types' => $this->allowedTypes(),
            'templates' => $this->templates->all(),
            'vendedores' => Scope::isAdmin() ? Vendedor::active() : [],
            'isAdmin' => Scope::isAdmin(),
            'maxBytes' => (int) ($app['import_csv_max_bytes'] ?? 2097152),
        ];
    }

    public function detail(int $id): ?array
    {
        $importacao = Importacao::find($id);

        if (!$importacao || !$this->canView($importacao)) {
            return null;
        }

        return [
            'importacao' => $importacao,
            'linhas' => ImportacaoLinha::allByImportacao($id),
            'templates' => $this->templates->all(),
        ];
    }

    public function preview(array $input, ?array $file): array
    {
        $type = trim((string) ($input['tipo'] ?? ''));
        if (!$this->canCreateType($type)) {
            return ['ok' => false, 'errors' => ['tipo' => 'Tipo de importacao nao permitido.']];
        }

        $forceVendedor = Scope::isVendedor();
        $vendedorId = $forceVendedor ? Scope::currentVendedorIdOrFail() : $this->intOrNull($input['vendedor_id'] ?? null);
        if (Scope::isAdmin() && in_array($type, ['vendedores', 'produtos'], true)) {
            $vendedorId = null;
        }
        $app = require BASE_PATH . '/config/app.php';
        $stored = $this->csv->storeUploaded($file ?? [], (int) ($app['import_csv_max_bytes'] ?? 2097152));

        if (!$stored['ok']) {
            return ['ok' => false, 'errors' => $stored['errors']];
        }

        $read = $this->csv->read($stored['path']);
        if (!$read['ok']) {
            return ['ok' => false, 'errors' => $read['errors']];
        }

        if ($read['rows'] === []) {
            return ['ok' => false, 'errors' => ['arquivo' => 'CSV sem linhas de dados.']];
        }

        $validatedRows = [];
        $totals = [
            'total_linhas' => count($read['rows']),
            'linhas_validas' => 0,
            'linhas_invalidas' => 0,
            'linhas_ignoradas' => 0,
        ];

        foreach ($read['rows'] as $row) {
            $validated = $this->validator->validate($type, $row['dados'], $vendedorId, $forceVendedor);
            $validated['numero_linha'] = (int) $row['numero_linha'];
            $validatedRows[] = $validated;

            if ($validated['status'] === 'valida') {
                $totals['linhas_validas']++;
            } elseif ($validated['status'] === 'ignorada') {
                $totals['linhas_ignoradas']++;
            } else {
                $totals['linhas_invalidas']++;
            }
        }

        $pdo = Database::connection();
        $pdo->beginTransaction();

        try {
            $id = Importacao::create([
                'usuario_id' => Auth::id(),
                'vendedor_id' => $vendedorId,
                'tipo' => $type,
                'status' => 'preview',
                'nome_arquivo_original' => $stored['original_name'],
                'caminho_arquivo' => $stored['path'],
                'delimitador' => $read['delimiter'],
                'total_linhas' => $totals['total_linhas'],
                'linhas_validas' => $totals['linhas_validas'],
                'linhas_invalidas' => $totals['linhas_invalidas'],
                'linhas_importadas' => 0,
                'linhas_atualizadas' => 0,
                'linhas_ignoradas' => $totals['linhas_ignoradas'],
                'observacoes' => $stored['mime'] ? 'MIME detectado: ' . $stored['mime'] : null,
            ]);

            foreach ($validatedRows as $row) {
                ImportacaoLinha::create([
                    'importacao_id' => $id,
                    'numero_linha' => $row['numero_linha'],
                    'status' => $row['status'],
                    'acao' => $row['acao'],
                    'entidade_tipo' => $row['entidade_tipo'],
                    'entidade_id' => $row['entidade_id'],
                    'dados_json' => $this->json($row['dados']),
                    'erros_json' => $row['errors'] === [] ? null : $this->json($row['errors']),
                    'avisos_json' => $row['warnings'] === [] ? null : $this->json($row['warnings']),
                ]);
            }

            $pdo->commit();
        } catch (Throwable $exception) {
            $pdo->rollBack();

            return ['ok' => false, 'errors' => ['geral' => 'Nao foi possivel criar o preview: ' . $exception->getMessage()]];
        }

        $importacao = Importacao::find($id);
        if ($importacao) {
            $this->recordHistory('importacao_preview', 'Preview de importacao criado', $importacao);
        }

        return ['ok' => true, 'errors' => [], 'id' => $id];
    }

    public function confirm(int $id): array
    {
        $importacao = Importacao::find($id);

        if (!$importacao || !$this->canManage($importacao, 'confirm')) {
            return ['ok' => false, 'errors' => ['geral' => 'Importacao nao encontrada ou fora do seu acesso.']];
        }

        if ($importacao['status'] !== 'preview') {
            return ['ok' => false, 'errors' => ['geral' => 'Apenas importacoes em preview podem ser confirmadas.']];
        }

        Importacao::markProcessing($id);
        $importacao = Importacao::find($id) ?? $importacao;
        $this->recordHistory('importacao_confirmada', 'Importacao confirmada', $importacao);

        try {
            $totals = $this->processor->process($importacao, ImportacaoLinha::validByImportacao($id));
            $hasErrors = $totals['linhas_com_erro'] > 0 || (int) ($importacao['linhas_invalidas'] ?? 0) > 0;
            $status = $hasErrors ? 'concluido_com_erros' : 'concluido';
            $error = $hasErrors ? 'Importacao finalizada com linhas invalidas ou falhas de processamento.' : null;

            Importacao::finish($id, $totals, $status, $error);
            $final = Importacao::find($id) ?? $importacao;
            $this->recordHistory($status === 'concluido' ? 'importacao_concluida' : 'importacao_erro', 'Importacao finalizada', $final);

            return ['ok' => true, 'errors' => [], 'status' => $status];
        } catch (Throwable $exception) {
            Importacao::finish($id, [
                'linhas_importadas' => 0,
                'linhas_atualizadas' => 0,
                'linhas_ignoradas' => (int) ($importacao['linhas_ignoradas'] ?? 0),
            ], 'erro', $exception->getMessage());
            $final = Importacao::find($id) ?? $importacao;
            $this->recordHistory('importacao_erro', 'Importacao falhou', $final);

            return ['ok' => false, 'errors' => ['geral' => 'Importacao falhou: ' . $exception->getMessage()]];
        }
    }

    public function cancel(int $id): array
    {
        $importacao = Importacao::find($id);

        if (!$importacao || !$this->canManage($importacao, 'cancel')) {
            return ['ok' => false, 'errors' => ['geral' => 'Importacao nao encontrada ou fora do seu acesso.']];
        }

        if ($importacao['status'] !== 'preview') {
            return ['ok' => false, 'errors' => ['geral' => 'Apenas importacoes em preview podem ser canceladas.']];
        }

        Importacao::cancel($id);
        $final = Importacao::find($id) ?? $importacao;
        $this->recordHistory('importacao_cancelada', 'Importacao cancelada', $final);

        return ['ok' => true, 'errors' => []];
    }

    public function canDownloadTemplate(string $type): bool
    {
        if (!$this->templates->exists($type)) {
            return false;
        }

        if (Scope::isAdmin()) {
            return Permission::can('importacoes.download_template');
        }

        return Permission::can('importacoes.download_template')
            && in_array($type, self::VENDEDOR_TYPES, true);
    }

    public function templateCsv(string $type): ?string
    {
        return $this->templates->csv($type);
    }

    public function templateFilename(string $type): string
    {
        return $this->templates->filename($type);
    }

    private function allowedTypes(): array
    {
        $all = $this->templates->all();
        $allowed = Scope::isAdmin() ? self::ADMIN_TYPES : (Scope::isVendedor() ? self::VENDEDOR_TYPES : []);

        return array_filter(
            $all,
            static fn (string $type): bool => in_array($type, $allowed, true),
            ARRAY_FILTER_USE_KEY
        );
    }

    private function canCreateType(string $type): bool
    {
        if (!isset($this->allowedTypes()[$type])) {
            return false;
        }

        if (Scope::isAdmin()) {
            return Permission::can('importacoes.create') && Permission::can('importacoes.preview');
        }

        return Permission::can('importacoes.create_own') && Permission::can('importacoes.preview_own');
    }

    private function canView(array $importacao): bool
    {
        if (Permission::can('importacoes.view_all')) {
            return true;
        }

        return Permission::can('importacoes.view_own')
            && $importacao['vendedor_id'] !== null
            && Scope::vendedorId() === (int) $importacao['vendedor_id'];
    }

    private function canManage(array $importacao, string $action): bool
    {
        if ($action === 'confirm' && Permission::can('importacoes.confirm')) {
            return true;
        }

        if ($action === 'cancel' && Permission::can('importacoes.cancel')) {
            return true;
        }

        $ownPermission = $action === 'confirm' ? 'importacoes.confirm_own' : 'importacoes.cancel_own';

        return Permission::can($ownPermission)
            && $importacao['vendedor_id'] !== null
            && Scope::vendedorId() === (int) $importacao['vendedor_id'];
    }

    private function recordHistory(string $event, string $title, array $importacao): void
    {
        if (empty($importacao['vendedor_id'])) {
            return;
        }

        $this->history->record(
            $event,
            $title,
            'Importacao #' . (int) $importacao['id'] . ' (' . (string) $importacao['tipo'] . ')',
            [
                'vendedor_id' => (int) $importacao['vendedor_id'],
                'entidade_tipo' => 'importacao',
                'entidade_id' => (int) $importacao['id'],
            ],
            null,
            [
                'status' => $importacao['status'],
                'tipo' => $importacao['tipo'],
                'total_linhas' => (int) $importacao['total_linhas'],
                'linhas_validas' => (int) $importacao['linhas_validas'],
                'linhas_invalidas' => (int) $importacao['linhas_invalidas'],
                'linhas_importadas' => (int) $importacao['linhas_importadas'],
                'linhas_atualizadas' => (int) $importacao['linhas_atualizadas'],
            ]
        );
    }

    private function intOrNull(mixed $value): ?int
    {
        if ($value === null || trim((string) $value) === '') {
            return null;
        }

        return (int) $value;
    }

    private function json(array $value): string
    {
        return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}';
    }
}
