<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class CirculoCategoria
{
    public static function all(): array
    {
        $statement = Database::connection()->query(
            'SELECT * FROM circulo_categorias WHERE deletado_em IS NULL ORDER BY ordem, pontos_minimos, nome'
        );

        return $statement->fetchAll();
    }

    public static function active(): array
    {
        $statement = Database::connection()->query(
            'SELECT * FROM circulo_categorias WHERE ativo = 1 AND deletado_em IS NULL ORDER BY ordem, pontos_minimos'
        );

        return $statement->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT * FROM circulo_categorias WHERE id = :id AND deletado_em IS NULL LIMIT 1'
        );
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();

        return $row ?: null;
    }

    public static function findForPoints(int $points): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT * FROM circulo_categorias
             WHERE ativo = 1 AND deletado_em IS NULL
                 AND :pontos_minimos >= pontos_minimos
                 AND (pontos_maximos IS NULL OR :pontos_maximos <= pontos_maximos)
             ORDER BY pontos_minimos DESC, ordem DESC
             LIMIT 1'
        );
        $normalized = max(0, $points);
        $statement->execute(['pontos_minimos' => $normalized, 'pontos_maximos' => $normalized]);
        $row = $statement->fetch();

        return $row ?: null;
    }

    public static function codeExists(string $code, ?int $ignoreId = null): bool
    {
        $sql = 'SELECT id FROM circulo_categorias WHERE codigo = :codigo AND deletado_em IS NULL';
        $params = ['codigo' => $code];
        if ($ignoreId !== null) {
            $sql .= ' AND id <> :id';
            $params['id'] = $ignoreId;
        }
        $statement = Database::connection()->prepare($sql . ' LIMIT 1');
        $statement->execute($params);

        return (bool) $statement->fetchColumn();
    }

    public static function create(array $data): int
    {
        $statement = Database::connection()->prepare(
            'INSERT INTO circulo_categorias
                (codigo, nome, descricao, pontos_minimos, pontos_maximos, ordem, beneficios, ativo)
             VALUES
                (:codigo, :nome, :descricao, :pontos_minimos, :pontos_maximos, :ordem, :beneficios, :ativo)'
        );
        $statement->execute(self::payload($data));

        return (int) Database::connection()->lastInsertId();
    }

    public static function update(int $id, array $data): void
    {
        $payload = self::payload($data);
        $payload['id'] = $id;
        $statement = Database::connection()->prepare(
            'UPDATE circulo_categorias
             SET codigo = :codigo, nome = :nome, descricao = :descricao,
                 pontos_minimos = :pontos_minimos, pontos_maximos = :pontos_maximos,
                 ordem = :ordem, beneficios = :beneficios, ativo = :ativo
             WHERE id = :id AND deletado_em IS NULL'
        );
        $statement->execute($payload);
    }

    public static function setActive(int $id, bool $active): void
    {
        $statement = Database::connection()->prepare(
            'UPDATE circulo_categorias SET ativo = :ativo WHERE id = :id AND deletado_em IS NULL'
        );
        $statement->execute(['id' => $id, 'ativo' => $active ? 1 : 0]);
    }

    private static function payload(array $data): array
    {
        return [
            'codigo' => $data['codigo'],
            'nome' => $data['nome'],
            'descricao' => $data['descricao'],
            'pontos_minimos' => $data['pontos_minimos'],
            'pontos_maximos' => $data['pontos_maximos'],
            'ordem' => $data['ordem'],
            'beneficios' => $data['beneficios'],
            'ativo' => $data['ativo'],
        ];
    }
}
