<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Scope;
use App\Models\Atividade;

class AtividadeService
{
    private const TIPOS = ['tarefa', 'ligacao', 'whatsapp', 'email', 'follow_up', 'visita', 'outro'];
    private const PRIORIDADES = ['baixa', 'media', 'alta'];
    private const STATUS = ['pendente', 'realizada', 'cancelada'];

    private ComercialContextService $context;
    private HistoricoComercialService $history;

    public function __construct()
    {
        $this->context = new ComercialContextService();
        $this->history = new HistoricoComercialService();
    }

    public function all(array $filters = []): array
    {
        $vendedorId = Scope::isVendedor() ? Scope::currentVendedorIdOrFail() : null;
        $filters['q'] = trim((string) ($filters['q'] ?? ''));
        $filters['status'] = in_array(($filters['status'] ?? ''), self::STATUS, true) ? $filters['status'] : '';

        return Atividade::allWithScope($vendedorId, $filters);
    }

    public function findForCurrentUser(int $id): ?array
    {
        $record = Atividade::find($id);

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

        $id = Atividade::create($result['data']);
        $record = Atividade::find($id) ?? $result['data'];
        $this->history->record('atividade_criada', 'Atividade criada', $record['titulo'] ?? null, $record, null, $record);

        return ['ok' => true, 'errors' => [], 'id' => $id];
    }

    public function update(int $id, array $input): array
    {
        $record = $this->findForCurrentUser($id);

        if (!$record) {
            return ['ok' => false, 'errors' => ['geral' => 'Atividade nao encontrada ou fora da sua carteira.']];
        }

        $result = $this->validate($input, $record);

        if (!$result['ok']) {
            return $result;
        }

        Atividade::update($id, $result['data']);

        return ['ok' => true, 'errors' => [], 'id' => $id];
    }

    public function complete(int $id): array
    {
        $record = $this->findForCurrentUser($id);

        if (!$record) {
            return ['ok' => false, 'errors' => ['geral' => 'Atividade nao encontrada ou fora da sua carteira.']];
        }

        $now = date('Y-m-d H:i:s');
        Atividade::markStatus($id, 'realizada', $now, (int) Auth::id());
        $after = Atividade::find($id) ?? $record;
        $this->history->record('atividade_realizada', 'Atividade realizada', $record['titulo'] ?? null, $after, $record, $after);

        return ['ok' => true, 'errors' => []];
    }

    public function cancel(int $id): array
    {
        $record = $this->findForCurrentUser($id);

        if (!$record) {
            return ['ok' => false, 'errors' => ['geral' => 'Atividade nao encontrada ou fora da sua carteira.']];
        }

        Atividade::markStatus($id, 'cancelada', $record['data_realizada'] ?? null, (int) Auth::id());
        $after = Atividade::find($id) ?? $record;
        $this->history->record('atividade_cancelada', 'Atividade cancelada', $record['titulo'] ?? null, $after, $record, $after);

        return ['ok' => true, 'errors' => []];
    }

    public function setActive(int $id, bool $active): array
    {
        $record = $this->findForCurrentUser($id);

        if (!$record) {
            return ['ok' => false, 'errors' => ['geral' => 'Atividade nao encontrada ou fora da sua carteira.']];
        }

        Atividade::setActive($id, $active, (int) Auth::id());

        return ['ok' => true, 'errors' => []];
    }

    public function options(): array
    {
        return $this->context->options();
    }

    public function prefillFromNegociacao(int $negociacaoId): array
    {
        return $this->context->prefillFromNegociacao($negociacaoId);
    }

    private function validate(array $input, ?array $existing = null): array
    {
        $context = $this->context->resolve($input, $existing);
        $data = $context['data'];
        $errors = $context['errors'];
        $status = (string) ($input['status'] ?? ($existing['status'] ?? 'pendente'));
        $data += [
            'tipo' => (string) ($input['tipo'] ?? ($existing['tipo'] ?? 'tarefa')),
            'titulo' => trim((string) ($input['titulo'] ?? ($existing['titulo'] ?? ''))),
            'descricao' => $this->optionalString($input['descricao'] ?? ($existing['descricao'] ?? null)),
            'prioridade' => (string) ($input['prioridade'] ?? ($existing['prioridade'] ?? 'media')),
            'status' => $status,
            'data_prevista' => $this->dateTimeOrNull($input['data_prevista'] ?? ($existing['data_prevista'] ?? null), false, $errors, 'data_prevista'),
            'data_realizada' => $this->dateTimeOrNull($input['data_realizada'] ?? ($existing['data_realizada'] ?? null), false, $errors, 'data_realizada'),
            'criado_por' => $existing['criado_por'] ?? Auth::id(),
            'atualizado_por' => Auth::id(),
            'ativo' => isset($input['ativo']) ? (int) $input['ativo'] : (int) ($existing['ativo'] ?? 1),
        ];

        if (!in_array($data['tipo'], self::TIPOS, true)) {
            $errors['tipo'] = 'Selecione um tipo valido.';
        }

        if ($data['titulo'] === '') {
            $errors['titulo'] = 'Titulo e obrigatorio.';
        }

        if (!in_array($data['prioridade'], self::PRIORIDADES, true)) {
            $errors['prioridade'] = 'Selecione uma prioridade valida.';
        }

        if (!in_array($data['status'], self::STATUS, true)) {
            $errors['status'] = 'Selecione um status valido.';
        }

        if ($data['status'] === 'realizada' && $data['data_realizada'] === null) {
            $data['data_realizada'] = date('Y-m-d H:i:s');
        }

        return ['ok' => $errors === [], 'errors' => $errors, 'data' => $data];
    }

    private function optionalString(mixed $value): ?string
    {
        $value = trim((string) ($value ?? ''));

        return $value === '' ? null : $value;
    }

    private function dateTimeOrNull(mixed $value, bool $required, array &$errors, string $field): ?string
    {
        $value = trim((string) ($value ?? ''));

        if ($value === '') {
            if ($required) {
                $errors[$field] = 'Informe uma data valida.';
            }

            return null;
        }

        $value = str_replace('T', ' ', $value);
        $formats = ['Y-m-d H:i:s', 'Y-m-d H:i', 'Y-m-d'];

        foreach ($formats as $format) {
            $date = \DateTime::createFromFormat($format, $value);

            if ($date && $date->format($format) === $value) {
                return $date->format($format === 'Y-m-d' ? 'Y-m-d 00:00:00' : 'Y-m-d H:i:s');
            }
        }

        $errors[$field] = 'Informe uma data valida.';

        return null;
    }
}
