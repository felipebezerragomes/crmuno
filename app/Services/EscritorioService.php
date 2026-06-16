<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Scope;
use App\Models\Escritorio;
use App\Models\Vendedor;

class EscritorioService
{
    public function all(string $search = ''): array
    {
        return Escritorio::allWithScope(Scope::isVendedor() ? Scope::currentVendedorIdOrFail() : null, $search);
    }

    public function findForCurrentUser(int $id): ?array
    {
        $record = Escritorio::find($id);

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

        Escritorio::create($result['data']);

        return ['ok' => true, 'errors' => []];
    }

    public function update(int $id, array $input): array
    {
        $record = $this->findForCurrentUser($id);

        if (!$record) {
            return ['ok' => false, 'errors' => ['geral' => 'Escritorio nao encontrado ou fora da sua carteira.']];
        }

        $result = $this->validate($input, $record);

        if (!$result['ok']) {
            return $result;
        }

        Escritorio::update($id, $result['data']);

        return ['ok' => true, 'errors' => []];
    }

    public function setActive(int $id, bool $active): array
    {
        $record = $this->findForCurrentUser($id);

        if (!$record) {
            return ['ok' => false, 'errors' => ['geral' => 'Escritorio nao encontrado ou fora da sua carteira.']];
        }

        Escritorio::setActive($id, $active);

        return ['ok' => true, 'errors' => []];
    }

    private function validate(array $input, ?array $existing = null): array
    {
        $data = [
            'vendedor_id' => $this->intOrNull($input['vendedor_id'] ?? null),
            'nome' => trim((string) ($input['nome'] ?? '')),
            'telefone' => $this->optionalString($input['telefone'] ?? null),
            'email' => $this->optionalEmail($input['email'] ?? null),
            'instagram' => $this->optionalString($input['instagram'] ?? null),
            'site' => $this->optionalString($input['site'] ?? null),
            'cidade' => $this->optionalString($input['cidade'] ?? null),
            'uf' => $this->optionalUf($input['uf'] ?? null),
            'endereco' => $this->optionalString($input['endereco'] ?? null),
            'observacoes' => $this->optionalString($input['observacoes'] ?? null),
            'ativo' => isset($input['ativo']) ? (int) $input['ativo'] : (int) ($existing['ativo'] ?? 1),
        ];
        $errors = [];

        if (Scope::isVendedor()) {
            $data['vendedor_id'] = Scope::currentVendedorIdOrFail();
        }

        if ($data['nome'] === '') {
            $errors['nome'] = 'Nome e obrigatorio.';
        }

        if ($data['vendedor_id'] === null || !Vendedor::find($data['vendedor_id'])) {
            $errors['vendedor_id'] = 'Selecione um vendedor valido.';
        }

        if ($data['email'] !== null && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'E-mail deve ser valido.';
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
