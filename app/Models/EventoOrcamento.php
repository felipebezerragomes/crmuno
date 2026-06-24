<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class EventoOrcamento
{
    public static function byEvento(int $eventoId): array
    {
        $statement = Database::connection()->prepare(
            self::baseSelect() . ' WHERE eo.evento_id = :evento_id AND eo.deletado_em IS NULL
                ORDER BY eo.ativo DESC, eo.categoria, eo.id'
        );
        $statement->execute(['evento_id' => $eventoId]);

        return $statement->fetchAll();
    }

    public static function findForEvento(int $eventoId, int $id): ?array
    {
        $statement = Database::connection()->prepare(
            self::baseSelect() . ' WHERE eo.id = :id AND eo.evento_id = :evento_id
                AND eo.deletado_em IS NULL LIMIT 1'
        );
        $statement->execute(['id' => $id, 'evento_id' => $eventoId]);
        $row = $statement->fetch();

        return $row ?: null;
    }

    public static function create(array $data): int
    {
        $statement = Database::connection()->prepare(
            'INSERT INTO evento_orcamentos
                (evento_id, vendedor_id, categoria, descricao, fornecedor, valor_previsto,
                 valor_realizado, status, data_prevista, data_realizada, observacoes,
                 criado_por, atualizado_por, ativo)
             VALUES
                (:evento_id, :vendedor_id, :categoria, :descricao, :fornecedor, :valor_previsto,
                 :valor_realizado, :status, :data_prevista, :data_realizada, :observacoes,
                 :criado_por, :atualizado_por, :ativo)'
        );
        $statement->execute(self::payload($data));

        return (int) Database::connection()->lastInsertId();
    }

    public static function update(int $id, array $data): void
    {
        $payload = self::payload($data);
        unset($payload['criado_por']);
        $payload['id'] = $id;
        $statement = Database::connection()->prepare(
            'UPDATE evento_orcamentos
             SET vendedor_id = :vendedor_id,
                 categoria = :categoria,
                 descricao = :descricao,
                 fornecedor = :fornecedor,
                 valor_previsto = :valor_previsto,
                 valor_realizado = :valor_realizado,
                 status = :status,
                 data_prevista = :data_prevista,
                 data_realizada = :data_realizada,
                 observacoes = :observacoes,
                 atualizado_por = :atualizado_por,
                 ativo = :ativo
             WHERE id = :id AND evento_id = :evento_id AND deletado_em IS NULL'
        );
        $statement->execute($payload);
    }

    public static function setStatus(int $eventoId, int $id, string $status, int $userId): void
    {
        $statement = Database::connection()->prepare(
            'UPDATE evento_orcamentos SET status = :status, atualizado_por = :atualizado_por
             WHERE id = :id AND evento_id = :evento_id AND deletado_em IS NULL'
        );
        $statement->execute([
            'id' => $id,
            'evento_id' => $eventoId,
            'status' => $status,
            'atualizado_por' => $userId,
        ]);
    }

    public static function setActive(int $eventoId, int $id, bool $active, int $userId): void
    {
        $statement = Database::connection()->prepare(
            'UPDATE evento_orcamentos SET ativo = :ativo, atualizado_por = :atualizado_por
             WHERE id = :id AND evento_id = :evento_id AND deletado_em IS NULL'
        );
        $statement->execute([
            'id' => $id,
            'evento_id' => $eventoId,
            'ativo' => $active ? 1 : 0,
            'atualizado_por' => $userId,
        ]);
    }

    public static function totals(int $eventoId): array
    {
        $statement = Database::connection()->prepare(
            "SELECT
                COALESCE(SUM(valor_previsto), 0) AS previsto,
                COALESCE(SUM(CASE
                    WHEN status IN ('aprovado', 'realizado')
                    THEN CASE WHEN valor_realizado > 0 THEN valor_realizado ELSE valor_previsto END
                    ELSE 0
                END), 0) AS realizado
             FROM evento_orcamentos
             WHERE evento_id = :evento_id
                AND status <> 'cancelado'
                AND ativo = 1
                AND deletado_em IS NULL"
        );
        $statement->execute(['evento_id' => $eventoId]);
        $row = $statement->fetch() ?: [];

        return [
            'previsto' => (float) ($row['previsto'] ?? 0),
            'realizado' => (float) ($row['realizado'] ?? 0),
        ];
    }

    private static function baseSelect(): string
    {
        return 'SELECT eo.*, ev.nome AS evento_nome, v.nome AS vendedor_nome
                FROM evento_orcamentos eo
                INNER JOIN eventos ev ON ev.id = eo.evento_id
                INNER JOIN vendedores v ON v.id = eo.vendedor_id';
    }

    private static function payload(array $data): array
    {
        return [
            'evento_id' => $data['evento_id'],
            'vendedor_id' => $data['vendedor_id'],
            'categoria' => $data['categoria'],
            'descricao' => $data['descricao'],
            'fornecedor' => $data['fornecedor'],
            'valor_previsto' => $data['valor_previsto'],
            'valor_realizado' => $data['valor_realizado'],
            'status' => $data['status'],
            'data_prevista' => $data['data_prevista'],
            'data_realizada' => $data['data_realizada'],
            'observacoes' => $data['observacoes'],
            'criado_por' => $data['criado_por'],
            'atualizado_por' => $data['atualizado_por'],
            'ativo' => $data['ativo'],
        ];
    }
}
