<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\CirculoRegra;

class CirculoRegraService
{
    private const ORIGINS = [
        'manual',
        'evento_presenca',
        'reuniao_realizada',
        'orcamento_aprovado',
        'negociacao_ganha',
        'ajuste',
        'orcamento_emitido',
        'venda_realizada',
        'conteudo',
    ];
    private const ENTITY_TYPES = ['arquiteto', 'escritorio', 'ambos'];
    private const POINT_TYPES = ['fixa', 'percentual_valor'];

    public function all(): array
    {
        return CirculoRegra::all();
    }

    public function find(int $id): ?array
    {
        return CirculoRegra::find($id);
    }

    public function create(array $input): array
    {
        $result = $this->validate($input);
        if (!$result['ok']) {
            return $result;
        }
        $id = CirculoRegra::create($result['data']);

        return ['ok' => true, 'errors' => [], 'id' => $id];
    }

    public function update(int $id, array $input): array
    {
        $record = CirculoRegra::find($id);
        if (!$record) {
            return ['ok' => false, 'errors' => ['geral' => 'Regra nao encontrada.']];
        }
        $result = $this->validate($input, $record);
        if (!$result['ok']) {
            return $result;
        }
        CirculoRegra::update($id, $result['data']);

        return ['ok' => true, 'errors' => [], 'id' => $id];
    }

    public function setActive(int $id, bool $active): array
    {
        if (!CirculoRegra::find($id)) {
            return ['ok' => false, 'errors' => ['geral' => 'Regra nao encontrada.']];
        }
        CirculoRegra::setActive($id, $active);

        return ['ok' => true, 'errors' => []];
    }

    private function validate(array $input, ?array $existing = null): array
    {
        $errors = [];
        $code = strtolower(trim((string) ($input['codigo'] ?? ($existing['codigo'] ?? ''))));
        $name = trim((string) ($input['nome'] ?? ($existing['nome'] ?? '')));
        $origin = (string) ($input['origem'] ?? ($existing['origem'] ?? 'manual'));
        $entityType = (string) ($input['entidade_tipo'] ?? ($existing['entidade_tipo'] ?? 'arquiteto'));
        $pointType = (string) ($input['tipo_pontuacao'] ?? ($existing['tipo_pontuacao'] ?? 'fixa'));
        $points = filter_var($input['pontos'] ?? ($existing['pontos'] ?? 0), FILTER_VALIDATE_INT);
        $percentRaw = trim((string) ($input['percentual_valor'] ?? ($existing['percentual_valor'] ?? '')));
        $percent = $percentRaw === '' ? null : $this->number($percentRaw);
        $validityRaw = trim((string) ($input['validade_dias'] ?? ($existing['validade_dias'] ?? '')));
        $validity = $validityRaw === '' ? null : filter_var($validityRaw, FILTER_VALIDATE_INT);

        if ($code === '' || !preg_match('/^[a-z0-9_-]+$/', $code)) {
            $errors['codigo'] = 'Informe um codigo valido.';
        } elseif (CirculoRegra::codeExists($code, $existing ? (int) $existing['id'] : null)) {
            $errors['codigo'] = 'Este codigo ja esta em uso.';
        }
        if ($name === '') {
            $errors['nome'] = 'Nome e obrigatorio.';
        }
        if (!in_array($origin, self::ORIGINS, true)) {
            $errors['origem'] = 'Selecione uma origem valida.';
        }
        if (!in_array($entityType, self::ENTITY_TYPES, true)) {
            $errors['entidade_tipo'] = 'Selecione um tipo de entidade valido.';
        }
        if (!in_array($pointType, self::POINT_TYPES, true)) {
            $errors['tipo_pontuacao'] = 'Selecione um tipo de pontuacao valido.';
        }
        if ($pointType === 'fixa' && $points === false) {
            $errors['pontos'] = 'Pontos devem ser um numero inteiro.';
        }
        if ($pointType === 'percentual_valor' && ($percent === null || $percent <= 0)) {
            $errors['percentual_valor'] = 'Percentual deve ser maior que zero.';
        }
        if ($validityRaw !== '' && ($validity === false || $validity <= 0)) {
            $errors['validade_dias'] = 'Validade deve ser um inteiro positivo.';
        }

        return [
            'ok' => $errors === [],
            'errors' => $errors,
            'data' => [
                'codigo' => $code,
                'nome' => $name,
                'descricao' => $this->optional($input['descricao'] ?? ($existing['descricao'] ?? null)),
                'origem' => $origin,
                'entidade_tipo' => $entityType,
                'tipo_pontuacao' => $pointType,
                'pontos' => $points === false ? 0 : (int) $points,
                'percentual_valor' => $pointType === 'percentual_valor' ? $percent : null,
                'validade_dias' => $validity === false ? null : $validity,
                'automatico' => isset($input['automatico']) ? (int) $input['automatico'] : (int) ($existing['automatico'] ?? 0),
                'ativo' => isset($input['ativo']) ? (int) $input['ativo'] : (int) ($existing['ativo'] ?? 1),
            ],
        ];
    }

    private function number(string $value): ?float
    {
        $value = str_replace(',', '.', trim($value));
        return is_numeric($value) ? (float) $value : null;
    }

    private function optional(mixed $value): ?string
    {
        $value = trim((string) ($value ?? ''));
        return $value === '' ? null : $value;
    }
}
