<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Scope;
use App\Models\Arquiteto;
use App\Models\Escritorio;
use App\Models\Vendedor;

class ArquitetoService
{
    public function all(): array
    {
        return Arquiteto::allWithScope(Scope::isVendedor() ? Scope::currentVendedorIdOrFail() : null);
    }

    public function findForCurrentUser(int $id): ?array
    {
        $record = Arquiteto::find($id);

        if (!$record || !Scope::canAccessVendedorResource($record['vendedor_id'] !== null ? (int) $record['vendedor_id'] : null)) {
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

        Arquiteto::create($result['data']);

        return ['ok' => true, 'errors' => []];
    }

    public function update(int $id, array $input): array
    {
        $record = $this->findForCurrentUser($id);

        if (!$record) {
            return ['ok' => false, 'errors' => ['geral' => 'Especificador nao encontrado ou fora da sua carteira.']];
        }

        $result = $this->validate($input, $id);

        if (!$result['ok']) {
            return $result;
        }

        Arquiteto::update($id, $result['data']);

        return ['ok' => true, 'errors' => []];
    }

    public function setActive(int $id, bool $active): array
    {
        $record = $this->findForCurrentUser($id);

        if (!$record) {
            return ['ok' => false, 'errors' => ['geral' => 'Especificador nao encontrado ou fora da sua carteira.']];
        }

        Arquiteto::setActive($id, $active);

        return ['ok' => true, 'errors' => []];
    }

    private function validate(array $input, ?int $ignoreId = null): array
    {
        $data = [
            'vendedor_id' => $this->intOrNull($input['vendedor_id'] ?? null),
            'escritorio_id' => $this->intOrNull($input['escritorio_id'] ?? null),
            'nome' => trim((string) ($input['nome'] ?? '')),
            'email' => $this->optionalEmail($input['email'] ?? null),
            'telefone' => $this->optionalString($input['telefone'] ?? null),
            'escritorio' => $this->optionalString($input['escritorio'] ?? null),
            'cidade' => $this->optionalString($input['cidade'] ?? null),
            'uf' => $this->optionalUf($input['uf'] ?? null),
            'ativo' => isset($input['ativo']) ? (int) $input['ativo'] : 1,
        ];
        $errors = [];

        if (Scope::isVendedor()) {
            $data['vendedor_id'] = Scope::currentVendedorIdOrFail();
        }

        if ($data['escritorio_id'] !== null) {
            $escritorio = Escritorio::find($data['escritorio_id']);

            if (!$escritorio) {
                $errors['escritorio_id'] = 'Selecione um escritorio valido.';
            } elseif (!Scope::canAccessVendedorResource((int) $escritorio['vendedor_id'])) {
                $errors['escritorio_id'] = 'Este escritorio esta fora da sua carteira.';
            } else {
                $data['vendedor_id'] = (int) $escritorio['vendedor_id'];
                $data['escritorio'] = $escritorio['nome'];
            }
        }

        if ($data['nome'] === '') {
            $errors['nome'] = 'Nome e obrigatorio.';
        }

        if ($data['vendedor_id'] === null || !Vendedor::find($data['vendedor_id'])) {
            $errors['vendedor_id'] = 'Selecione um vendedor valido.';
        }

        if ($data['email'] !== null && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'E-mail deve ser valido.';
        } elseif ($data['email'] !== null && Arquiteto::emailExists($data['email'], $ignoreId)) {
            $errors['email'] = 'Este e-mail ja esta em uso.';
        }

        if ($data['uf'] !== null && strlen($data['uf']) !== 2) {
            $errors['uf'] = 'UF deve ter 2 caracteres.';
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

    private function optionalUf(mixed $value): ?string
    {
        $value = $this->optionalString($value);

        return $value === null ? null : mb_strtoupper($value);
    }

    private function intOrNull(mixed $value): ?int
    {
        if ($value === null || trim((string) $value) === '') {
            return null;
        }

        return (int) $value;
    }
}
