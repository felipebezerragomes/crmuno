<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Scope;
use App\Models\Cliente;
use App\Models\Orcamento;
use App\Models\OrcamentoItem;
use App\Models\Produto;

class OrcamentoService
{
    private const STATUS = ['rascunho', 'enviado', 'aprovado', 'recusado', 'cancelado'];
    private const DESCONTOS = ['nenhum', 'percentual', 'valor'];
    private const FRETES = ['nenhum', 'cif', 'fob', 'valor'];

    private ComercialContextService $context;
    private HistoricoComercialService $history;
    private CirculoLancamentoService $circulo;

    public function __construct()
    {
        $this->context = new ComercialContextService();
        $this->history = new HistoricoComercialService();
        $this->circulo = new CirculoLancamentoService();
    }

    public function all(array $filters = []): array
    {
        $vendedorId = Scope::isVendedor() ? Scope::currentVendedorIdOrFail() : null;
        $filters['q'] = trim((string) ($filters['q'] ?? ''));
        $filters['status'] = in_array(($filters['status'] ?? ''), self::STATUS, true) ? $filters['status'] : '';

        return Orcamento::allWithScope($vendedorId, $filters);
    }

    public function findForCurrentUser(int $id): ?array
    {
        $record = Orcamento::find($id);

        if (!$record || !Scope::canAccessVendedorResource((int) $record['vendedor_id'])) {
            return null;
        }

        return $record;
    }

    public function create(array $input): array
    {
        $result = $this->validate($input);

        if (!$result['ok']) {
            return $result;
        }

        $result['data']['numero'] = Orcamento::nextNumber();
        $id = Orcamento::create($result['data']);
        $record = Orcamento::find($id) ?? $result['data'];
        $this->recordHistory('orcamento_criado', 'Orcamento criado', $record['numero'] ?? null, $record, null, $record);

        return ['ok' => true, 'errors' => [], 'id' => $id];
    }

    public function update(int $id, array $input): array
    {
        $record = $this->findForCurrentUser($id);

        if (!$record) {
            return ['ok' => false, 'errors' => ['geral' => 'Orcamento nao encontrado ou fora da sua carteira.']];
        }

        if ($record['status'] !== 'rascunho') {
            return ['ok' => false, 'errors' => ['status' => 'Somente orcamento em rascunho pode ser editado.']];
        }

        $result = $this->validate($input, $record);

        if (!$result['ok']) {
            return $result;
        }

        Orcamento::update($id, $result['data']);
        $this->recalculate($id);
        $after = Orcamento::find($id) ?? $result['data'];
        $this->recordHistory('orcamento_atualizado', 'Orcamento atualizado', $after['numero'] ?? null, $after, $record, $after);

        return ['ok' => true, 'errors' => [], 'id' => $id];
    }

    public function send(int $id): array
    {
        $result = $this->statusTransition($id, 'enviado', ['rascunho'], 'orcamento_enviado', 'Orcamento enviado');
        if ($result['ok']) {
            $this->awardIssuedBudget($id);
        }

        return $result;
    }

    public function approve(int $id): array
    {
        $result = $this->statusTransition($id, 'aprovado', ['enviado'], 'orcamento_aprovado', 'Orcamento aprovado');
        if ($result['ok']) {
            $this->awardSale($id);
        }

        return $result;
    }

    public function refuse(int $id, ?string $motivo): array
    {
        $motivo = $this->optionalString($motivo);

        if ($motivo === null) {
            return ['ok' => false, 'errors' => ['motivo_recusa' => 'Informe o motivo da recusa.']];
        }

        return $this->statusTransition($id, 'recusado', ['enviado'], 'orcamento_recusado', 'Orcamento recusado', $motivo);
    }

    public function cancel(int $id): array
    {
        $result = $this->statusTransition($id, 'cancelado', ['rascunho', 'enviado'], 'orcamento_cancelado', 'Orcamento cancelado');
        if ($result['ok']) {
            $this->circulo->reverseAutomaticByOrigin(
                'orcamento',
                $id,
                'Orcamento cancelado antes de valer.',
                ['orcamento_emitido', 'orcamento_acima_20k', 'orcamento_acima_50k']
            );
        }

        return $result;
    }

    public function duplicate(int $id): array
    {
        $record = $this->findForCurrentUser($id);

        if (!$record) {
            return ['ok' => false, 'errors' => ['geral' => 'Orcamento nao encontrado ou fora da sua carteira.']];
        }

        $pdo = Database::connection();
        $pdo->beginTransaction();

        try {
            $data = $record;
            $data['numero'] = Orcamento::nextNumber();
            $data['status'] = 'rascunho';
            $data['data_orcamento'] = date('Y-m-d');
            $data['titulo'] = trim((string) ($record['titulo'] ?? '')) . ' - copia';
            $data['aprovado_em'] = null;
            $data['recusado_em'] = null;
            $data['cancelado_em'] = null;
            $data['enviado_em'] = null;
            $data['motivo_recusa'] = null;
            $data['criado_por'] = Auth::id();
            $data['atualizado_por'] = Auth::id();
            $newId = Orcamento::create($data);

            foreach (OrcamentoItem::byOrcamento($id) as $item) {
                $item['orcamento_id'] = $newId;
                OrcamentoItem::create($item);
            }

            $this->recalculate($newId);
            $newRecord = Orcamento::find($newId) ?? $data;
            $this->recordHistory('orcamento_criado', 'Orcamento duplicado', $newRecord['numero'] ?? null, $newRecord, $record, $newRecord);
            $pdo->commit();

            return ['ok' => true, 'errors' => [], 'id' => $newId];
        } catch (\Throwable $exception) {
            $pdo->rollBack();

            throw $exception;
        }
    }

    public function recalculate(int $id): void
    {
        $record = Orcamento::find($id);

        if (!$record) {
            return;
        }

        $subtotal = OrcamentoItem::sumTotals($id);
        $descontoTotal = $this->calculateDiscount(
            $subtotal,
            (string) $record['desconto_tipo'],
            (float) $record['desconto_valor']
        );
        $frete = max(0, (float) $record['frete_valor']);
        $total = max(0, $subtotal - $descontoTotal + $frete);

        Orcamento::updateTotals($id, [
            'subtotal' => number_format($subtotal, 2, '.', ''),
            'desconto_total' => number_format($descontoTotal, 2, '.', ''),
            'total' => number_format($total, 2, '.', ''),
        ], (int) Auth::id());
    }

    public function options(): array
    {
        return $this->context->options();
    }

    private function awardIssuedBudget(int $id): void
    {
        $record = Orcamento::find($id);
        if (!$record) {
            return;
        }

        $architectId = $this->architectIdForBudget($record);
        if ($architectId === null) {
            return;
        }

        $total = (float) $record['total'];
        $number = (string) ($record['numero'] ?? ('#' . $id));
        $launchDate = $record['enviado_em'] ?? null;

        $this->circulo->awardAutomaticRule(
            'orcamento_emitido',
            'arquiteto',
            $architectId,
            'orcamento_emitido',
            'orcamento',
            $id,
            $total,
            'Orcamento emitido: ' . $number,
            null,
            $launchDate
        );

        if ($total > 20000) {
            $this->circulo->awardAutomaticRule(
                'orcamento_acima_20k',
                'arquiteto',
                $architectId,
                'orcamento_emitido',
                'orcamento',
                $id,
                $total,
                'Orcamento acima de R$ 20 mil: ' . $number,
                null,
                $launchDate
            );
        }

        if ($total > 50000) {
            $this->circulo->awardAutomaticRule(
                'orcamento_acima_50k',
                'arquiteto',
                $architectId,
                'orcamento_emitido',
                'orcamento',
                $id,
                $total,
                'Orcamento acima de R$ 50 mil: ' . $number,
                null,
                $launchDate
            );
        }
    }

    private function awardSale(int $id): void
    {
        $record = Orcamento::find($id);
        if (!$record) {
            return;
        }

        $architectId = $this->architectIdForBudget($record);
        if ($architectId === null) {
            return;
        }

        $total = (float) $record['total'];
        $points = min(100, (int) floor($total / 1000) * 2);
        if ($points <= 0) {
            return;
        }

        $this->circulo->awardAutomaticRule(
            'venda_realizada',
            'arquiteto',
            $architectId,
            'venda_realizada',
            'orcamento',
            $id,
            $total,
            'Venda realizada: ' . (string) ($record['numero'] ?? ('#' . $id)),
            $points,
            $record['aprovado_em'] ?? null
        );
    }

    private function architectIdForBudget(array $record): ?int
    {
        if (!empty($record['arquiteto_id'])) {
            return (int) $record['arquiteto_id'];
        }

        if (empty($record['cliente_id'])) {
            return null;
        }

        $client = Cliente::find((int) $record['cliente_id']);
        return !empty($client['arquiteto_id']) ? (int) $client['arquiteto_id'] : null;
    }

    public function prefillFromNegociacao(int $negociacaoId): array
    {
        $data = $this->context->prefillFromNegociacao($negociacaoId);

        if ($data) {
            $data['titulo'] = 'Orcamento - negociacao #' . $negociacaoId;
        }

        return $data;
    }

    public function recordHistory(
        string $type,
        string $title,
        ?string $description,
        array $context,
        ?array $before = null,
        ?array $after = null
    ): void {
        $context['orcamento_id'] = $context['id'] ?? ($context['orcamento_id'] ?? null);
        $context['entidade_tipo'] = 'orcamento';
        $context['entidade_id'] = $context['orcamento_id'];
        $this->history->record($type, $title, $description, $context, $before, $after);
    }

    private function validate(array $input, ?array $existing = null): array
    {
        $context = $this->context->resolve($input, $existing);
        $data = $context['data'];
        $errors = $context['errors'];
        $data += [
            'numero' => $existing['numero'] ?? '',
            'status' => (string) ($existing['status'] ?? 'rascunho'),
            'data_orcamento' => trim((string) ($input['data_orcamento'] ?? ($existing['data_orcamento'] ?? date('Y-m-d')))),
            'valido_ate' => $this->optionalString($input['valido_ate'] ?? ($existing['valido_ate'] ?? null)),
            'titulo' => $this->optionalString($input['titulo'] ?? ($existing['titulo'] ?? null)),
            'observacoes' => $this->optionalString($input['observacoes'] ?? ($existing['observacoes'] ?? null)),
            'condicoes_pagamento' => $this->optionalString($input['condicoes_pagamento'] ?? ($existing['condicoes_pagamento'] ?? null)),
            'prazo_entrega' => $this->optionalString($input['prazo_entrega'] ?? ($existing['prazo_entrega'] ?? null)),
            'frete_tipo' => (string) ($input['frete_tipo'] ?? ($existing['frete_tipo'] ?? 'nenhum')),
            'frete_valor' => null,
            'desconto_tipo' => (string) ($input['desconto_tipo'] ?? ($existing['desconto_tipo'] ?? 'nenhum')),
            'desconto_valor' => null,
            'subtotal' => $existing['subtotal'] ?? '0.00',
            'desconto_total' => $existing['desconto_total'] ?? '0.00',
            'total' => $existing['total'] ?? '0.00',
            'criado_por' => $existing['criado_por'] ?? Auth::id(),
            'atualizado_por' => Auth::id(),
            'ativo' => isset($input['ativo']) ? (int) $input['ativo'] : (int) ($existing['ativo'] ?? 1),
        ];

        if ($data['cliente_id'] === null) {
            $errors['cliente_id'] = 'Selecione um cliente.';
        }

        if (!in_array($data['frete_tipo'], self::FRETES, true)) {
            $errors['frete_tipo'] = 'Selecione um tipo de frete valido.';
        }

        if (!in_array($data['desconto_tipo'], self::DESCONTOS, true)) {
            $errors['desconto_tipo'] = 'Selecione um tipo de desconto valido.';
        }

        $frete = $this->decimalOrNull($input['frete_valor'] ?? ($existing['frete_valor'] ?? 0), false, 'frete_valor', $errors) ?? '0.00';
        $desconto = $this->decimalOrNull($input['desconto_valor'] ?? ($existing['desconto_valor'] ?? 0), false, 'desconto_valor', $errors) ?? '0.00';

        if ((float) $frete < 0) {
            $errors['frete_valor'] = 'Frete deve ser maior ou igual a zero.';
        }

        if ((float) $desconto < 0) {
            $errors['desconto_valor'] = 'Desconto deve ser maior ou igual a zero.';
        }

        if ($data['desconto_tipo'] === 'percentual' && (float) $desconto > 100) {
            $errors['desconto_valor'] = 'Desconto percentual nao pode passar de 100.';
        }

        $data['frete_valor'] = number_format((float) $frete, 2, '.', '');
        $data['desconto_valor'] = number_format((float) $desconto, 2, '.', '');

        if (!$this->validDate($data['data_orcamento'])) {
            $errors['data_orcamento'] = 'Data do orcamento invalida.';
        }

        if ($data['valido_ate'] !== null && !$this->validDate($data['valido_ate'])) {
            $errors['valido_ate'] = 'Data de validade invalida.';
        }

        return ['ok' => $errors === [], 'errors' => $errors, 'data' => $data];
    }

    private function statusTransition(
        int $id,
        string $status,
        array $allowedFrom,
        string $event,
        string $title,
        ?string $motivoRecusa = null
    ): array {
        $record = $this->findForCurrentUser($id);

        if (!$record) {
            return ['ok' => false, 'errors' => ['geral' => 'Orcamento nao encontrado ou fora da sua carteira.']];
        }

        if (!in_array($record['status'], $allowedFrom, true)) {
            return ['ok' => false, 'errors' => ['status' => 'Status atual nao permite esta acao.']];
        }

        Orcamento::setStatus($id, $status, (int) Auth::id(), $motivoRecusa);
        $after = Orcamento::find($id) ?? $record;
        $this->recordHistory($event, $title, $motivoRecusa ?? ($after['numero'] ?? null), $after, $record, $after);

        return ['ok' => true, 'errors' => []];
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

    private function validDate(string $value): bool
    {
        $date = \DateTime::createFromFormat('Y-m-d', $value);

        return $date !== false && $date->format('Y-m-d') === $value;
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
