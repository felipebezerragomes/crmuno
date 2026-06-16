<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class Arquiteto
{
    public static function allWithVendor(): array
    {
        $statement = Database::connection()->query(
            'SELECT a.*, v.nome AS vendedor_nome
             FROM arquitetos a
             LEFT JOIN vendedores v ON v.id = a.vendedor_id
             WHERE a.deletado_em IS NULL
             ORDER BY a.nome ASC'
        );

        return $statement->fetchAll();
    }

    public static function active(): array
    {
        $statement = Database::connection()->query(
            'SELECT a.*, v.nome AS vendedor_nome
             FROM arquitetos a
             LEFT JOIN vendedores v ON v.id = a.vendedor_id
             WHERE a.ativo = 1 AND a.deletado_em IS NULL
             ORDER BY a.nome ASC'
        );

        return $statement->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT a.*, v.nome AS vendedor_nome
             FROM arquitetos a
             LEFT JOIN vendedores v ON v.id = a.vendedor_id
             WHERE a.id = :id AND a.deletado_em IS NULL
             LIMIT 1'
        );
        $statement->execute(['id' => $id]);
        $arquiteto = $statement->fetch();

        return $arquiteto ?: null;
    }

    public static function emailExists(string $email, ?int $ignoreId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM arquitetos WHERE email = :email AND deletado_em IS NULL';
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
            'INSERT INTO arquitetos (vendedor_id, nome, email, telefone, escritorio, cidade, uf, ativo)
             VALUES (:vendedor_id, :nome, :email, :telefone, :escritorio, :cidade, :uf, :ativo)'
        );
        $statement->execute($data);

        return (int) $pdo->lastInsertId();
    }

    public static function update(int $id, array $data): void
    {
        $statement = Database::connection()->prepare(
            'UPDATE arquitetos
             SET vendedor_id = :vendedor_id,
                 nome = :nome,
                 email = :email,
                 telefone = :telefone,
                 escritorio = :escritorio,
                 cidade = :cidade,
                 uf = :uf,
                 ativo = :ativo
             WHERE id = :id AND deletado_em IS NULL'
        );
        $statement->execute([
            'id' => $id,
            'vendedor_id' => $data['vendedor_id'],
            'nome' => $data['nome'],
            'email' => $data['email'],
            'telefone' => $data['telefone'],
            'escritorio' => $data['escritorio'],
            'cidade' => $data['cidade'],
            'uf' => $data['uf'],
            'ativo' => $data['ativo'],
        ]);
    }

    public static function setActive(int $id, bool $active): void
    {
        $statement = Database::connection()->prepare(
            'UPDATE arquitetos SET ativo = :ativo WHERE id = :id AND deletado_em IS NULL'
        );
        $statement->execute([
            'id' => $id,
            'ativo' => $active ? 1 : 0,
        ]);
    }
}
