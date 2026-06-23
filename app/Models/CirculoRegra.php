<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class CirculoRegra
{
    public static function all(): array
    {
        $statement = Database::connection()->query(
            'SELECT * FROM circulo_regras WHERE deletado_em IS NULL ORDER BY automatico DESC, nome'
        );

        return $statement->fetchAll();
    }

    public static function active(): array
    {
        $statement = Database::connection()->query(
            'SELECT * FROM circulo_regras WHERE ativo = 1 AND deletado_em IS NULL ORDER BY nome'
        );

        return $statement->fetchAll();
    }

    public static function automaticByOrigin(string $origin, string $entityType): array
    {
        $statement = Database::connection()->prepare(
            'SELECT * FROM circulo_regras
             WHERE origem = :origem AND automatico = 1 AND ativo = 1 AND deletado_em IS NULL
                 AND entidade_tipo IN (:entidade_tipo, \'ambos\')
             ORDER BY id'
        );
        $statement->execute(['origem' => $origin, 'entidade_tipo' => $entityType]);

        return $statement->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT * FROM circulo_regras WHERE id = :id AND deletado_em IS NULL LIMIT 1'
        );
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();

        return $row ?: null;
    }

    public static function findActiveByCode(string $code): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT * FROM circulo_regras
             WHERE codigo = :codigo AND ativo = 1 AND deletado_em IS NULL LIMIT 1'
        );
        $statement->execute(['codigo' => $code]);
        $row = $statement->fetch();

        return $row ?: null;
    }

    public static function codeExists(string $code, ?int $ignoreId = null): bool
    {
        $sql = 'SELECT id FROM circulo_regras WHERE codigo = :codigo AND deletado_em IS NULL';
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
            'INSERT INTO circulo_regras
                (codigo, nome, descricao, origem, entidade_tipo, tipo_pontuacao, pontos,
                 percentual_valor, validade_dias, automatico, ativo)
             VALUES
                (:codigo, :nome, :descricao, :origem, :entidade_tipo, :tipo_pontuacao, :pontos,
                 :percentual_valor, :validade_dias, :automatico, :ativo)'
        );
        $statement->execute(self::payload($data));

        return (int) Database::connection()->lastInsertId();
    }

    public static function update(int $id, array $data): void
    {
        $payload = self::payload($data);
        $payload['id'] = $id;
        $statement = Database::connection()->prepare(
            'UPDATE circulo_regras
             SET codigo = :codigo, nome = :nome, descricao = :descricao, origem = :origem,
                 entidade_tipo = :entidade_tipo, tipo_pontuacao = :tipo_pontuacao,
                 pontos = :pontos, percentual_valor = :percentual_valor,
                 validade_dias = :validade_dias, automatico = :automatico, ativo = :ativo
             WHERE id = :id AND deletado_em IS NULL'
        );
        $statement->execute($payload);
    }

    public static function setActive(int $id, bool $active): void
    {
        $statement = Database::connection()->prepare(
            'UPDATE circulo_regras SET ativo = :ativo WHERE id = :id AND deletado_em IS NULL'
        );
        $statement->execute(['id' => $id, 'ativo' => $active ? 1 : 0]);
    }

    private static function payload(array $data): array
    {
        return [
            'codigo' => $data['codigo'],
            'nome' => $data['nome'],
            'descricao' => $data['descricao'],
            'origem' => $data['origem'],
            'entidade_tipo' => $data['entidade_tipo'],
            'tipo_pontuacao' => $data['tipo_pontuacao'],
            'pontos' => $data['pontos'],
            'percentual_valor' => $data['percentual_valor'],
            'validade_dias' => $data['validade_dias'],
            'automatico' => $data['automatico'],
            'ativo' => $data['ativo'],
        ];
    }
}
