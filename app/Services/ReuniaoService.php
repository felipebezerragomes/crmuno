<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Scope;
use App\Models\Reuniao;

class ReuniaoService
{
    private const FORMATOS = ['presencial', 'online', 'telefone'];
    private const STATUS = ['agendada', 'realizada', 'cancelada', 'remarcada'];
    private const RESULTADOS = ['pendente', 'produtiva', 'sem_avanco', 'reagendar', 'oportunidade', 'outro'];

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

        return Reuniao::allWithScope($vendedorId, $filters);
    }

    public function findForCurrentUser(int $id): ?array
    {
        $record = Reuniao::find($id);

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

        $id = Reuniao::create($result['data']);
        $record = Reuniao::find($id) ?? $result['data'];
        $this->history->record('reuniao_agendada', 'Reuniao agendada', $record['titulo'] ?? null, $record, null, $record);

        return ['ok' => true, 'errors' => [], 'id' => $id];
    }

    public function update(int $id, array $input): array
    {
        $record = $this->findForCurrentUser($id);

        if (!$record) {
            return ['ok' => false, 'errors' => ['geral' => 'Reuniao nao encontrada ou fora da sua carteira.']];
        }

        $result = $this->validate($input, $record);

        if (!$result['ok']) {
            return $result;
        }

        Reuniao::update($id, $result['data']);

        return ['ok' => true, 'errors' => [], 'id' => $id];
    }

    public function complete(int $id, array $input = []): array
    {
        $record = $this->findForCurrentUser($id);

        if (!$record) {
            return ['ok' => false, 'errors' => ['geral' => 'Reuniao nao encontrada ou fora da sua carteira.']];
        }

        $resultado = (string) ($input['resultado'] ?? ($record['resultado'] === 'pendente' ? 'produtiva' : $record['resultado']));

        if (!in_array($resultado, self::RESULTADOS, true)) {
            return ['ok' => false, 'errors' => ['resultado' => 'Selecione um resultado valido.']];
        }

        Reuniao::markStatus(
            $id,
            'realizada',
            $this->optionalString($input['resumo'] ?? null),
            $this->optionalString($input['proximos_passos'] ?? null),
            $resultado,
            (int) Auth::id()
        );
        $after = Reuniao::find($id) ?? $record;
        $this->history->record('reuniao_realizada', 'Reuniao realizada', $record['titulo'] ?? null, $after, $record, $after);

        if (!empty($after['arquiteto_id'])) {
            $this->circulo->awardAutomatic(
                'reuniao_realizada',
                'arquiteto',
                (int) $after['arquiteto_id'],
                'reuniao',
                $id,
                null,
                'Reuniao realizada: ' . (string) ($after['titulo'] ?? ('#' . $id))
            );
        }

        return ['ok' => true, 'errors' => []];
    }

    public function cancel(int $id): array
    {
        $record = $this->findForCurrentUser($id);

        if (!$record) {
            return ['ok' => false, 'errors' => ['geral' => 'Reuniao nao encontrada ou fora da sua carteira.']];
        }

        Reuniao::markStatus($id, 'cancelada', null, null, $record['resultado'] ?? 'pendente', (int) Auth::id());
        $after = Reuniao::find($id) ?? $record;
        $this->history->record('reuniao_cancelada', 'Reuniao cancelada', $record['titulo'] ?? null, $after, $record, $after);

        return ['ok' => true, 'errors' => []];
    }

    public function setActive(int $id, bool $active): array
    {
        $record = $this->findForCurrentUser($id);

        if (!$record) {
            return ['ok' => false, 'errors' => ['geral' => 'Reuniao nao encontrada ou fora da sua carteira.']];
        }

        Reuniao::setActive($id, $active, (int) Auth::id());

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
            'titulo' => trim((string) ($input['titulo'] ?? ($existing['titulo'] ?? ''))),
            'descricao' => $this->optionalString($input['descricao'] ?? ($existing['descricao'] ?? null)),
            'formato' => (string) ($input['formato'] ?? ($existing['formato'] ?? 'presencial')),
            'local' => $this->optionalString($input['local'] ?? ($existing['local'] ?? null)),
            'link' => $this->optionalString($input['link'] ?? ($existing['link'] ?? null)),
            'data_reuniao' => $this->dateTimeOrNull($input['data_reuniao'] ?? ($existing['data_reuniao'] ?? null), true, $errors, 'data_reuniao'),
            'data_fim' => $this->dateTimeOrNull($input['data_fim'] ?? ($existing['data_fim'] ?? null), false, $errors, 'data_fim'),
            'status' => (string) ($input['status'] ?? ($existing['status'] ?? 'agendada')),
            'resumo' => $this->optionalString($input['resumo'] ?? ($existing['resumo'] ?? null)),
            'proximos_passos' => $this->optionalString($input['proximos_passos'] ?? ($existing['proximos_passos'] ?? null)),
            'resultado' => (string) ($input['resultado'] ?? ($existing['resultado'] ?? 'pendente')),
            'criado_por' => $existing['criado_por'] ?? Auth::id(),
            'atualizado_por' => Auth::id(),
            'ativo' => isset($input['ativo']) ? (int) $input['ativo'] : (int) ($existing['ativo'] ?? 1),
        ];

        if ($data['titulo'] === '') {
            $errors['titulo'] = 'Titulo e obrigatorio.';
        }

        if (!in_array($data['formato'], self::FORMATOS, true)) {
            $errors['formato'] = 'Selecione um formato valido.';
        }

        if (!in_array($data['status'], self::STATUS, true)) {
            $errors['status'] = 'Selecione um status valido.';
        }

        if (!in_array($data['resultado'], self::RESULTADOS, true)) {
            $errors['resultado'] = 'Selecione um resultado valido.';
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
