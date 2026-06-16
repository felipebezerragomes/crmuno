<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Arquiteto;
use App\Models\Usuario;
use App\Models\Vendedor;

class UsuarioService
{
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
        $result = $this->validate($input, null, true);

        if (!$result['ok']) {
            return $result;
        }

        Usuario::create($result['data']);

        return ['ok' => true, 'errors' => []];
    }

    public function update(int $id, array $input): array
    {
        $existing = Usuario::find($id);

        if (!$existing) {
            return ['ok' => false, 'errors' => ['geral' => 'Usuario nao encontrado.']];
        }

        $result = $this->validate($input, $id, false, $existing);

        if (!$result['ok']) {
            return $result;
        }

        if (!$this->canChangeAdminState($existing, $result['data'])) {
            return ['ok' => false, 'errors' => ['ativo' => 'Nao e permitido remover o ultimo admin ativo.']];
        }

        Usuario::update($id, $result['data']);

        return ['ok' => true, 'errors' => []];
    }

    public function changePassword(int $id, array $input): array
    {
        if (!Usuario::find($id)) {
            return ['ok' => false, 'errors' => ['geral' => 'Usuario nao encontrado.']];
        }

        $password = (string) ($input['senha'] ?? '');

        if (strlen($password) < 8) {
            return ['ok' => false, 'errors' => ['senha' => 'Senha deve ter pelo menos 8 caracteres.']];
        }

        Usuario::updatePassword($id, $password);

        return ['ok' => true, 'errors' => []];
    }

    public function setActive(int $id, bool $active): array
    {
        $existing = Usuario::find($id);

        if (!$existing) {
            return ['ok' => false, 'errors' => ['geral' => 'Usuario nao encontrado.']];
        }

        if (!$active && $existing['papel'] === 'admin' && Usuario::activeAdminCount() <= 1) {
            return ['ok' => false, 'errors' => ['ativo' => 'Nao e permitido desativar o ultimo admin ativo.']];
        }

        Usuario::setActive($id, $active);

        return ['ok' => true, 'errors' => []];
    }

    private function validate(array $input, ?int $ignoreId, bool $isCreate, ?array $existing = null): array
    {
        $data = [
            'nome' => trim((string) ($input['nome'] ?? '')),
            'email' => mb_strtolower(trim((string) ($input['email'] ?? ''))),
            'papel' => trim((string) ($input['papel'] ?? '')),
            'senha' => (string) ($input['senha'] ?? ''),
            'vendedor_id' => $this->intOrNull($input['vendedor_id'] ?? null),
            'arquiteto_id' => $this->intOrNull($input['arquiteto_id'] ?? null),
            'ativo' => isset($input['ativo']) ? (int) $input['ativo'] : 1,
        ];
        $errors = [];

        if ($data['nome'] === '') {
            $errors['nome'] = 'Nome e obrigatorio.';
        }

        if ($data['email'] === '') {
            $errors['email'] = 'E-mail e obrigatorio.';
        } elseif (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'E-mail deve ser valido.';
        } elseif (Usuario::emailExists($data['email'], $ignoreId)) {
            $errors['email'] = 'Este e-mail ja esta em uso.';
        }

        if (!in_array($data['papel'], ['admin', 'vendedor', 'especificador'], true)) {
            $errors['papel'] = 'Papel e obrigatorio.';
        }

        if ($isCreate && strlen($data['senha']) < 8) {
            $errors['senha'] = 'Senha deve ter pelo menos 8 caracteres.';
        }

        if ($data['papel'] === 'admin') {
            $data['vendedor_id'] = null;
            $data['arquiteto_id'] = null;
        }

        if ($data['papel'] === 'vendedor') {
            if ($data['vendedor_id'] === null || !Vendedor::find($data['vendedor_id'])) {
                $errors['vendedor_id'] = 'Selecione um vendedor valido.';
            }
            $data['arquiteto_id'] = null;
        }

        if ($data['papel'] === 'especificador') {
            $arquiteto = $data['arquiteto_id'] !== null ? Arquiteto::find($data['arquiteto_id']) : null;

            if (!$arquiteto) {
                $errors['arquiteto_id'] = 'Selecione um especificador valido.';
            } else {
                $data['vendedor_id'] = $arquiteto['vendedor_id'] !== null ? (int) $arquiteto['vendedor_id'] : null;
            }
        }

        if (!$this->canChangeAdminState($existing, $data)) {
            $errors['papel'] = 'Nao e permitido remover o ultimo admin ativo.';
        }

        return [
            'ok' => $errors === [],
            'errors' => $errors,
            'data' => $data,
        ];
    }

    private function canChangeAdminState(?array $existing, array $data): bool
    {
        if (!$existing || $existing['papel'] !== 'admin') {
            return true;
        }

        $willRemainActiveAdmin = $data['papel'] === 'admin' && (int) $data['ativo'] === 1;

        return $willRemainActiveAdmin || Usuario::activeAdminCount() > 1;
    }

    private function intOrNull(mixed $value): ?int
    {
        if ($value === null || trim((string) $value) === '') {
            return null;
        }

        return (int) $value;
    }
}
