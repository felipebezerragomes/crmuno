<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Arquiteto;
use App\Models\Usuario;
use App\Models\Vendedor;

class UsuarioService
{
    private const ROLES = ['admin', 'vendedor', 'especificador'];

    public function all(): array
    {
        return Usuario::allWithRelations();
    }

    public function find(int $id): ?array
    {
        return Usuario::find($id);
    }

    public function create(array $input): array
    {
        $data = $this->normalize($input, true);
        $errors = $this->validate($data, true);

        if ($errors !== []) {
            return ['ok' => false, 'errors' => $errors, 'data' => $data];
        }

        $id = Usuario::create($data);

        return ['ok' => true, 'id' => $id];
    }

    public function update(int $id, array $input): array
    {
        $current = Usuario::find($id);

        if (!$current) {
            return ['ok' => false, 'errors' => ['geral' => 'Usuário não encontrado.']];
        }

        $data = $this->normalize($input, false);
        $errors = $this->validate($data, false, $id);

        if ($this->wouldRemoveLastAdmin($current, $data)) {
            $errors['ativo'] = 'Não é permitido remover ou desativar o último admin ativo.';
        }

        if ($errors !== []) {
            return ['ok' => false, 'errors' => $errors, 'data' => $data, 'current' => $current];
        }

        Usuario::update($id, $data);

        return ['ok' => true];
    }

    public function changePassword(int $id, array $input): array
    {
        if (!Usuario::find($id)) {
            return ['ok' => false, 'errors' => ['geral' => 'Usuário não encontrado.']];
        }

        $password = (string) ($input['senha'] ?? '');
        $confirmation = (string) ($input['senha_confirmacao'] ?? '');
        $errors = [];

        if ($password === '') {
            $errors['senha'] = 'Senha é obrigatória.';
        } elseif (mb_strlen($password) < 8) {
            $errors['senha'] = 'Senha deve ter pelo menos 8 caracteres.';
        }

        if ($confirmation === '') {
            $errors['senha_confirmacao'] = 'Confirmação de senha é obrigatória.';
        } elseif ($password !== $confirmation) {
            $errors['senha_confirmacao'] = 'A confirmação não confere com a senha.';
        }

        if ($errors !== []) {
            return ['ok' => false, 'errors' => $errors];
        }

        Usuario::updatePassword($id, $password);

        return ['ok' => true];
    }

    public function setActive(int $id, bool $active): array
    {
        $user = Usuario::find($id);

        if (!$user) {
            return ['ok' => false, 'message' => 'Usuário não encontrado.'];
        }

        if (!$active && $user['papel'] === 'admin' && (int) $user['ativo'] === 1 && Usuario::activeAdminCount() <= 1) {
            return ['ok' => false, 'message' => 'Não é permitido desativar o último admin ativo.'];
        }

        Usuario::setActive($id, $active);

        return ['ok' => true];
    }

    private function normalize(array $input, bool $creating): array
    {
        $role = (string) ($input['papel'] ?? '');
        $arquitetoId = $this->nullableInt($input['arquiteto_id'] ?? null);
        $vendedorId = $this->nullableInt($input['vendedor_id'] ?? null);

        if ($role === 'admin') {
            $vendedorId = null;
            $arquitetoId = null;
        }

        if ($role === 'vendedor') {
            $arquitetoId = null;
        }

        if ($role === 'especificador' && $arquitetoId !== null) {
            $arquiteto = Arquiteto::find($arquitetoId);
            $vendedorId = $arquiteto && $arquiteto['vendedor_id'] !== null ? (int) $arquiteto['vendedor_id'] : $vendedorId;
        }

        return [
            'nome' => trim((string) ($input['nome'] ?? '')),
            'email' => mb_strtolower(trim((string) ($input['email'] ?? ''))),
            'papel' => $role,
            'senha' => (string) ($input['senha'] ?? ''),
            'vendedor_id' => $vendedorId,
            'arquiteto_id' => $arquitetoId,
            'ativo' => isset($input['ativo']) ? (int) $input['ativo'] : ($creating ? 1 : 0),
        ];
    }

    private function validate(array $data, bool $creating, ?int $ignoreId = null): array
    {
        $errors = [];

        if ($data['nome'] === '') {
            $errors['nome'] = 'Nome é obrigatório.';
        }

        if ($data['email'] === '') {
            $errors['email'] = 'E-mail é obrigatório.';
        } elseif (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'E-mail deve ser válido.';
        } elseif (Usuario::emailExists($data['email'], $ignoreId)) {
            $errors['email'] = 'Este e-mail já está em uso.';
        }

        if (!in_array($data['papel'], self::ROLES, true)) {
            $errors['papel'] = 'Papel é obrigatório.';
        }

        if ($creating) {
            if ($data['senha'] === '') {
                $errors['senha'] = 'Senha é obrigatória.';
            } elseif (mb_strlen($data['senha']) < 8) {
                $errors['senha'] = 'Senha deve ter pelo menos 8 caracteres.';
            }
        }

        if ($data['papel'] === 'vendedor') {
            if ($data['vendedor_id'] === null) {
                $errors['vendedor_id'] = 'Vendedor vinculado é obrigatório.';
            } elseif (!Vendedor::find($data['vendedor_id'])) {
                $errors['vendedor_id'] = 'Vendedor vinculado não foi encontrado.';
            }
        }

        if ($data['papel'] === 'especificador') {
            if ($data['arquiteto_id'] === null) {
                $errors['arquiteto_id'] = 'Especificador vinculado é obrigatório.';
            } elseif (!Arquiteto::find($data['arquiteto_id'])) {
                $errors['arquiteto_id'] = 'Especificador vinculado não foi encontrado.';
            }
        }

        return $errors;
    }

    private function wouldRemoveLastAdmin(array $current, array $data): bool
    {
        if ($current['papel'] !== 'admin' || (int) $current['ativo'] !== 1) {
            return false;
        }

        $willRemainActiveAdmin = $data['papel'] === 'admin' && (int) $data['ativo'] === 1;

        return !$willRemainActiveAdmin && Usuario::activeAdminCount() <= 1;
    }

    private function nullableInt(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (int) $value;
    }
}
