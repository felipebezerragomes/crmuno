<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class Cliente
{
    public static function allWithScope(?int $vendedorId = null, string $search = ''): array
    {
        $sql = 'SELECT c.*, v.nome AS vendedor_nome, a.nome AS arquiteto_nome
                FROM clientes c
                INNER JOIN vendedores v ON v.id = c.vendedor_id
                LEFT JOIN arquitetos a ON a.id = c.arquiteto_id
                WHERE c.deletado_em IS NULL';
        $params = [];

        if ($vendedorId !== null) {
            $sql .= ' AND c.vendedor_id = :vendedor_id';
            $params['vendedor_id'] = $vendedorId;
        }

        if ($search !== '') {
            $sql .= ' AND c.nome LIKE :search';
            $params['search'] = '%' . $search . '%';
        }

        $statement = Database::connection()->prepare($sql . ' ORDER BY c.nome');
        $statement->execute($params);

        return $statement->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT c.*, v.nome AS vendedor_nome, a.nome AS arquiteto_nome
             FROM clientes c
             INNER JOIN vendedores v ON v.id = c.vendedor_id
             LEFT JOIN arquitetos a ON a.id = c.arquiteto_id
             WHERE c.id = :id AND c.deletado_em IS NULL
             LIMIT 1'
        );
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();

        return $row ?: null;
    }

    public static function activeByScope(?int $vendedorId = null): array
    {
        $sql = 'SELECT * FROM clientes WHERE ativo = 1 AND deletado_em IS NULL';
        $params = [];

        if ($vendedorId !== null) {
            $sql .= ' AND vendedor_id = :vendedor_id';
            $params['vendedor_id'] = $vendedorId;
        }

        $statement = Database::connection()->prepare($sql . ' ORDER BY nome');
        $statement->execute($params);

        return $statement->fetchAll();
    }

    public static function create(array $data): int
    {
        $statement = Database::connection()->prepare(
            'INSERT INTO clientes
                (vendedor_id, arquiteto_id, nome, documento, telefone, email, instagram, cidade, uf, endereco, origem, observacoes, ativo)
             VALUES
                (:vendedor_id, :arquiteto_id, :nome, :documento, :telefone, :email, :instagram, :cidade, :uf, :endereco, :origem, :observacoes, :ativo)'
        );
        $statement->execute(self::payload($data));

        return (int) Database::connection()->lastInsertId();
    }

    public static function update(int $id, array $data): void
    {
        $payload = self::payload($data);
        $payload['id'] = $id;

        $statement = Database::connection()->prepare(
            'UPDATE clientes
             SET vendedor_id = :vendedor_id,
                 arquiteto_id = :arquiteto_id,
                 nome = :nome,
                 documento = :documento,
                 telefone = :telefone,
                 email = :email,
                 instagram = :instagram,
                 cidade = :cidade,
                 uf = :uf,
                 endereco = :endereco,
                 origem = :origem,
                 observacoes = :observacoes,
                 ativo = :ativo
             WHERE id = :id AND deletado_em IS NULL'
        );
        $statement->execute($payload);
    }

    public static function setActive(int $id, bool $active): void
    {
        $statement = Database::connection()->prepare(
            'UPDATE clientes SET ativo = :ativo WHERE id = :id AND deletado_em IS NULL'
        );
        $statement->execute([
            'id' => $id,
            'ativo' => $active ? 1 : 0,
        ]);
    }

    public static function countActive(?int $vendedorId = null): int
    {
        $sql = 'SELECT COUNT(*) FROM clientes WHERE ativo = 1 AND deletado_em IS NULL';
        $params = [];

        if ($vendedorId !== null) {
            $sql .= ' AND vendedor_id = :vendedor_id';
            $params['vendedor_id'] = $vendedorId;
        }

        $statement = Database::connection()->prepare($sql);
        $statement->execute($params);

        return (int) $statement->fetchColumn();
    }

    private static function payload(array $data): array
    {
        return [
            'vendedor_id' => $data['vendedor_id'],
            'arquiteto_id' => $data['arquiteto_id'],
            'nome' => $data['nome'],
            'documento' => $data['documento'],
            'telefone' => $data['telefone'],
            'email' => $data['email'],
            'instagram' => $data['instagram'],
            'cidade' => $data['cidade'],
            'uf' => $data['uf'],
            'endereco' => $data['endereco'],
            'origem' => $data['origem'],
            'observacoes' => $data['observacoes'],
            'ativo' => $data['ativo'],
        ];
    }
}
