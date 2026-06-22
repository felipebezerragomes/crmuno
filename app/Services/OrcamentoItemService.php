<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Scope;
use App\Models\Orcamento;
use App\Models\OrcamentoItem;
use App\Models\Produto;

class OrcamentoItemService
{
    private const DESCONTOS = ['nenhum', 'percentual', 'valor'];

    private OrcamentoService $orcamentos;

    public function __construct()
    {
        $this->orcamentos = new OrcamentoService();
    }

    public function create(int $orcamentoId, array $input): array
    {
        $orcamento = $this->editableOrcamento($orcamentoId);

        if (!$orcamento['ok']) {
            return $orcamento;
        }

        $result = $this->validate($input, (int) $orcamento['record']['id']);

        if (!$result['ok']) {
            return $result;
        }

        $id = OrcamentoItem::create($result['data']);
        $this->orcamentos->recalculate($orcamentoId);
        $record = Orcamento::find($orcamentoId) ?? $orcamento['record'];
        $this->orcamentos->recordHistory('orcamento_item_adicionado', 'Item adicionado ao orcamento', $result['data']['produto_nome'], $record, null, $result['data']);

        return ['ok' => true, 'errors' => [], 'id' => $id];
    }

    public function update(int $orcamentoId, int $itemId, array $input): array
    {
        $orcamento = $this->editableOrcamento($orcamentoId);

        if (!$orcamento['ok']) {
            return $orcamento;
        }

        $item = OrcamentoItem::findForOrcamento($orcamentoId, $itemId);

        if (!$item) {
            return ['ok' => false, 'errors' => ['geral' => 'Item nao encontrado.']];
        }

        $result = $this->validate($input, $orcamentoId, $item);

        if (!$result['ok']) {
            return $result;
        }

        OrcamentoItem::update($itemId, $result['data']);
        $this->orcamentos->recalculate($orcamentoId);
        $record = Orcamento::find($orcamentoId) ?? $orcamento['record'];
        $this->orcamentos->recordHistory('orcamento_item_atualizado', 'Item atualizado no orcamento', $result['data']['produto_nome'], $record, $item, $result['data']);

        return ['ok' => true, 'errors' => [], 'id' => $itemId];
    }

    public function remove(int $orcamentoId, int $itemId): array
    {
        $orcamento = $this->editableOrcamento($orcamentoId);

        if (!$orcamento['ok']) {
            return $orcamento;
        }

        $item = OrcamentoItem::findForOrcamento($orcamentoId, $itemId);

        if (!$item) {
            return ['ok' => false, 'errors' => ['geral' => 'Item nao encontrado.']];
        }

        OrcamentoItem::softDelete($orcamentoId, $itemId);
        $this->orcamentos->recalculate($orcamentoId);
        $record = Orcamento::find($orcamentoId) ?? $orcamento['record'];
        $this->orcamentos->recordHistory('orcamento_item_removido', 'Item removido do orcamento', $item['produto_nome'] ?? null, $record, $item, null);

        return ['ok' => true, 'errors' => []];
    }

    public function findForCurrentUser(int $orcamentoId, int $itemId): ?array
    {
        $orcamento = $this->orcamentos->findForCurrentUser($orcamentoId);

        if (!$orcamento) {
            return null;
        }

        return OrcamentoItem::findForOrcamento($orcamentoId, $itemId);
    }

    public function products(): array
    {
        return Scope::isAdmin() ? Produto::all() : Produto::active();
    }

    private function editableOrcamento(int $orcamentoId): array
    {
        $orcamento = $this->orcamentos->findForCurrentUser($orcamentoId);

        if (!$orcamento) {
            return ['ok' => false, 'errors' => ['geral' => 'Orcamento nao encontrado ou fora da sua carteira.']];
        }

        if ($orcamento['status'] !== 'rascunho') {
            return ['ok' => false, 'errors' => ['status' => 'Itens so podem ser alterados em orcamento rascunho.']];
        }

        return ['ok' => true, 'errors' => [], 'record' => $orcamento];
    }

    private function validate(array $input, int $orcamentoId, ?array $existing = null): array
    {
        $errors = [];
        $produto = null;
        $produtoId = $this->intOrNull($input['produto_id'] ?? ($existing['produto_id'] ?? null));

        if ($produtoId !== null) {
            $produto = Produto::find($produtoId);

            if (!$produto) {
                $errors['produto_id'] = 'Selecione um produto valido.';
            } elseif ((int) $produto['ativo'] !== 1 && !Scope::isAdmin()) {
                $errors['produto_id'] = 'Produto inativo nao pode ser usado.';
            }
        }

        $produtoNome = $this->optionalString($input['produto_nome'] ?? ($existing['produto_nome'] ?? null));
        $unidade = $this->optionalString($input['unidade'] ?? ($existing['unidade'] ?? null));
        $valorUnitarioInput = $input['valor_unitario'] ?? ($existing['valor_unitario'] ?? null);

        if ($produto) {
            $produtoNome = $produtoNome ?? $produto['nome'];
            $unidade = $unidade ?? $produto['unidade'];
            $valorUnitarioInput = trim((string) $valorUnitarioInput) === '' ? $produto['preco_unitario'] : $valorUnitarioInput;
        }

        $quantidade = $this->decimalOrNull($input['quantidade'] ?? ($existing['quantidade'] ?? null), true, 'quantidade', $errors);
        $m2 = $this->decimalOrNull($input['m2'] ?? ($existing['m2'] ?? null), false, 'm2', $errors);
        $valorUnitario = $this->decimalOrNull($valorUnitarioInput, true, 'valor_unitario', $errors);
        $descontoTipo = (string) ($input['desconto_tipo'] ?? ($existing['desconto_tipo'] ?? 'nenhum'));
        $descontoValor = $this->decimalOrNull($input['desconto_valor'] ?? ($existing['desconto_valor'] ?? 0), false, 'desconto_valor', $errors) ?? '0.00';

        if ($produtoNome === null) {
            $errors['produto_nome'] = 'Informe o nome do produto ou servico.';
        }

        if ($unidade === null) {
            $errors['unidade'] = 'Informe a unidade.';
        }

        if ($quantidade !== null && (float) $quantidade <= 0) {
            $errors['quantidade'] = 'Quantidade deve ser maior que zero.';
        }

        if ($valorUnitario !== null && (float) $valorUnitario < 0) {
            $errors['valor_unitario'] = 'Valor unitario deve ser maior ou igual a zero.';
        }

        if (!in_array($descontoTipo, self::DESCONTOS, true)) {
            $errors['desconto_tipo'] = 'Selecione um tipo de desconto valido.';
        }

        if ((float) $descontoValor < 0) {
            $errors['desconto_valor'] = 'Desconto deve ser maior ou igual a zero.';
        }

        if ($descontoTipo === 'percentual' && (float) $descontoValor > 100) {
            $errors['desconto_valor'] = 'Desconto percentual nao pode passar de 100.';
        }

        $base = ((float) ($quantidade ?? 0)) * ((float) ($valorUnitario ?? 0));
        $descontoTotal = $this->calculateDiscount($base, $descontoTipo, (float) $descontoValor);
        $total = max(0, $base - $descontoTotal);

        $data = [
            'orcamento_id' => $orcamentoId,
            'produto_id' => $produtoId,
            'produto_sku' => $produto['sku'] ?? ($existing['produto_sku'] ?? null),
            'produto_nome' => $produtoNome ?? '',
            'descricao' => $this->optionalString($input['descricao'] ?? ($existing['descricao'] ?? null)),
            'unidade' => $unidade ?? 'un',
            'quantidade' => $quantidade ?? '0.0000',
            'm2' => $m2,
            'valor_unitario' => $valorUnitario ?? '0.00',
            'desconto_tipo' => $descontoTipo,
            'desconto_valor' => number_format((float) $descontoValor, 2, '.', ''),
            'desconto_total' => number_format($descontoTotal, 2, '.', ''),
            'total' => number_format($total, 2, '.', ''),
            'ordem' => (int) ($input['ordem'] ?? ($existing['ordem'] ?? OrcamentoItem::nextOrder($orcamentoId))),
        ];

        return ['ok' => $errors === [], 'errors' => $errors, 'data' => $data];
    }

    private function calculateDiscount(float $base, string $type, float $value): float
    {
        if ($type === 'percentual') {
            return min($base, max(0, $base * min($value, 100) / 100));
        }

        if ($type === 'valor') {
            return min($base, max(0, $value));
        }

        return 0.0;
    }

    private function optionalString(mixed $value): ?string
    {
        $value = trim((string) ($value ?? ''));

        return $value === '' ? null : $value;
    }

    private function intOrNull(mixed $value): ?int
    {
        if ($value === null || trim((string) $value) === '') {
            return null;
        }

        return (int) $value;
    }

    private function decimalOrNull(mixed $value, bool $required, string $field, array &$errors): ?string
    {
        $value = trim((string) ($value ?? ''));

        if ($value === '') {
            if ($required) {
                $errors[$field] = 'Informe um valor valido.';
            }

            return null;
        }

        $value = str_replace(['R$', ' '], '', $value);

        if (str_contains($value, ',') && str_contains($value, '.')) {
            $value = str_replace('.', '', $value);
            $value = str_replace(',', '.', $value);
        } elseif (str_contains($value, ',')) {
            $value = str_replace(',', '.', $value);
        }

        if (!is_numeric($value)) {
            $errors[$field] = 'Informe um valor numerico.';

            return null;
        }

        return number_format((float) $value, 4, '.', '');
    }
}
