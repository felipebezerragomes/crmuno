<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Scope;
use App\Models\Arquiteto;
use App\Models\CirculoLancamento;
use App\Models\CirculoRegra;
use App\Models\Escritorio;

class CirculoLancamentoService
{
    private const ENTITY_TYPES = ['arquiteto', 'escritorio'];
    private const MANUAL_TYPES = ['credito', 'debito', 'ajuste'];

    private CirculoResumoService $summaries;
    private HistoricoComercialService $history;

    public function __construct()
    {
        $this->summaries = new CirculoResumoService();
        $this->history = new HistoricoComercialService();
    }

    public function all(array $filters = []): array
    {
        $vendedorId = Scope::isVendedor() ? Scope::currentVendedorIdOrFail() : null;
        $filters['q'] = trim((string) ($filters['q'] ?? ''));
        $filters['entidade_tipo'] = in_array(($filters['entidade_tipo'] ?? ''), self::ENTITY_TYPES, true)
            ? $filters['entidade_tipo'] : '';
        $filters['tipo'] = in_array(($filters['tipo'] ?? ''), ['credito', 'debito', 'ajuste', 'estorno', 'expiracao'], true)
            ? $filters['tipo'] : '';

        return CirculoLancamento::allWithScope($vendedorId, $filters);
    }

    public function findForCurrentUser(int $id): ?array
    {
        $record = CirculoLancamento::find($id);
        if (!$record || !Scope::canAccessVendedorResource((int) $record['vendedor_id'])) {
            return null;
        }

        return $record;
    }

    public function createManual(array $input): array
    {
        if (!Scope::isAdmin()) {
            return ['ok' => false, 'errors' => ['geral' => 'Somente admin pode criar lancamento manual.']];
        }
        $result = $this->validateManual($input);
        if (!$result['ok']) {
            return $result;
        }
        $id = CirculoLancamento::create($result['data']);
        $this->recalculateImpacted($result['data']['entidade_tipo'], $result['data']['entidade_id']);
        $record = CirculoLancamento::find($id) ?? $result['data'];
        $this->recordHistory('circulo_lancamento_manual', 'Lancamento manual no Circulo', $record);

        return ['ok' => true, 'errors' => [], 'id' => $id];
    }

    public function awardAutomatic(
        string $origin,
        string $entityType,
        int $entityId,
        string $originType,
        int $originId,
        ?float $baseValue,
        string $description
    ): array {
        $entity = $this->entity($entityType, $entityId);
        if (!$entity || empty($entity['vendedor_id'])) {
            return ['ok' => false, 'created' => 0];
        }
        $created = 0;
        foreach (CirculoRegra::automaticByOrigin($origin, $entityType) as $rule) {
            if (CirculoLancamento::automaticExists(
                (int) $rule['id'],
                $entityType,
                $entityId,
                $originType,
                $originId
            )) {
                continue;
            }
            $points = $this->pointsForRule($rule, $baseValue);
            if ($points <= 0) {
                continue;
            }
            $launchDate = date('Y-m-d H:i:s');
            $expires = $this->expirationDate($launchDate, $rule['validade_dias'] === null ? null : (int) $rule['validade_dias']);
            $id = CirculoLancamento::create([
                'vendedor_id' => (int) $entity['vendedor_id'],
                'entidade_tipo' => $entityType,
                'entidade_id' => $entityId,
                'regra_id' => (int) $rule['id'],
                'tipo' => 'credito',
                'origem' => $origin,
                'origem_tipo' => $originType,
                'origem_id' => $originId,
                'descricao' => $description,
                'observacoes' => null,
                'pontos' => $points,
                'valor_base' => $baseValue === null ? null : number_format($baseValue, 2, '.', ''),
                'percentual_aplicado' => $rule['percentual_valor'],
                'data_lancamento' => $launchDate,
                'vence_em' => $expires,
                'criado_por' => Auth::id(),
                'ativo' => 1,
            ]);
            $record = CirculoLancamento::find($id) ?? [];
            $this->recordHistory('circulo_lancamento_automatico', 'Pontuacao automatica no Circulo', $record);
            $created++;
        }
        if ($created > 0) {
            $this->recalculateImpacted($entityType, $entityId);
        }

        return ['ok' => true, 'created' => $created];
    }

    public function awardAutomaticRule(
        string $ruleCode,
        string $entityType,
        int $entityId,
        string $origin,
        string $originType,
        int $originId,
        ?float $baseValue,
        string $description,
        ?int $pointsOverride = null,
        ?string $launchDate = null
    ): array {
        $rule = CirculoRegra::findActiveByCode($ruleCode);
        $entity = $this->entity($entityType, $entityId);
        if (
            !$rule
            || !$entity
            || empty($entity['vendedor_id'])
            || !in_array($rule['entidade_tipo'], [$entityType, 'ambos'], true)
        ) {
            return ['ok' => false, 'created' => 0];
        }

        if (CirculoLancamento::automaticExists(
            (int) $rule['id'],
            $entityType,
            $entityId,
            $originType,
            $originId
        )) {
            return ['ok' => true, 'created' => 0];
        }

        $points = $pointsOverride ?? $this->pointsForRule($rule, $baseValue);
        if ($points <= 0) {
            return ['ok' => true, 'created' => 0];
        }

        $launchDate = $this->normalizeDateTime($launchDate) ?? date('Y-m-d H:i:s');
        $id = CirculoLancamento::create([
            'vendedor_id' => (int) $entity['vendedor_id'],
            'entidade_tipo' => $entityType,
            'entidade_id' => $entityId,
            'regra_id' => (int) $rule['id'],
            'tipo' => 'credito',
            'origem' => $origin,
            'origem_tipo' => $originType,
            'origem_id' => $originId,
            'descricao' => $description,
            'observacoes' => null,
            'pontos' => $points,
            'valor_base' => $baseValue === null ? null : number_format($baseValue, 2, '.', ''),
            'percentual_aplicado' => $pointsOverride === null ? $rule['percentual_valor'] : null,
            'data_lancamento' => $launchDate,
            'vence_em' => $this->expirationDate($launchDate, $rule['validade_dias'] === null ? null : (int) $rule['validade_dias']),
            'criado_por' => Auth::id(),
            'ativo' => 1,
        ]);

        $record = CirculoLancamento::find($id) ?? [];
        $this->recordHistory('circulo_lancamento_automatico', 'Pontuacao automatica no Circulo', $record);
        $this->recalculateImpacted($entityType, $entityId);

        return ['ok' => true, 'created' => 1];
    }

    public function reverseAutomaticByOrigin(
        string $originType,
        int $originId,
        string $reason,
        ?array $ruleCodes = null
    ): int {
        $records = CirculoLancamento::automaticCreditsByOrigin($originType, $originId, $ruleCodes);
        if ($records === []) {
            return 0;
        }

        $pdo = Database::connection();
        $pdo->beginTransaction();
        $reversed = 0;
        $impacted = [];

        try {
            foreach ($records as $record) {
                CirculoLancamento::markReversed((int) $record['id'], Auth::id(), $reason);
                $reverseId = CirculoLancamento::create([
                    'vendedor_id' => (int) $record['vendedor_id'],
                    'entidade_tipo' => $record['entidade_tipo'],
                    'entidade_id' => (int) $record['entidade_id'],
                    'regra_id' => $record['regra_id'],
                    'tipo' => 'estorno',
                    'origem' => 'ajuste',
                    'origem_tipo' => $originType,
                    'origem_id' => $originId,
                    'descricao' => 'Estorno automatico: ' . $record['descricao'],
                    'observacoes' => $reason,
                    'pontos' => -(int) $record['pontos'],
                    'valor_base' => $record['valor_base'],
                    'percentual_aplicado' => $record['percentual_aplicado'],
                    'data_lancamento' => date('Y-m-d H:i:s'),
                    'vence_em' => null,
                    'criado_por' => Auth::id(),
                    'ativo' => 1,
                ]);
                $after = CirculoLancamento::find($reverseId) ?? $record;
                $this->recordHistory('circulo_lancamento_estornado', 'Lancamento automatico do Circulo estornado', $after);
                $impacted[$record['entidade_tipo'] . ':' . $record['entidade_id']] = [
                    $record['entidade_tipo'],
                    (int) $record['entidade_id'],
                ];
                $reversed++;
            }
            $pdo->commit();
        } catch (\Throwable $exception) {
            $pdo->rollBack();
            throw $exception;
        }

        foreach ($impacted as [$type, $id]) {
            $this->recalculateImpacted((string) $type, (int) $id);
        }

        return $reversed;
    }

    public function reverse(int $id, string $reason): array
    {
        if (!Scope::isAdmin()) {
            return ['ok' => false, 'errors' => ['geral' => 'Somente admin pode estornar lancamentos.']];
        }
        $record = CirculoLancamento::find($id);
        $reason = trim($reason);
        if (!$record) {
            return ['ok' => false, 'errors' => ['geral' => 'Lancamento nao encontrado.']];
        }
        if ((int) $record['estornado'] === 1 || $record['tipo'] === 'estorno') {
            return ['ok' => false, 'errors' => ['geral' => 'Lancamento ja estornado ou nao estornavel.']];
        }
        if ($reason === '') {
            return ['ok' => false, 'errors' => ['motivo_estorno' => 'Informe o motivo do estorno.']];
        }
        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            CirculoLancamento::markReversed($id, Auth::id(), $reason);
            $reverseId = CirculoLancamento::create([
                'vendedor_id' => (int) $record['vendedor_id'],
                'entidade_tipo' => $record['entidade_tipo'],
                'entidade_id' => (int) $record['entidade_id'],
                'regra_id' => $record['regra_id'],
                'tipo' => 'estorno',
                'origem' => 'ajuste',
                'origem_tipo' => 'circulo_lancamento',
                'origem_id' => $id,
                'descricao' => 'Estorno: ' . $record['descricao'],
                'observacoes' => $reason,
                'pontos' => -(int) $record['pontos'],
                'valor_base' => $record['valor_base'],
                'percentual_aplicado' => $record['percentual_aplicado'],
                'data_lancamento' => date('Y-m-d H:i:s'),
                'vence_em' => null,
                'criado_por' => Auth::id(),
                'ativo' => 1,
            ]);
            $this->recalculateImpacted($record['entidade_tipo'], (int) $record['entidade_id']);
            $after = CirculoLancamento::find($reverseId) ?? $record;
            $this->recordHistory('circulo_lancamento_estornado', 'Lancamento do Circulo estornado', $after);
            $pdo->commit();
        } catch (\Throwable $exception) {
            $pdo->rollBack();
            throw $exception;
        }

        return ['ok' => true, 'errors' => []];
    }

    public function options(): array
    {
        return [
            'arquitetos' => Arquiteto::activeByScope(null),
            'escritorios' => Escritorio::activeByScope(null),
            'regras' => CirculoRegra::active(),
        ];
    }

    private function pointsForRule(array $rule, ?float $baseValue): int
    {
        if ($rule['tipo_pontuacao'] === 'percentual_valor') {
            return (int) round(
                max(0, (float) $baseValue) * (float) $rule['percentual_valor'] / 100,
                0,
                PHP_ROUND_HALF_UP
            );
        }

        return (int) $rule['pontos'];
    }

    private function expirationDate(string $launchDate, ?int $validityDays): ?string
    {
        if ($validityDays === null) {
            return null;
        }

        $base = new \DateTimeImmutable(substr($launchDate, 0, 10) . ' 00:00:00');
        if ($validityDays === 365) {
            return $base->modify('+1 year')->format('Y-m-d');
        }

        return $base->modify('+' . $validityDays . ' days')->format('Y-m-d');
    }

    private function normalizeDateTime(?string $value): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        return $this->dateTime($value);
    }

    private function recalculateImpacted(string $entityType, int $entityId): void
    {
        $this->summaries->recalculate($entityType, $entityId);

        if ($entityType !== 'arquiteto') {
            return;
        }

        $architect = Arquiteto::find($entityId);
        if (!empty($architect['escritorio_id'])) {
            $this->summaries->recalculate('escritorio', (int) $architect['escritorio_id']);
        }
    }

    private function validateManual(array $input): array
    {
        $errors = [];
        $entityType = (string) ($input['entidade_tipo'] ?? '');
        $entityId = filter_var($input['entidade_id'] ?? null, FILTER_VALIDATE_INT);
        $type = (string) ($input['tipo'] ?? '');
        $points = filter_var($input['pontos'] ?? null, FILTER_VALIDATE_INT);
        $description = trim((string) ($input['descricao'] ?? ''));
        $launchDate = $this->dateTime($input['data_lancamento'] ?? null);
        $expires = $this->date($input['vence_em'] ?? null, false);
        $entity = in_array($entityType, self::ENTITY_TYPES, true) && $entityId !== false
            ? $this->entity($entityType, (int) $entityId) : null;
        $ruleId = $this->intOrNull($input['regra_id'] ?? null);
        $rule = $ruleId ? CirculoRegra::find($ruleId) : null;

        if (!in_array($entityType, self::ENTITY_TYPES, true)) {
            $errors['entidade_tipo'] = 'Selecione o tipo de participante.';
        }
        if (!$entity) {
            $errors['entidade_id'] = 'Selecione um participante valido.';
        }
        if (!in_array($type, self::MANUAL_TYPES, true)) {
            $errors['tipo'] = 'Selecione um tipo valido.';
        }
        if ($points === false || $points === 0) {
            $errors['pontos'] = 'Pontos devem ser um inteiro diferente de zero.';
        } elseif ($type === 'credito' && $points < 0) {
            $errors['pontos'] = 'Credito exige pontos positivos.';
        } elseif ($type === 'debito' && $points > 0) {
            $errors['pontos'] = 'Debito exige pontos negativos.';
        }
        if ($description === '') {
            $errors['descricao'] = 'Descricao e obrigatoria.';
        }
        if ($launchDate === null) {
            $errors['data_lancamento'] = 'Informe uma data valida.';
        }
        if (trim((string) ($input['vence_em'] ?? '')) !== '' && $expires === null) {
            $errors['vence_em'] = 'Informe uma data de vencimento valida.';
        } elseif ($expires !== null && $launchDate !== null && $expires < substr($launchDate, 0, 10)) {
            $errors['vence_em'] = 'Vencimento deve ser igual ou posterior ao lancamento.';
        }
        if ($ruleId !== null && !$rule) {
            $errors['regra_id'] = 'Selecione uma regra valida.';
        } elseif ($rule && !in_array($rule['entidade_tipo'], [$entityType, 'ambos'], true)) {
            $errors['regra_id'] = 'Regra incompativel com o participante.';
        }

        if ($expires === null && $launchDate !== null && $rule && !empty($rule['validade_dias'])) {
            $expires = $this->expirationDate($launchDate, (int) $rule['validade_dias']);
        }

        return [
            'ok' => $errors === [],
            'errors' => $errors,
            'data' => [
                'vendedor_id' => (int) ($entity['vendedor_id'] ?? 0),
                'entidade_tipo' => $entityType,
                'entidade_id' => (int) $entityId,
                'regra_id' => $ruleId,
                'tipo' => $type,
                'origem' => 'manual',
                'origem_tipo' => null,
                'origem_id' => null,
                'descricao' => $description,
                'observacoes' => $this->optional($input['observacoes'] ?? null),
                'pontos' => (int) $points,
                'valor_base' => null,
                'percentual_aplicado' => null,
                'data_lancamento' => $launchDate,
                'vence_em' => $expires,
                'criado_por' => Auth::id(),
                'ativo' => 1,
            ],
        ];
    }

    private function recordHistory(string $type, string $title, array $record): void
    {
        if (!$record) {
            return;
        }
        $context = [
            'vendedor_id' => $record['vendedor_id'],
            'entidade_tipo' => $record['entidade_tipo'],
            'entidade_id' => $record['entidade_id'],
            'arquiteto_id' => $record['entidade_tipo'] === 'arquiteto' ? $record['entidade_id'] : null,
            'escritorio_id' => $record['entidade_tipo'] === 'escritorio' ? $record['entidade_id'] : null,
        ];
        $this->history->record($type, $title, $record['descricao'] ?? null, $context, null, $record);
    }

    private function entity(string $type, int $id): ?array
    {
        return match ($type) {
            'arquiteto' => Arquiteto::find($id),
            'escritorio' => Escritorio::find($id),
            default => null,
        };
    }

    private function dateTime(mixed $value): ?string
    {
        $value = str_replace('T', ' ', trim((string) ($value ?? '')));
        foreach (['Y-m-d H:i:s', 'Y-m-d H:i', 'Y-m-d'] as $format) {
            $date = \DateTime::createFromFormat($format, $value);
            if ($date && $date->format($format) === $value) {
                return $date->format('Y-m-d H:i:s');
            }
        }
        return null;
    }

    private function date(mixed $value, bool $required): ?string
    {
        $value = trim((string) ($value ?? ''));
        if ($value === '') {
            return $required ? null : null;
        }
        $date = \DateTime::createFromFormat('Y-m-d', $value);
        return $date && $date->format('Y-m-d') === $value ? $value : null;
    }

    private function intOrNull(mixed $value): ?int
    {
        if ($value === null || trim((string) $value) === '') {
            return null;
        }
        $value = filter_var($value, FILTER_VALIDATE_INT);
        return $value === false ? null : (int) $value;
    }

    private function optional(mixed $value): ?string
    {
        $value = trim((string) ($value ?? ''));
        return $value === '' ? null : $value;
    }
}
