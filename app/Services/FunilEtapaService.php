<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\FunilEtapa;

class FunilEtapaService
{
    public function all(): array
    {
        return FunilEtapa::all();
    }

    public function find(int $id): ?array
    {
        return FunilEtapa::find($id);
    }

    public function create(array $input): array
    {
        $result = $this->validate($input);

        if (!$result['ok']) {
            return $result;
        }

        FunilEtapa::create($result['data']);

        return ['ok' => true, 'errors' => []];
    }

    public function update(int $id, array $input): array
    {
        $record = FunilEtapa::find($id);

        if (!$record) {
            return ['ok' => false, 'errors' => ['geral' => 'Etapa nao encontrada.']];
        }

        $result = $this->validate($input, $record);

        if (!$result['ok']) {
            return $result;
        }

        FunilEtapa::update($id, $result['data']);

        return ['ok' => true, 'errors' => []];
    }

    public function setActive(int $id, bool $active): array
    {
        $record = FunilEtapa::find($id);

        if (!$record) {
            return ['ok' => false, 'errors' => ['geral' => 'Etapa nao encontrada.']];
        }

        if (!$active && (int) $record['fixa'] === 1) {
            return ['ok' => false, 'errors' => ['ativo' => 'Etapa fixa nao pode ser desativada.']];
        }

        FunilEtapa::setActive($id, $active);

        return ['ok' => true, 'errors' => []];
    }

    private function validate(array $input, ?array $existing = null): array
    {
        $nome = trim((string) ($input['nome'] ?? ''));
        $codigo = trim((string) ($input['codigo'] ?? ''));

        if ($codigo === '') {
            $codigo = $this->slug($nome);
        } else {
            $codigo = $this->slug($codigo);
        }

        $isFixed = $existing !== null && (int) $existing['fixa'] === 1;

        if ($isFixed) {
            $codigo = (string) $existing['codigo'];
        }

        $data = [
            'codigo' => $codigo,
            'nome' => $nome,
            'descricao' => $this->optionalString($input['descricao'] ?? null),
            'cor' => $this->optionalColor($input['cor'] ?? null),
            'ordem' => max(0, (int) ($input['ordem'] ?? ($existing['ordem'] ?? 0))),
            'fixa' => $isFixed ? 1 : (isset($input['fixa']) ? 1 : (int) ($existing['fixa'] ?? 0)),
            'ativo' => $isFixed ? 1 : (isset($input['ativo']) ? (int) $input['ativo'] : (int) ($existing['ativo'] ?? 1)),
        ];
        $errors = [];

        if ($data['nome'] === '') {
            $errors['nome'] = 'Nome e obrigatorio.';
        }

        if ($data['codigo'] === '') {
            $errors['codigo'] = 'Codigo e obrigatorio.';
        } elseif (FunilEtapa::codigoExists($data['codigo'], $existing ? (int) $existing['id'] : null)) {
            $errors['codigo'] = 'Ja existe uma etapa com este codigo.';
        }

        if ($data['cor'] !== null && !preg_match('/^#[0-9a-fA-F]{6}$/', $data['cor'])) {
            $errors['cor'] = 'Informe uma cor em hexadecimal, como #36694d.';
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

    private function optionalColor(mixed $value): ?string
    {
        $value = $this->optionalString($value);

        return $value === null ? null : mb_strtolower($value);
    }

    private function slug(string $value): string
    {
        $value = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value) ?: $value;
        $value = mb_strtolower($value);
        $value = preg_replace('/[^a-z0-9]+/', '_', $value) ?? '';

        return trim($value, '_');
    }
}
