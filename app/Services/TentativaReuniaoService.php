<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Scope;
use App\Models\Reuniao;
use App\Models\TentativaReuniao;

class TentativaReuniaoService
{
    private const MEIOS = ['whatsapp', 'telefone', 'email', 'presencial', 'outro'];
    private const RESPOSTAS = ['sem_resposta', 'aceitou', 'recusou', 'remarcar', 'outro'];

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

        return TentativaReuniao::allWithScope($vendedorId, $filters);
    }

    public function findForCurrentUser(int $id): ?array
    {
        $record = TentativaReuniao::find($id);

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

        $id = TentativaReuniao::create($result['data']);
        $record = TentativaReuniao::find($id) ?? $result['data'];
        $this->history->record('tentativa_reuniao', 'Tentativa de reuniao registrada', $record['objetivo'] ?? null, $record, null, $record);

        return ['ok' => true, 'errors' => [], 'id' => $id];
    }

    public function update(int $id, array $input): array
    {
        $record = $this->findForCurrentUser($id);

        if (!$record) {
            return ['ok' => false, 'errors' => ['geral' => 'Tentativa nao encontrada ou fora da sua carteira.']];
        }

        $result = $this->validate($input, $record);

        if (!$result['ok']) {
            return $result;
        }

        TentativaReuniao::update($id, $result['data']);

        return ['ok' => true, 'errors' => [], 'id' => $id];
    }

    public function setActive(int $id, bool $active): array
    {
        $record = $this->findForCurrentUser($id);

        if (!$record) {
            return ['ok' => false, 'errors' => ['geral' => 'Tentativa nao encontrada ou fora da sua carteira.']];
        }

        TentativaReuniao::setActive($id, $active, (int) Auth::id());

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
        $data += [
            'meio' => (string) ($input['meio'] ?? ($existing['meio'] ?? 'whatsapp')),
            'objetivo' => $this->optionalString($input['objetivo'] ?? ($existing['objetivo'] ?? null)),
            'data_tentativa' => $this->dateTimeOrNull($input['data_tentativa'] ?? ($existing['data_tentativa'] ?? null), true, $errors, 'data_tentativa'),
            'resposta' => (string) ($input['resposta'] ?? ($existing['resposta'] ?? 'sem_resposta')),
            'observacoes' => $this->optionalString($input['observacoes'] ?? ($existing['observacoes'] ?? null)),
            'gerou_reuniao' => isset($input['gerou_reuniao']) ? (int) $input['gerou_reuniao'] : (int) ($existing['gerou_reuniao'] ?? 0),
            'reuniao_id' => $this->intOrNull($input['reuniao_id'] ?? ($existing['reuniao_id'] ?? null)),
            'criado_por' => $existing['criado_por'] ?? Auth::id(),
            'atualizado_por' => Auth::id(),
            'ativo' => isset($input['ativo']) ? (int) $input['ativo'] : (int) ($existing['ativo'] ?? 1),
        ];

        if (!in_array($data['meio'], self::MEIOS, true)) {
            $errors['meio'] = 'Selecione um meio valido.';
        }

        if (!in_array($data['resposta'], self::RESPOSTAS, true)) {
            $errors['resposta'] = 'Selecione uma resposta valida.';
        }

        if ($data['reuniao_id'] !== null) {
            $reuniao = Reuniao::find($data['reuniao_id']);

            if (!$reuniao) {
                $errors['reuniao_id'] = 'Selecione uma reuniao valida.';
            } elseif (!Scope::canAccessVendedorResource((int) $reuniao['vendedor_id'])) {
                $errors['reuniao_id'] = 'Esta reuniao esta fora da sua carteira.';
            } elseif ((int) $reuniao['vendedor_id'] !== (int) $data['vendedor_id']) {
                $errors['reuniao_id'] = 'A reuniao precisa pertencer ao vendedor selecionado.';
            }
        }

        return ['ok' => $errors === [], 'errors' => $errors, 'data' => $data];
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

        foreach (['Y-m-d H:i:s', 'Y-m-d H:i', 'Y-m-d'] as $format) {
            $date = \DateTime::createFromFormat($format, $value);

            if ($date && $date->format($format) === $value) {
                return $date->format($format === 'Y-m-d' ? 'Y-m-d 00:00:00' : 'Y-m-d H:i:s');
            }
        }

        $errors[$field] = 'Informe uma data valida.';

        return null;
    }
}
