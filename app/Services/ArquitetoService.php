<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Arquiteto;
use App\Models\Vendedor;

class ArquitetoService
{
    public function all(): array
    {
        return Arquiteto::allWithVendor();
    }

    public function active(): array
    {
        return Arquiteto::active();
    }

    public function find(int $id): ?array
    {
        return Arquiteto::find($id);
    }

    public function create(array $input): array
    {
        $data = $this->normalize($input, true);
        $errors = $this->validate($data);

        if ($errors !== []) {
            return ['ok' => false, 'errors' => $errors, 'data' => $data];
        }

        $id = Arquiteto::create($data);

        return ['ok' => true, 'id' => $id];
    }

    public function update(int $id, array $input): array
    {
        if (!Arquiteto::find($id)) {
            return ['ok' => false, 'errors' => ['geral' => 'Especificador não encontrado.']];
        }

        $data = $this->normalize($input, false);
        $errors = $this->validate($data, $id);

        if ($errors !== []) {
            return ['ok' => false, 'errors' => $errors, 'data' => $data];
        }

        Arquiteto::update($id, $data);

        return ['ok' => true];
    }

    public function setActive(int $id, bool $active): array
    {
        if (!Arquiteto::find($id)) {
            return ['ok' => false, 'message' => 'Especificador não encontrado.'];
        }

        Arquiteto::setActive($id, $active);

        return ['ok' => true];
    }

    private function normalize(array $input, bool $creating): array
    {
        return [
            'vendedor_id' => (int) ($input['vendedor_id'] ?? 0),
            'nome' => trim((string) ($input['nome'] ?? '')),
            'email' => $this->nullableString(mb_strtolower(trim((string) ($input['email'] ?? '')))),
            'telefone' => $this->nullableString(trim((string) ($input['telefone'] ?? ''))),
            'escritorio' => $this->nullableString(trim((string) ($input['escritorio'] ?? ''))),
            'cidade' => $this->nullableString(trim((string) ($input['cidade'] ?? ''))),
            'uf' => $this->nullableString(mb_strtoupper(trim((string) ($input['uf'] ?? '')))),
            'ativo' => isset($input['ativo']) ? (int) $input['ativo'] : ($creating ? 1 : 0),
        ];
    }

    private function validate(array $data, ?int $ignoreId = null): array
    {
        $errors = [];

        if ($data['nome'] === '') {
            $errors['nome'] = 'Nome é obrigatório.';
        }

        if ($data['vendedor_id'] <= 0) {
            $errors['vendedor_id'] = 'Vendedor vinculado é obrigatório.';
        } elseif (!Vendedor::find($data['vendedor_id'])) {
            $errors['vendedor_id'] = 'Vendedor vinculado não foi encontrado.';
        }

        if ($data['email'] !== null && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'E-mail deve ser válido.';
        } elseif ($data['email'] !== null && Arquiteto::emailExists($data['email'], $ignoreId)) {
            $errors['email'] = 'Este e-mail já está em uso.';
        }

        if ($data['uf'] !== null && mb_strlen($data['uf']) !== 2) {
            $errors['uf'] = 'UF deve ter 2 letras.';
        }

        return $errors;
    }

    private function nullableString(string $value): ?string
    {
        return $value === '' ? null : $value;
    }
}
