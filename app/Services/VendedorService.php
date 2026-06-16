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

    public function active(): array
    {
        return Vendedor::active();
    }

    public function find(int $id): ?array
    {
        return Vendedor::find($id);
    }

    public function create(array $input): array
    {
        $data = $this->normalize($input, true);
        $errors = $this->validate($data);

        if ($errors !== []) {
            return ['ok' => false, 'errors' => $errors, 'data' => $data];
        }

        $id = Vendedor::create($data);

        return ['ok' => true, 'id' => $id];
    }

    public function update(int $id, array $input): array
    {
        if (!Vendedor::find($id)) {
            return ['ok' => false, 'errors' => ['geral' => 'Vendedor não encontrado.']];
        }

        $data = $this->normalize($input, false);
        $errors = $this->validate($data, $id);

        if ($errors !== []) {
            return ['ok' => false, 'errors' => $errors, 'data' => $data];
        }

        Vendedor::update($id, $data);

        return ['ok' => true];
    }

    public function setActive(int $id, bool $active): array
    {
        if (!Vendedor::find($id)) {
            return ['ok' => false, 'message' => 'Vendedor não encontrado.'];
        }

        Vendedor::setActive($id, $active);

        return ['ok' => true];
    }

    private function normalize(array $input, bool $creating): array
    {
        return [
            'nome' => trim((string) ($input['nome'] ?? '')),
            'email' => $this->nullableString(mb_strtolower(trim((string) ($input['email'] ?? '')))),
            'telefone' => $this->nullableString(trim((string) ($input['telefone'] ?? ''))),
            'ativo' => isset($input['ativo']) ? (int) $input['ativo'] : ($creating ? 1 : 0),
        ];
    }

    private function validate(array $data, ?int $ignoreId = null): array
    {
        $errors = [];

        if ($data['nome'] === '') {
            $errors['nome'] = 'Nome é obrigatório.';
        }

        if ($data['email'] !== null && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'E-mail deve ser válido.';
        } elseif ($data['email'] !== null && Vendedor::emailExists($data['email'], $ignoreId)) {
            $errors['email'] = 'Este e-mail já está em uso.';
        }

        return $errors;
    }

    private function nullableString(string $value): ?string
    {
        return $value === '' ? null : $value;
    }
}
