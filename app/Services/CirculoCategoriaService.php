<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\CirculoCategoria;

class CirculoCategoriaService
{
    public function all(): array
    {
        return CirculoCategoria::all();
    }

    public function find(int $id): ?array
    {
        return CirculoCategoria::find($id);
    }

    public function create(array $input): array
    {
        $result = $this->validate($input);
        if (!$result['ok']) {
            return $result;
        }
        $id = CirculoCategoria::create($result['data']);

        return ['ok' => true, 'errors' => [], 'id' => $id];
    }

    public function update(int $id, array $input): array
    {
        $record = CirculoCategoria::find($id);
        if (!$record) {
            return ['ok' => false, 'errors' => ['geral' => 'Categoria nao encontrada.']];
        }
        $result = $this->validate($input, $record);
        if (!$result['ok']) {
            return $result;
        }
        CirculoCategoria::update($id, $result['data']);

        return ['ok' => true, 'errors' => [], 'id' => $id];
    }

    public function setActive(int $id, bool $active): array
    {
        if (!CirculoCategoria::find($id)) {
            return ['ok' => false, 'errors' => ['geral' => 'Categoria nao encontrada.']];
        }
        CirculoCategoria::setActive($id, $active);

        return ['ok' => true, 'errors' => []];
    }

    private function validate(array $input, ?array $existing = null): array
    {
        $errors = [];
        $code = strtolower(trim((string) ($input['codigo'] ?? ($existing['codigo'] ?? ''))));
        $name = trim((string) ($input['nome'] ?? ($existing['nome'] ?? '')));
        $minimum = filter_var($input['pontos_minimos'] ?? ($existing['pontos_minimos'] ?? null), FILTER_VALIDATE_INT);
        $maximumRaw = trim((string) ($input['pontos_maximos'] ?? ($existing['pontos_maximos'] ?? '')));
        $maximum = $maximumRaw === '' ? null : filter_var($maximumRaw, FILTER_VALIDATE_INT);
        $order = filter_var($input['ordem'] ?? ($existing['ordem'] ?? null), FILTER_VALIDATE_INT);

        if ($code === '' || !preg_match('/^[a-z0-9_-]+$/', $code)) {
            $errors['codigo'] = 'Informe um codigo usando letras, numeros, hifen ou sublinhado.';
        } elseif (CirculoCategoria::codeExists($code, $existing ? (int) $existing['id'] : null)) {
            $errors['codigo'] = 'Este codigo ja esta em uso.';
        }
        if ($name === '') {
            $errors['nome'] = 'Nome e obrigatorio.';
        }
        if ($minimum === false || $minimum < 0) {
            $errors['pontos_minimos'] = 'Pontos minimos devem ser um inteiro maior ou igual a zero.';
        }
        if ($maximumRaw !== '' && ($maximum === false || $maximum < (int) $minimum)) {
            $errors['pontos_maximos'] = 'Pontos maximos devem ser maiores ou iguais aos pontos minimos.';
        }
        if ($order === false) {
            $errors['ordem'] = 'Ordem deve ser um numero inteiro.';
        }

        return [
            'ok' => $errors === [],
            'errors' => $errors,
            'data' => [
                'codigo' => $code,
                'nome' => $name,
                'descricao' => $this->optional($input['descricao'] ?? ($existing['descricao'] ?? null)),
                'pontos_minimos' => (int) $minimum,
                'pontos_maximos' => $maximum === null || $maximum === false ? null : (int) $maximum,
                'ordem' => (int) $order,
                'beneficios' => $this->optional($input['beneficios'] ?? ($existing['beneficios'] ?? null)),
                'ativo' => isset($input['ativo']) ? (int) $input['ativo'] : (int) ($existing['ativo'] ?? 1),
            ],
        ];
    }

    private function optional(mixed $value): ?string
    {
        $value = trim((string) ($value ?? ''));
        return $value === '' ? null : $value;
    }
}
