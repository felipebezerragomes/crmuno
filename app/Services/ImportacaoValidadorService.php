<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

class ImportacaoValidadorService
{
    public function validate(string $type, array $row, ?int $defaultVendedorId, bool $forceVendedor): array
    {
        if ($this->isBlankRow($row)) {
            return $this->result('ignorada', 'ignorar', $type, null, [], [], []);
        }

        return match ($type) {
            'vendedores' => $this->validateVendedor($row),
            'escritorios' => $this->validateEscritorio($row, $defaultVendedorId),
            'arquitetos' => $this->validateArquiteto($row, $defaultVendedorId, $forceVendedor),
            'clientes' => $this->validateCliente($row, $defaultVendedorId, $forceVendedor),
            'produtos' => $this->validateProduto($row),
            default => $this->result('invalida', 'erro', $type, null, [], ['tipo' => 'Tipo de importacao invalido.'], []),
        };
    }

    private function validateVendedor(array $row): array
    {
        $errors = [];
        $warnings = [];
        $data = [
            'nome' => $this->requiredString($row['nome'] ?? null),
            'email' => $this->optionalEmail($row['email'] ?? null),
            'telefone' => $this->optionalPhone($row['telefone'] ?? null),
            'ativo' => $this->boolean($row['ativo'] ?? null, 1, 'ativo', $errors),
        ];

        if ($data['nome'] === '') {
            $errors['nome'] = 'Nome e obrigatorio.';
        }

        if ($data['email'] !== null && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'E-mail deve ser valido.';
        }

        $existing = null;
        if ($data['email'] !== null) {
            $existing = $this->findVendedorByEmail($data['email']);
        } elseif ($data['nome'] !== '') {
            $existing = $this->findVendedorByName($data['nome']);
            $warnings['email'] = 'Sem e-mail; identificacao por nome pode gerar duplicidade.';
        }

        return $this->resultFromErrors($errors, $warnings, 'vendedor', $existing, $data);
    }

    private function validateEscritorio(array $row, ?int $defaultVendedorId): array
    {
        $errors = [];
        $warnings = [];
        $vendedorId = $this->resolveVendedor($row, $defaultVendedorId, false, $errors, $warnings);
        $data = [
            'vendedor_id' => $vendedorId,
            'nome' => $this->requiredString($row['nome'] ?? null),
            'telefone' => $this->optionalPhone($row['telefone'] ?? null),
            'email' => $this->optionalEmail($row['email'] ?? null),
            'instagram' => $this->optionalString($row['instagram'] ?? null),
            'site' => $this->optionalString($row['site'] ?? null),
            'cidade' => $this->optionalString($row['cidade'] ?? null),
            'uf' => $this->optionalUf($row['uf'] ?? null),
            'endereco' => $this->optionalString($row['endereco'] ?? null),
            'observacoes' => $this->optionalString($row['observacoes'] ?? null),
            'ativo' => $this->boolean($row['ativo'] ?? null, 1, 'ativo', $errors),
        ];

        if ($data['nome'] === '') {
            $errors['nome'] = 'Nome e obrigatorio.';
        }

        $this->validateEmailAndUf($data, $errors);

        $existing = null;
        if ($data['email'] !== null && !isset($errors['email'])) {
            $existing = $this->findEscritorioByEmail($data['email']);
        }

        if (!$existing && $data['nome'] !== '' && $vendedorId !== null) {
            $existing = $this->findEscritorioByNameAndVendedor($data['nome'], $vendedorId);
        }

        return $this->resultFromErrors($errors, $warnings, 'escritorio', $existing, $data);
    }

    private function validateArquiteto(array $row, ?int $defaultVendedorId, bool $forceVendedor): array
    {
        $errors = [];
        $warnings = [];
        $vendedorId = $this->resolveVendedor($row, $defaultVendedorId, $forceVendedor, $errors, $warnings);
        $escritorio = $vendedorId === null ? null : $this->resolveEscritorio($row, $vendedorId, $errors);
        $data = [
            'vendedor_id' => $vendedorId,
            'escritorio_id' => $escritorio ? (int) $escritorio['id'] : null,
            'nome' => $this->requiredString($row['nome'] ?? null),
            'email' => $this->optionalEmail($row['email'] ?? null),
            'telefone' => $this->optionalPhone($row['telefone'] ?? null),
            'escritorio' => $escritorio['nome'] ?? null,
            'cidade' => $this->optionalString($row['cidade'] ?? null),
            'uf' => $this->optionalUf($row['uf'] ?? null),
            'ativo' => $this->boolean($row['ativo'] ?? null, 1, 'ativo', $errors),
        ];

        if ($data['nome'] === '') {
            $errors['nome'] = 'Nome e obrigatorio.';
        }

        $this->validateEmailAndUf($data, $errors);

        $existing = null;
        if ($data['email'] !== null && !isset($errors['email'])) {
            $existing = $this->findArquitetoByEmail($data['email']);
        } elseif ($data['nome'] !== '' && $vendedorId !== null) {
            $existing = $this->findArquitetoByNameAndVendedor($data['nome'], $vendedorId);
            $warnings['email'] = 'Sem e-mail; identificacao por nome e vendedor pode gerar duplicidade.';
        }

        if ($forceVendedor && $existing && (int) ($existing['vendedor_id'] ?? 0) !== (int) $vendedorId) {
            $errors['vendedor_id'] = 'Especificador existente esta fora da sua carteira.';
        }

        return $this->resultFromErrors($errors, $warnings, 'arquiteto', $existing, $data);
    }

    private function validateCliente(array $row, ?int $defaultVendedorId, bool $forceVendedor): array
    {
        $errors = [];
        $warnings = [];
        $vendedorId = $this->resolveVendedor($row, $defaultVendedorId, $forceVendedor, $errors, $warnings);
        $arquiteto = $vendedorId === null ? null : $this->resolveArquiteto($row, $vendedorId, $errors);
        $data = [
            'vendedor_id' => $vendedorId,
            'arquiteto_id' => $arquiteto ? (int) $arquiteto['id'] : null,
            'nome' => $this->requiredString($row['nome'] ?? null),
            'documento' => $this->optionalDocument($row['documento'] ?? null),
            'telefone' => $this->optionalPhone($row['telefone'] ?? null),
            'email' => $this->optionalEmail($row['email'] ?? null),
            'instagram' => $this->optionalString($row['instagram'] ?? null),
            'cidade' => $this->optionalString($row['cidade'] ?? null),
            'uf' => $this->optionalUf($row['uf'] ?? null),
            'endereco' => $this->optionalString($row['endereco'] ?? null),
            'origem' => $this->optionalString($row['origem'] ?? null),
            'observacoes' => $this->optionalString($row['observacoes'] ?? null),
            'ativo' => $this->boolean($row['ativo'] ?? null, 1, 'ativo', $errors),
        ];

        if ($data['nome'] === '') {
            $errors['nome'] = 'Nome e obrigatorio.';
        }

        $this->validateEmailAndUf($data, $errors);

        $existing = null;
        if ($data['documento'] !== null) {
            $existing = $this->findClienteByDocumento($data['documento']);
        }

        if (!$existing && $data['email'] !== null && !isset($errors['email'])) {
            $existing = $this->findClienteByEmail($data['email']);
        }

        if ($forceVendedor && $existing && (int) ($existing['vendedor_id'] ?? 0) !== (int) $vendedorId) {
            $errors['vendedor_id'] = 'Cliente existente esta fora da sua carteira.';
        }

        return $this->resultFromErrors($errors, $warnings, 'cliente', $existing, $data);
    }

    private function validateProduto(array $row): array
    {
        $errors = [];
        $warnings = [];
        $data = [
            'sku' => $this->optionalSku($row['sku'] ?? null),
            'nome' => $this->requiredString($row['nome'] ?? null),
            'descricao' => $this->optionalString($row['descricao'] ?? null),
            'categoria' => $this->optionalString($row['categoria'] ?? null),
            'unidade' => $this->optionalString($row['unidade'] ?? null) ?? 'un',
            'preco_unitario' => $this->decimal($row['preco_unitario'] ?? null, true, 'preco_unitario', $errors, 2),
            'pecas_por_m2' => $this->decimal($row['pecas_por_m2'] ?? null, false, 'pecas_por_m2', $errors, 4),
            'ativo' => $this->boolean($row['ativo'] ?? null, 1, 'ativo', $errors),
        ];

        if ($data['nome'] === '') {
            $errors['nome'] = 'Nome e obrigatorio.';
        }

        $existing = null;
        if ($data['sku'] !== null) {
            $existing = $this->findProdutoBySku($data['sku']);
        } else {
            $warnings['sku'] = 'Sem SKU; a linha sera tratada como criacao.';
        }

        return $this->resultFromErrors($errors, $warnings, 'produto', $existing, $data);
    }

    private function resolveVendedor(array $row, ?int $defaultVendedorId, bool $force, array &$errors, array &$warnings): ?int
    {
        $csvId = $this->intOrNull($row['vendedor_id'] ?? null);
        $csvEmail = $this->optionalEmail($row['vendedor_email'] ?? null);

        if ($force) {
            if ($defaultVendedorId === null) {
                $errors['vendedor_id'] = 'Usuario vendedor sem carteira vinculada.';

                return null;
            }

            if ($csvId !== null && $csvId !== $defaultVendedorId) {
                $warnings['vendedor_id'] = 'vendedor_id do CSV foi ignorado; usada a carteira do usuario.';
            }

            if ($csvEmail !== null) {
                $csvVendedor = $this->findVendedorByEmail($csvEmail);
                if ($csvVendedor && (int) $csvVendedor['id'] !== $defaultVendedorId) {
                    $warnings['vendedor_email'] = 'vendedor_email do CSV foi ignorado; usada a carteira do usuario.';
                }
            }

            return $defaultVendedorId;
        }

        $vendedorId = $csvId ?? $defaultVendedorId;

        if ($csvEmail !== null) {
            $vendedor = $this->findVendedorByEmail($csvEmail);
            if (!$vendedor) {
                $errors['vendedor_email'] = 'Vendedor nao encontrado por e-mail.';
            } elseif ($csvId !== null && (int) $vendedor['id'] !== $csvId) {
                $errors['vendedor_id'] = 'vendedor_id diverge do vendedor_email.';
            } else {
                $vendedorId = (int) $vendedor['id'];
            }
        }

        if ($vendedorId === null) {
            $errors['vendedor_id'] = 'Vendedor e obrigatorio.';
        } elseif (!$this->findVendedorById($vendedorId)) {
            $errors['vendedor_id'] = 'Vendedor nao encontrado.';
        } elseif ($defaultVendedorId !== null && ($csvId !== null || $csvEmail !== null) && $vendedorId !== $defaultVendedorId) {
            $errors['vendedor_id'] = 'Vendedor do CSV diverge do vendedor padrao selecionado.';
        }

        return $vendedorId;
    }

    private function resolveEscritorio(array $row, int $vendedorId, array &$errors): ?array
    {
        $id = $this->intOrNull($row['escritorio_id'] ?? null);
        $name = $this->optionalString($row['escritorio_nome'] ?? null);

        if ($id !== null) {
            $office = $this->findEscritorioById($id);
            if (!$office) {
                $errors['escritorio_id'] = 'Escritorio nao encontrado.';

                return null;
            }

            if ((int) $office['vendedor_id'] !== $vendedorId) {
                $errors['escritorio_id'] = 'Escritorio pertence a outro vendedor.';

                return null;
            }

            return $office;
        }

        if ($name !== null) {
            $office = $this->findEscritorioByNameAndVendedor($name, $vendedorId);
            if (!$office) {
                $errors['escritorio_nome'] = 'Escritorio nao encontrado na carteira.';

                return null;
            }

            return $office;
        }

        return null;
    }

    private function resolveArquiteto(array $row, int $vendedorId, array &$errors): ?array
    {
        $id = $this->intOrNull($row['arquiteto_id'] ?? null);
        $email = $this->optionalEmail($row['arquiteto_email'] ?? null);

        if ($id !== null) {
            $arquiteto = $this->findArquitetoById($id);
            if (!$arquiteto) {
                $errors['arquiteto_id'] = 'Especificador nao encontrado.';

                return null;
            }

            if ((int) ($arquiteto['vendedor_id'] ?? 0) !== $vendedorId) {
                $errors['arquiteto_id'] = 'Especificador pertence a outro vendedor.';

                return null;
            }

            return $arquiteto;
        }

        if ($email !== null) {
            $arquiteto = $this->findArquitetoByEmail($email);
            if (!$arquiteto || (int) ($arquiteto['vendedor_id'] ?? 0) !== $vendedorId) {
                $errors['arquiteto_email'] = 'Especificador nao encontrado na carteira.';

                return null;
            }

            return $arquiteto;
        }

        return null;
    }

    private function resultFromErrors(array $errors, array $warnings, string $entityType, ?array $existing, array $data): array
    {
        if ($errors !== []) {
            return $this->result('invalida', 'erro', $entityType, null, $data, $errors, $warnings);
        }

        return $this->result(
            'valida',
            $existing ? 'atualizar' : 'criar',
            $entityType,
            $existing ? (int) $existing['id'] : null,
            $data,
            [],
            $warnings
        );
    }

    private function result(
        string $status,
        string $action,
        string $entityType,
        ?int $entityId,
        array $data,
        array $errors,
        array $warnings
    ): array {
        return [
            'status' => $status,
            'acao' => $action,
            'entidade_tipo' => $entityType,
            'entidade_id' => $entityId,
            'dados' => $data,
            'errors' => $errors,
            'warnings' => $warnings,
        ];
    }

    private function validateEmailAndUf(array $data, array &$errors): void
    {
        if (($data['email'] ?? null) !== null && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'E-mail deve ser valido.';
        }

        if (($data['uf'] ?? null) !== null && strlen((string) $data['uf']) !== 2) {
            $errors['uf'] = 'UF deve ter 2 caracteres.';
        }
    }

    private function isBlankRow(array $row): bool
    {
        foreach ($row as $value) {
            if (trim((string) ($value ?? '')) !== '') {
                return false;
            }
        }

        return true;
    }

    private function requiredString(mixed $value): string
    {
        return $this->squish((string) ($value ?? ''));
    }

    private function optionalString(mixed $value): ?string
    {
        $value = $this->squish((string) ($value ?? ''));

        return $value === '' ? null : $value;
    }

    private function optionalEmail(mixed $value): ?string
    {
        $value = $this->optionalString($value);

        return $value === null ? null : mb_strtolower($value);
    }

    private function optionalPhone(mixed $value): ?string
    {
        $value = $this->optionalString($value);
        if ($value === null) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $value) ?? '';

        return $digits === '' ? null : $digits;
    }

    private function optionalDocument(mixed $value): ?string
    {
        $value = $this->optionalString($value);
        if ($value === null) {
            return null;
        }

        $document = preg_replace('/[^A-Za-z0-9]+/', '', $value) ?? '';

        return $document === '' ? null : mb_strtoupper($document);
    }

    private function optionalUf(mixed $value): ?string
    {
        $value = $this->optionalString($value);

        return $value === null ? null : mb_strtoupper($value);
    }

    private function optionalSku(mixed $value): ?string
    {
        $value = $this->optionalString($value);

        return $value === null ? null : mb_strtoupper($value);
    }

    private function boolean(mixed $value, int $default, string $field, array &$errors): int
    {
        $value = $this->optionalString($value);
        if ($value === null) {
            return $default;
        }

        $normalized = mb_strtolower($value);
        if (function_exists('iconv')) {
            $converted = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $normalized);
            if (is_string($converted) && $converted !== '') {
                $normalized = $converted;
            }
        }

        $truthy = ['sim', 's', 'yes', 'y', '1', 'true', 'ativo'];
        $falsy = ['nao', 'n', 'no', '0', 'false', 'inativo'];

        if (in_array($normalized, $truthy, true)) {
            return 1;
        }

        if (in_array($normalized, $falsy, true)) {
            return 0;
        }

        $errors[$field] = 'Valor booleano invalido.';

        return $default;
    }

    private function decimal(mixed $value, bool $required, string $field, array &$errors, int $scale): ?string
    {
        $value = $this->optionalString($value);
        if ($value === null) {
            if ($required) {
                $errors[$field] = 'Informe um valor numerico.';
            }

            return null;
        }

        $value = str_replace(['R$', '$', ' '], '', $value);
        $lastComma = strrpos($value, ',');
        $lastDot = strrpos($value, '.');

        if ($lastComma !== false && $lastDot !== false) {
            if ($lastComma > $lastDot) {
                $value = str_replace('.', '', $value);
                $value = str_replace(',', '.', $value);
            } else {
                $value = str_replace(',', '', $value);
            }
        } elseif ($lastComma !== false) {
            $value = str_replace(',', '.', $value);
        }

        if (!is_numeric($value)) {
            $errors[$field] = 'Informe um valor numerico.';

            return null;
        }

        $number = (float) $value;
        if ($number < 0) {
            $errors[$field] = 'Valor deve ser maior ou igual a zero.';
        }

        return number_format($number, $scale, '.', '');
    }

    private function intOrNull(mixed $value): ?int
    {
        if ($value === null || trim((string) $value) === '') {
            return null;
        }

        return (int) $value;
    }

    private function squish(string $value): string
    {
        $value = trim($value);

        return preg_replace('/\s+/', ' ', $value) ?? $value;
    }

    private function findVendedorById(int $id): ?array
    {
        return $this->findOne('SELECT * FROM vendedores WHERE id = :id AND deletado_em IS NULL LIMIT 1', ['id' => $id]);
    }

    private function findVendedorByEmail(string $email): ?array
    {
        return $this->findOne('SELECT * FROM vendedores WHERE email = :email AND deletado_em IS NULL LIMIT 1', ['email' => $email]);
    }

    private function findVendedorByName(string $name): ?array
    {
        return $this->findOne(
            'SELECT * FROM vendedores WHERE LOWER(TRIM(nome)) = :nome AND deletado_em IS NULL ORDER BY id LIMIT 1',
            ['nome' => mb_strtolower($name)]
        );
    }

    private function findEscritorioById(int $id): ?array
    {
        return $this->findOne('SELECT * FROM escritorios WHERE id = :id AND deletado_em IS NULL LIMIT 1', ['id' => $id]);
    }

    private function findEscritorioByEmail(string $email): ?array
    {
        return $this->findOne('SELECT * FROM escritorios WHERE email = :email AND deletado_em IS NULL ORDER BY id LIMIT 1', ['email' => $email]);
    }

    private function findEscritorioByNameAndVendedor(string $name, int $vendedorId): ?array
    {
        return $this->findOne(
            'SELECT * FROM escritorios WHERE LOWER(TRIM(nome)) = :nome AND vendedor_id = :vendedor_id AND deletado_em IS NULL ORDER BY id LIMIT 1',
            ['nome' => mb_strtolower($name), 'vendedor_id' => $vendedorId]
        );
    }

    private function findArquitetoById(int $id): ?array
    {
        return $this->findOne('SELECT * FROM arquitetos WHERE id = :id AND deletado_em IS NULL LIMIT 1', ['id' => $id]);
    }

    private function findArquitetoByEmail(string $email): ?array
    {
        return $this->findOne('SELECT * FROM arquitetos WHERE email = :email AND deletado_em IS NULL LIMIT 1', ['email' => $email]);
    }

    private function findArquitetoByNameAndVendedor(string $name, int $vendedorId): ?array
    {
        return $this->findOne(
            'SELECT * FROM arquitetos WHERE LOWER(TRIM(nome)) = :nome AND vendedor_id = :vendedor_id AND deletado_em IS NULL ORDER BY id LIMIT 1',
            ['nome' => mb_strtolower($name), 'vendedor_id' => $vendedorId]
        );
    }

    private function findClienteByDocumento(string $document): ?array
    {
        return $this->findOne('SELECT * FROM clientes WHERE documento = :documento AND deletado_em IS NULL ORDER BY id LIMIT 1', ['documento' => $document]);
    }

    private function findClienteByEmail(string $email): ?array
    {
        return $this->findOne('SELECT * FROM clientes WHERE email = :email AND deletado_em IS NULL ORDER BY id LIMIT 1', ['email' => $email]);
    }

    private function findProdutoBySku(string $sku): ?array
    {
        return $this->findOne('SELECT * FROM produtos WHERE sku = :sku AND deletado_em IS NULL LIMIT 1', ['sku' => $sku]);
    }

    private function findOne(string $sql, array $params): ?array
    {
        $statement = Database::connection()->prepare($sql);
        $statement->execute($params);
        $row = $statement->fetch();

        return $row ?: null;
    }
}
