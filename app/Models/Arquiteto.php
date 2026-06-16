<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class Arquiteto
{
    public static function allWithScope(?int $vendedorId = null): array
    {
        $sql = 'SELECT a.*, v.nome AS vendedor_nome, e.nome AS escritorio_nome
                FROM arquitetos a
                LEFT JOIN vendedores v ON v.id = a.vendedor_id
                LEFT JOIN escritorios e ON e.id = a.escritorio_id
                WHERE a.deletado_em IS NULL';
        $params = [];

        if ($vendedorId !== null) {
            $sql .= ' AND a.vendedor_id = :vendedor_id';
            $params['vendedor_id'] = $vendedorId;
        }

        $statement = Database::connection()->prepare($sql . ' ORDER BY a.nome');
        $statement->execute($params);

        return $statement->fetchAll();
    }

    public static function activeByScope(?int $vendedorId = null): array
    {
        $sql = 'SELECT * FROM arquitetos WHERE ativo = 1 AND deletado_em IS NULL';
        $params = [];

        if ($vendedorId !== null) {
            $sql .= ' AND vendedor_id = :vendedor_id';
            $params['vendedor_id'] = $vendedorId;
        }

        $statement = Database::connection()->prepare($sql . ' ORDER BY nome');
        $statement->execute($params);

        return $statement->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT a.*, v.nome AS vendedor_nome, e.nome AS escritorio_nome
             FROM arquitetos a
             LEFT JOIN vendedores v ON v.id = a.vendedor_id
             LEFT JOIN escritorios e ON e.id = a.escritorio_id
             WHERE a.id = :id AND a.deletado_em IS NULL
             LIMIT 1'
        );
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();

        return $row ?: null;
    }

    public static function emailExists(string $email, ?int $ignoreId = null): bool
    {
        $sql = 'SELECT id FROM arquitetos WHERE email = :email AND deletado_em IS NULL';
        $params = ['email' => mb_strtolower($email)];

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
            'INSERT INTO arquitetos (vendedor_id, escritorio_id, nome, email, telefone, escritorio, cidade, uf, ativo)
             VALUES (:vendedor_id, :escritorio_id, :nome, :email, :telefone, :escritorio, :cidade, :uf, :ativo)'
        );
        $statement->execute([
            'vendedor_id' => $data['vendedor_id'],
            'escritorio_id' => $data['escritorio_id'],
            'nome' => $data['nome'],
            'email' => $data['email'],
            'telefone' => $data['telefone'],
            'escritorio' => $data['escritorio'],
            'cidade' => $data['cidade'],
            'uf' => $data['uf'],
            'ativo' => $data['ativo'],
        ]);

        return (int) Database::connection()->lastInsertId();
    }

    public static function update(int $id, array $data): void
    {
        $statement = Database::connection()->prepare(
            'UPDATE arquitetos
             SET vendedor_id = :vendedor_id,
                 escritorio_id = :escritorio_id,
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
            'escritorio_id' => $data['escritorio_id'],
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

    public static function countActive(?int $vendedorId = null): int
    {
        $sql = 'SELECT COUNT(*) FROM arquitetos WHERE ativo = 1 AND deletado_em IS NULL';
        $params = [];

        if ($vendedorId !== null) {
            $sql .= ' AND vendedor_id = :vendedor_id';
            $params['vendedor_id'] = $vendedorId;
        }

        $statement = Database::connection()->prepare($sql);
        $statement->execute($params);

        return (int) $statement->fetchColumn();
    }
}
