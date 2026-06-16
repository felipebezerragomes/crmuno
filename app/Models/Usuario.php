<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class Usuario
{
    public static function allWithRelations(): array
    {
        $statement = Database::connection()->query(
            'SELECT u.*, v.nome AS vendedor_nome, a.nome AS arquiteto_nome
             FROM usuarios u
             LEFT JOIN vendedores v ON v.id = u.vendedor_id
             LEFT JOIN arquitetos a ON a.id = u.arquiteto_id
             WHERE u.deletado_em IS NULL
             ORDER BY u.criado_em DESC, u.id DESC'
        );

        return $statement->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT u.*, v.nome AS vendedor_nome, a.nome AS arquiteto_nome
             FROM usuarios u
             LEFT JOIN vendedores v ON v.id = u.vendedor_id
             LEFT JOIN arquitetos a ON a.id = u.arquiteto_id
             WHERE u.id = :id AND u.deletado_em IS NULL
             LIMIT 1'
        );
        $statement->execute(['id' => $id]);
        $user = $statement->fetch();

        return $user ?: null;
    }

    public static function findByEmail(string $email): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT * FROM usuarios WHERE email = :email AND deletado_em IS NULL LIMIT 1'
        );
        $statement->execute(['email' => mb_strtolower($email)]);
        $user = $statement->fetch();

        return $user ?: null;
    }

    public static function emailExists(string $email, ?int $ignoreId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM usuarios WHERE email = :email AND deletado_em IS NULL';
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
            'INSERT INTO usuarios (nome, email, senha_hash, papel, vendedor_id, arquiteto_id, ativo, primeiro_acesso)
             VALUES (:nome, :email, :senha_hash, :papel, :vendedor_id, :arquiteto_id, :ativo, :primeiro_acesso)'
        );
        $statement->execute([
            'nome' => $data['nome'],
            'email' => $data['email'],
            'senha_hash' => password_hash($data['senha'], PASSWORD_DEFAULT),
            'papel' => $data['papel'],
            'vendedor_id' => $data['vendedor_id'],
            'arquiteto_id' => $data['arquiteto_id'],
            'ativo' => $data['ativo'],
            'primeiro_acesso' => 1,
        ]);

        return (int) $pdo->lastInsertId();
    }

    public static function update(int $id, array $data): void
    {
        $statement = Database::connection()->prepare(
            'UPDATE usuarios
             SET nome = :nome,
                 email = :email,
                 papel = :papel,
                 vendedor_id = :vendedor_id,
                 arquiteto_id = :arquiteto_id,
                 ativo = :ativo
             WHERE id = :id AND deletado_em IS NULL'
        );
        $statement->execute([
            'id' => $id,
            'nome' => $data['nome'],
            'email' => $data['email'],
            'papel' => $data['papel'],
            'vendedor_id' => $data['vendedor_id'],
            'arquiteto_id' => $data['arquiteto_id'],
            'ativo' => $data['ativo'],
        ]);
    }

    public static function updatePassword(int $id, string $password): void
    {
        $statement = Database::connection()->prepare(
            'UPDATE usuarios SET senha_hash = :senha_hash, primeiro_acesso = 1 WHERE id = :id AND deletado_em IS NULL'
        );
        $statement->execute([
            'id' => $id,
            'senha_hash' => password_hash($password, PASSWORD_DEFAULT),
        ]);
    }

    public static function setActive(int $id, bool $active): void
    {
        $statement = Database::connection()->prepare(
            'UPDATE usuarios SET ativo = :ativo WHERE id = :id AND deletado_em IS NULL'
        );
        $statement->execute([
            'id' => $id,
            'ativo' => $active ? 1 : 0,
        ]);
    }

    public static function activeAdminCount(): int
    {
        $statement = Database::connection()->query(
            "SELECT COUNT(*) FROM usuarios WHERE papel = 'admin' AND ativo = 1 AND deletado_em IS NULL"
        );

        return (int) $statement->fetchColumn();
    }

    public static function markLogin(int $id): void
    {
        $statement = Database::connection()->prepare(
            'UPDATE usuarios SET ultimo_login_em = NOW(), primeiro_acesso = 0 WHERE id = :id'
        );
        $statement->execute(['id' => $id]);
    }
}
