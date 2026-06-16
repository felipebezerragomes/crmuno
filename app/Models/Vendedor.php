<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class Vendedor
{
    public static function all(): array
    {
        $statement = Database::connection()->query(
            'SELECT * FROM vendedores WHERE deletado_em IS NULL ORDER BY nome ASC'
        );

        return $statement->fetchAll();
    }

    public static function active(): array
    {
        $statement = Database::connection()->query(
            'SELECT * FROM vendedores WHERE ativo = 1 AND deletado_em IS NULL ORDER BY nome ASC'
        );

        return $statement->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT * FROM vendedores WHERE id = :id AND deletado_em IS NULL LIMIT 1'
        );
        $statement->execute(['id' => $id]);
        $vendedor = $statement->fetch();

        return $vendedor ?: null;
    }

    public static function emailExists(string $email, ?int $ignoreId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM vendedores WHERE email = :email AND deletado_em IS NULL';
        $params = ['email' => mb_strtolower($email)];

        if ($ignoreId !== null) {
            $sql .= ' AND id <> :ignore_id';
            $params['ignore_id'] = $ignoreId;
        }

        $statement = Database::connection()->prepare($sql);
        $statement->execute($params);

        return (int) $statement->fetchColumn() > 0;
    }

    public static function create(array $data): int
    {
        $pdo = Database::connection();
        $statement = $pdo->prepare(
            'INSERT INTO vendedores (nome, email, telefone, ativo)
             VALUES (:nome, :email, :telefone, :ativo)'
        );
        $statement->execute($data);

        return (int) $pdo->lastInsertId();
    }

    public static function update(int $id, array $data): void
    {
        $statement = Database::connection()->prepare(
            'UPDATE vendedores
             SET nome = :nome, email = :email, telefone = :telefone, ativo = :ativo
             WHERE id = :id AND deletado_em IS NULL'
        );
        $statement->execute([
            'id' => $id,
            'nome' => $data['nome'],
            'email' => $data['email'],
            'telefone' => $data['telefone'],
            'ativo' => $data['ativo'],
        ]);
    }

    public static function setActive(int $id, bool $active): void
    {
        $statement = Database::connection()->prepare(
            'UPDATE vendedores SET ativo = :ativo WHERE id = :id AND deletado_em IS NULL'
        );
        $statement->execute([
            'id' => $id,
            'ativo' => $active ? 1 : 0,
        ]);
    }
}
