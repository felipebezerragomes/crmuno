<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class Escritorio
{
    public static function allWithScope(?int $vendedorId = null, string $search = ''): array
    {
        $sql = 'SELECT e.*,
                       v.nome AS vendedor_nome,
                       (
                           SELECT COUNT(*)
                           FROM arquitetos a
                           WHERE a.escritorio_id = e.id
                               AND a.deletado_em IS NULL
                       ) AS arquitetos_total
                FROM escritorios e
                INNER JOIN vendedores v ON v.id = e.vendedor_id
                WHERE e.deletado_em IS NULL';
        $params = [];

        if ($vendedorId !== null) {
            $sql .= ' AND e.vendedor_id = :vendedor_id';
            $params['vendedor_id'] = $vendedorId;
        }

        if ($search !== '') {
            $sql .= ' AND e.nome LIKE :search';
            $params['search'] = '%' . $search . '%';
        }

        $sql .= ' ORDER BY e.nome';

        $statement = Database::connection()->prepare($sql);
        $statement->execute($params);

        return $statement->fetchAll();
    }

    public static function activeByScope(?int $vendedorId = null): array
    {
        $sql = 'SELECT * FROM escritorios WHERE ativo = 1 AND deletado_em IS NULL';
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
            'SELECT e.*, v.nome AS vendedor_nome
             FROM escritorios e
             INNER JOIN vendedores v ON v.id = e.vendedor_id
             WHERE e.id = :id AND e.deletado_em IS NULL
             LIMIT 1'
        );
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();

        return $row ?: null;
    }

    public static function create(array $data): int
    {
        $statement = Database::connection()->prepare(
            'INSERT INTO escritorios
                (vendedor_id, nome, telefone, email, instagram, site, cidade, uf, endereco, observacoes, ativo)
             VALUES
                (:vendedor_id, :nome, :telefone, :email, :instagram, :site, :cidade, :uf, :endereco, :observacoes, :ativo)'
        );
        $statement->execute(self::payload($data));

        return (int) Database::connection()->lastInsertId();
    }

    public static function update(int $id, array $data): void
    {
        $payload = self::payload($data);
        $payload['id'] = $id;

        $statement = Database::connection()->prepare(
            'UPDATE escritorios
             SET vendedor_id = :vendedor_id,
                 nome = :nome,
                 telefone = :telefone,
                 email = :email,
                 instagram = :instagram,
                 site = :site,
                 cidade = :cidade,
                 uf = :uf,
                 endereco = :endereco,
                 observacoes = :observacoes,
                 ativo = :ativo
             WHERE id = :id AND deletado_em IS NULL'
        );
        $statement->execute($payload);
    }

    public static function setActive(int $id, bool $active): void
    {
        $statement = Database::connection()->prepare(
            'UPDATE escritorios SET ativo = :ativo WHERE id = :id AND deletado_em IS NULL'
        );
        $statement->execute([
            'id' => $id,
            'ativo' => $active ? 1 : 0,
        ]);
    }

    public static function countActive(?int $vendedorId = null): int
    {
        $sql = 'SELECT COUNT(*) FROM escritorios WHERE ativo = 1 AND deletado_em IS NULL';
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
            'nome' => $data['nome'],
            'telefone' => $data['telefone'],
            'email' => $data['email'],
            'instagram' => $data['instagram'],
            'site' => $data['site'],
            'cidade' => $data['cidade'],
            'uf' => $data['uf'],
            'endereco' => $data['endereco'],
            'observacoes' => $data['observacoes'],
            'ativo' => $data['ativo'],
        ];
    }
}
