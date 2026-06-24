<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Models\Evento;
use App\Models\EventoOrcamento;

class EventoOrcamentoService
{
    private const CATEGORIAS = ['alimentacao', 'materiais', 'estrutura', 'equipe', 'foto_video_brindes', 'outros', 'espaco', 'buffet', 'decoracao', 'brindes', 'transporte', 'midia'];
    private const STATUS_EDITAVEIS = ['previsto', 'aprovado', 'realizado'];

    private EventoService $eventos;

    public function __construct()
    {
        $this->eventos = new EventoService();
    }

    public function eventForCurrentUser(int $eventoId): ?array
    {
        return $this->eventos->findForCurrentUser($eventoId);
    }

    public function all(int $eventoId): array
    {
        return $this->eventForCurrentUser($eventoId) ? EventoOrcamento::byEvento($eventoId) : [];
    }

    public function findForCurrentUser(int $eventoId, int $id): ?array
    {
        if (!$this->eventForCurrentUser($eventoId)) {
            return null;
        }

        return EventoOrcamento::findForEvento($eventoId, $id);
    }

    public function create(int $eventoId, array $input): array
    {
        $evento = $this->eventForCurrentUser($eventoId);
        if (!$evento) {
            return ['ok' => false, 'errors' => ['geral' => 'Evento nao encontrado ou fora da sua carteira.']];
        }
        if ($evento['status'] === 'cancelado') {
            return ['ok' => false, 'errors' => ['status' => 'Evento cancelado nao permite novos custos.']];
        }

        $result = $this->validate($input, $evento);
        if (!$result['ok']) {
            return $result;
        }

        $id = EventoOrcamento::create($result['data']);
        $this->recalculate($eventoId);
        $record = EventoOrcamento::findForEvento($eventoId, $id) ?? $result['data'];
        $this->eventos->recordHistory(
            'evento_custo_criado',
            'Custo de evento criado',
            $record['descricao'] ?? null,
            array_merge($evento, ['evento_id' => $eventoId]),
            null,
            $record
        );

        return ['ok' => true, 'errors' => [], 'id' => $id];
    }

    public function update(int $eventoId, int $id, array $input): array
    {
        $evento = $this->eventForCurrentUser($eventoId);
        $record = $evento ? EventoOrcamento::findForEvento($eventoId, $id) : null;
        if (!$evento || !$record) {
            return ['ok' => false, 'errors' => ['geral' => 'Custo nao encontrado ou fora da sua carteira.']];
        }
        if ($evento['status'] === 'cancelado') {
            return ['ok' => false, 'errors' => ['status' => 'Evento cancelado nao permite editar custos.']];
        }
        if ($record['status'] === 'cancelado') {
            return ['ok' => false, 'errors' => ['status' => 'Custo cancelado nao pode ser editado.']];
        }

        $result = $this->validate($input, $evento, $record);
        if (!$result['ok']) {
            return $result;
        }

        EventoOrcamento::update($id, $result['data']);
        $this->recalculate($eventoId);
        $after = EventoOrcamento::findForEvento($eventoId, $id) ?? $result['data'];
        $this->eventos->recordHistory(
            'evento_custo_atualizado',
            'Custo de evento atualizado',
            $after['descricao'] ?? null,
            array_merge($evento, ['evento_id' => $eventoId]),
            $record,
            $after
        );

        return ['ok' => true, 'errors' => [], 'id' => $id];
    }

    public function cancel(int $eventoId, int $id): array
    {
        $evento = $this->eventForCurrentUser($eventoId);
        $record = $evento ? EventoOrcamento::findForEvento($eventoId, $id) : null;
        if (!$evento || !$record) {
            return ['ok' => false, 'errors' => ['geral' => 'Custo nao encontrado ou fora da sua carteira.']];
        }
        if ($record['status'] === 'cancelado') {
            return ['ok' => false, 'errors' => ['status' => 'Custo ja esta cancelado.']];
        }

        EventoOrcamento::setStatus($eventoId, $id, 'cancelado', (int) Auth::id());
        $this->recalculate($eventoId);
        $after = EventoOrcamento::findForEvento($eventoId, $id) ?? $record;
        $this->eventos->recordHistory(
            'evento_custo_cancelado',
            'Custo de evento cancelado',
            $record['descricao'] ?? null,
            array_merge($evento, ['evento_id' => $eventoId]),
            $record,
            $after
        );

        return ['ok' => true, 'errors' => []];
    }

    public function setActive(int $eventoId, int $id, bool $active): array
    {
        $evento = $this->eventForCurrentUser($eventoId);
        $record = $evento ? EventoOrcamento::findForEvento($eventoId, $id) : null;
        if (!$evento || !$record) {
            return ['ok' => false, 'errors' => ['geral' => 'Custo nao encontrado ou fora da sua carteira.']];
        }

        EventoOrcamento::setActive($eventoId, $id, $active, (int) Auth::id());
        $this->recalculate($eventoId);
        $after = EventoOrcamento::findForEvento($eventoId, $id) ?? $record;
        $this->eventos->recordHistory(
            'evento_custo_atualizado',
            $active ? 'Custo de evento ativado' : 'Custo de evento desativado',
            $record['descricao'] ?? null,
            array_merge($evento, ['evento_id' => $eventoId]),
            $record,
            $after
        );

        return ['ok' => true, 'errors' => []];
    }

    public function recalculate(int $eventoId): void
    {
        $totals = EventoOrcamento::totals($eventoId);
        Evento::updateCosts($eventoId, $totals['previsto'], $totals['realizado'], (int) Auth::id());
    }

    private function validate(array $input, array $evento, ?array $existing = null): array
    {
        $errors = [];
        $categoria = (string) ($input['categoria'] ?? ($existing['categoria'] ?? 'outros'));
        if (!in_array($categoria, self::CATEGORIAS, true)) {
            $errors['categoria'] = 'Selecione uma categoria valida.';
        }

        $descricao = trim((string) ($input['descricao'] ?? ($existing['descricao'] ?? '')));
        if ($descricao === '') {
            $errors['descricao'] = 'Descricao e obrigatoria.';
        }

        $status = (string) ($input['status'] ?? ($existing['status'] ?? 'previsto'));
        if (!in_array($status, self::STATUS_EDITAVEIS, true)) {
            $errors['status'] = 'Use a acao dedicada para cancelar o custo.';
        }

        $previsto = $this->decimalOrNull($input['valor_previsto'] ?? ($existing['valor_previsto'] ?? 0), false, 'valor_previsto', $errors) ?? '0.00';
        $realizado = $this->decimalOrNull($input['valor_realizado'] ?? ($existing['valor_realizado'] ?? 0), false, 'valor_realizado', $errors) ?? '0.00';
        if ((float) $previsto < 0) {
            $errors['valor_previsto'] = 'Valor previsto deve ser maior ou igual a zero.';
        }
        if ((float) $realizado < 0) {
            $errors['valor_realizado'] = 'Valor realizado deve ser maior ou igual a zero.';
        }

        $dataPrevista = $this->dateOrNull($input['data_prevista'] ?? ($existing['data_prevista'] ?? null), 'data_prevista', $errors);
        $dataRealizada = $this->dateOrNull($input['data_realizada'] ?? ($existing['data_realizada'] ?? null), 'data_realizada', $errors);
        if ($status === 'realizado' && $dataRealizada === null) {
            $dataRealizada = date('Y-m-d');
        }

        $data = [
            'evento_id' => (int) $evento['id'],
            'vendedor_id' => (int) $evento['vendedor_id'],
            'categoria' => $categoria,
            'descricao' => $descricao,
            'fornecedor' => $this->optionalString($input['fornecedor'] ?? ($existing['fornecedor'] ?? null)),
            'valor_previsto' => number_format((float) $previsto, 2, '.', ''),
            'valor_realizado' => number_format((float) $realizado, 2, '.', ''),
            'status' => $status,
            'data_prevista' => $dataPrevista,
            'data_realizada' => $dataRealizada,
            'observacoes' => $this->optionalString($input['observacoes'] ?? ($existing['observacoes'] ?? null)),
            'criado_por' => $existing['criado_por'] ?? Auth::id(),
            'atualizado_por' => Auth::id(),
            'ativo' => isset($input['ativo']) ? (int) $input['ativo'] : (int) ($existing['ativo'] ?? 1),
        ];

        return ['ok' => $errors === [], 'errors' => $errors, 'data' => $data];
    }

    private function dateOrNull(mixed $value, string $field, array &$errors): ?string
    {
        $value = trim((string) ($value ?? ''));
        if ($value === '') {
            return null;
        }
        $date = \DateTime::createFromFormat('Y-m-d', $value);
        if (!$date || $date->format('Y-m-d') !== $value) {
            $errors[$field] = 'Informe uma data valida.';
            return null;
        }
        return $value;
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
        return number_format((float) $value, 2, '.', '');
    }

    private function optionalString(mixed $value): ?string
    {
        $value = trim((string) ($value ?? ''));
        return $value === '' ? null : $value;
    }
}
