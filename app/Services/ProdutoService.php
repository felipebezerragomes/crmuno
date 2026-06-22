<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Scope;
use App\Models\Produto;

class ProdutoService
{
    public function all(string $search = ''): array
    {
        return Produto::all($search, Scope::isVendedor());
    }

    public function find(int $id): ?array
    {
        return Produto::find($id);
    }

    public function create(array $input): array
    {
        $result = $this->validate($input);

        if (!$result['ok']) {
            return $result;
        }

        $id = Produto::create($result['data']);

        return ['ok' => true, 'errors' => [], 'id' => $id];
    }

    public function update(int $id, array $input): array
    {
        $record = Produto::find($id);

        if (!$record) {
            return ['ok' => false, 'errors' => ['geral' => 'Produto nao encontrado.']];
        }

        $result = $this->validate($input, $record);

        if (!$result['ok']) {
            return $result;
        }

        Produto::update($id, $result['data']);

        return ['ok' => true, 'errors' => [], 'id' => $id];
    }

    public function setActive(int $id, bool $active): array
    {
        $record = Produto::find($id);

        if (!$record) {
            return ['ok' => false, 'errors' => ['geral' => 'Produto nao encontrado.']];
        }

        Produto::setActive($id, $active);

        return ['ok' => true, 'errors' => []];
    }

    private function validate(array $input, ?array $existing = null): array
    {
        $sku = $this->optionalString($input['sku'] ?? ($existing['sku'] ?? null));
        $data = [
            'sku' => $sku === null ? null : mb_strtoupper($sku),
            'nome' => trim((string) ($input['nome'] ?? ($existing['nome'] ?? ''))),
            'descricao' => $this->optionalString($input['descricao'] ?? ($existing['descricao'] ?? null)),
            'categoria' => $this->optionalString($input['categoria'] ?? ($existing['categoria'] ?? null)),
            'unidade' => $this->optionalString($input['unidade'] ?? ($existing['unidade'] ?? 'un')) ?? 'un',
            'preco_unitario' => null,
            'pecas_por_m2' => null,
            'ativo' => isset($input['ativo']) ? (int) $input['ativo'] : (int) ($existing['ativo'] ?? 1),
        ];
        $errors = [];

        if ($data['nome'] === '') {
            $errors['nome'] = 'Nome e obrigatorio.';
        }

        if ($data['sku'] !== null && Produto::skuExists($data['sku'], $existing ? (int) $existing['id'] : null)) {
            $errors['sku'] = 'SKU ja cadastrado.';
        }

        $preco = $this->decimalOrNull($input['preco_unitario'] ?? ($existing['preco_unitario'] ?? null), true, 'preco_unitario', $errors);
        $pecas = $this->decimalOrNull($input['pecas_por_m2'] ?? ($existing['pecas_por_m2'] ?? null), false, 'pecas_por_m2', $errors);

        if ($preco !== null && $preco < 0) {
            $errors['preco_unitario'] = 'Preco unitario deve ser maior ou igual a zero.';
        }

        if ($pecas !== null && $pecas < 0) {
            $errors['pecas_por_m2'] = 'Pecas por m2 deve ser maior ou igual a zero.';
        }

        $data['preco_unitario'] = $preco ?? '0.00';
        $data['pecas_por_m2'] = $pecas;

        return ['ok' => $errors === [], 'errors' => $errors, 'data' => $data];
    }

    private function optionalString(mixed $value): ?string
    {
        $value = trim((string) ($value ?? ''));

        return $value === '' ? null : $value;
    }

    private function decimalOrNull(mixed $value, bool $required, string $field, array &$errors): ?string
    {
        $value = trim((string) ($value ?? ''));

        if ($value === '') {
            if ($required) {
                $errors[$field] = 'Informe um valor valido.';
            }

            return null;
        }

        $value = str_replace(['R$', ' '], '', $value);

        if (str_contains($value, ',') && str_contains($value, '.')) {
            $value = str_replace('.', '', $value);
            $value = str_replace(',', '.', $value);
        } elseif (str_contains($value, ',')) {
            $value = str_replace(',', '.', $value);
        }

        if (!is_numeric($value)) {
            $errors[$field] = 'Informe um valor numerico.';

            return null;
        }

        return number_format((float) $value, 4, '.', '');
    }
}
