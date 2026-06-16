<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Vendedor;

class VendedorService
{
    public function all(): array
    {
        return Vendedor::all();
    }

    public function find(int $id): ?array
    {
        return Vendedor::find($id);
    }

    public function create(array $input): array
    {
        $result = $this->validate($input);

        if (!$result['ok']) {
            return $result;
        }

        Vendedor::create($result['data']);

        return ['ok' => true, 'errors' => []];
    }

    public function update(int $id, array $input): array
    {
        if (!Vendedor::find($id)) {
            return ['ok' => false, 'errors' => ['geral' => 'Vendedor nao encontrado.']];
        }

        $result = $this->validate($input, $id);

        if (!$result['ok']) {
            return $result;
        }

        Vendedor::update($id, $result['data']);

        return ['ok' => true, 'errors' => []];
    }

    public function setActive(int $id, bool $active): array
    {
        if (!Vendedor::find($id)) {
            return ['ok' => false, 'errors' => ['geral' => 'Vendedor nao encontrado.']];
        }

        Vendedor::setActive($id, $active);

        return ['ok' => true, 'errors' => []];
    }

    private function validate(array $input, ?int $ignoreId = null): array
    {
        $data = [
            'nome' => trim((string) ($input['nome'] ?? '')),
            'email' => $this->optionalEmail($input['email'] ?? null),
            'telefone' => $this->optionalString($input['telefone'] ?? null),
            'ativo' => isset($input['ativo']) ? (int) $input['ativo'] : 1,
        ];
        $errors = [];

        if ($data['nome'] === '') {
            $errors['nome'] = 'Nome e obrigatorio.';
        }

        if ($data['email'] !== null && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'E-mail deve ser valido.';
        } elseif ($data['email'] !== null && Vendedor::emailExists($data['email'], $ignoreId)) {
            $errors['email'] = 'Este e-mail ja esta em uso.';
        }

        return [
            'ok' => $errors === [],
            'errors' => $errors,
            'data' => $data,
        ];
    }

    private function optionalString(mixed $value): ?string
    {
        $value = trim((string) ($value ?? ''));

        return $value === '' ? null : $value;
    }

    private function optionalEmail(mixed $value): ?string
    {
        $value = $this->optionalString($value);

        return $value === null ? null : mb_strtolower($value);
    }
}
