<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class Produto
{
    public static function all(string $search = '', bool $onlyActive = false): array
    {
        $sql = 'SELECT * FROM produtos WHERE deletado_em IS NULL';
        $params = [];

        if ($onlyActive) {
            $sql .= ' AND ativo = 1';
        }

        if ($search !== '') {
            $sql .= ' AND (nome LIKE :search OR sku LIKE :search OR categoria LIKE :search)';
            $params['search'] = '%' . $search . '%';
        }

        $statement = Database::connection()->prepare($sql . ' ORDER BY nome');
        $statement->execute($params);

        return $statement->fetchAll();
    }

    public static function active(): array
    {
        return self::all('', true);
    }

    public static function find(int $id): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT * FROM produtos WHERE id = :id AND deletado_em IS NULL LIMIT 1'
        );
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();

        return $row ?: null;
    }

    public static function skuExists(string $sku, ?int $ignoreId = null): bool
    {
        $sql = 'SELECT id FROM produtos WHERE sku = :sku AND deletado_em IS NULL';
        $params = ['sku' => $sku];

        if ($ignoreId !== null) {
            $sql .= ' AND id <> :id';
            $params['id'] = $ignoreId;
        }

        $statement = Database::connection()->prepare($sql . ' LIMIT 1');
        $statement->execute($params);

        return (bool) $statement->fetch();
    }

    public static function create(array $data): int
    {
        $statement = Database::connection()->prepare(
            'INSERT INTO produtos (sku, nome, descricao, categoria, unidade, preco_unitario, pecas_por_m2, ativo)
             VALUES (:sku, :nome, :descricao, :categoria, :unidade, :preco_unitario, :pecas_por_m2, :ativo)'
        );
        $statement->execute(self::payload($data));

        return (int) Database::connection()->lastInsertId();
    }

    public static function update(int $id, array $data): void
    {
        $payload = self::payload($data);
        $payload['id'] = $id;

        $statement = Database::connection()->prepare(
            'UPDATE produtos
             SET sku = :sku,
                 nome = :nome,
                 descricao = :descricao,
                 categoria = :categoria,
                 unidade = :unidade,
                 preco_unitario = :preco_unitario,
                 pecas_por_m2 = :pecas_por_m2,
                 ativo = :ativo
             WHERE id = :id AND deletado_em IS NULL'
        );
        $statement->execute($payload);
    }

    public static function setActive(int $id, bool $active): void
    {
        $statement = Database::connection()->prepare(
            'UPDATE produtos SET ativo = :ativo WHERE id = :id AND deletado_em IS NULL'
        );
        $statement->execute([
            'id' => $id,
            'ativo' => $active ? 1 : 0,
        ]);
    }

    private static function payload(array $data): array
    {
        return [
            'sku' => $data['sku'],
            'nome' => $data['nome'],
            'descricao' => $data['descricao'],
            'categoria' => $data['categoria'],
            'unidade' => $data['unidade'],
            'preco_unitario' => $data['preco_unitario'],
            'pecas_por_m2' => $data['pecas_por_m2'],
            'ativo' => $data['ativo'],
        ];
    }
}
