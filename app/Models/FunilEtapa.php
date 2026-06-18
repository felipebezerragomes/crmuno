<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class FunilEtapa
{
    public static function all(bool $includeInactive = true): array
    {
        $sql = 'SELECT * FROM funil_etapas WHERE deletado_em IS NULL';

        if (!$includeInactive) {
            $sql .= ' AND ativo = 1';
        }

        $statement = Database::connection()->query($sql . ' ORDER BY ordem, nome');

        return $statement->fetchAll();
    }

    public static function active(): array
    {
        return self::all(false);
    }

    public static function activeForNegotiation(): array
    {
        $statement = Database::connection()->query(
            "SELECT * FROM funil_etapas
             WHERE ativo = 1
                AND deletado_em IS NULL
                AND codigo NOT IN ('ganho', 'perdido')
             ORDER BY ordem, nome"
        );

        return $statement->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT * FROM funil_etapas WHERE id = :id AND deletado_em IS NULL LIMIT 1'
        );
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();

        return $row ?: null;
    }

    public static function findByCodigo(string $codigo): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT * FROM funil_etapas WHERE codigo = :codigo AND deletado_em IS NULL LIMIT 1'
        );
        $statement->execute(['codigo' => $codigo]);
        $row = $statement->fetch();

        return $row ?: null;
    }

    public static function firstActive(): ?array
    {
        $statement = Database::connection()->query(
            'SELECT * FROM funil_etapas WHERE ativo = 1 AND deletado_em IS NULL ORDER BY ordem, nome LIMIT 1'
        );
        $row = $statement->fetch();

        return $row ?: null;
    }

    public static function firstOpenStage(): ?array
    {
        $statement = Database::connection()->query(
            "SELECT * FROM funil_etapas
             WHERE ativo = 1
                AND deletado_em IS NULL
                AND codigo NOT IN ('ganho', 'perdido')
             ORDER BY ordem, nome
             LIMIT 1"
        );
        $row = $statement->fetch();

        return $row ?: null;
    }

    public static function codigoExists(string $codigo, ?int $ignoreId = null): bool
    {
        $sql = 'SELECT id FROM funil_etapas WHERE codigo = :codigo AND deletado_em IS NULL';
        $params = ['codigo' => $codigo];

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
            'INSERT INTO funil_etapas (codigo, nome, descricao, cor, ordem, fixa, ativo)
             VALUES (:codigo, :nome, :descricao, :cor, :ordem, :fixa, :ativo)'
        );
        $statement->execute(self::payload($data));

        return (int) Database::connection()->lastInsertId();
    }

    public static function update(int $id, array $data): void
    {
        $payload = self::payload($data);
        $payload['id'] = $id;

        $statement = Database::connection()->prepare(
            'UPDATE funil_etapas
             SET codigo = :codigo,
                 nome = :nome,
                 descricao = :descricao,
                 cor = :cor,
                 ordem = :ordem,
                 fixa = :fixa,
                 ativo = :ativo
             WHERE id = :id AND deletado_em IS NULL'
        );
        $statement->execute($payload);
    }

    public static function setActive(int $id, bool $active): void
    {
        $statement = Database::connection()->prepare(
            'UPDATE funil_etapas SET ativo = :ativo WHERE id = :id AND deletado_em IS NULL'
        );
        $statement->execute([
            'id' => $id,
            'ativo' => $active ? 1 : 0,
        ]);
    }

    private static function payload(array $data): array
    {
        return [
            'codigo' => $data['codigo'],
            'nome' => $data['nome'],
            'descricao' => $data['descricao'],
            'cor' => $data['cor'],
            'ordem' => $data['ordem'],
            'fixa' => $data['fixa'],
            'ativo' => $data['ativo'],
        ];
    }
}
