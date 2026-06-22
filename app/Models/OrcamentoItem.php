<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class OrcamentoItem
{
    public static function byOrcamento(int $orcamentoId): array
    {
        $statement = Database::connection()->prepare(
            'SELECT oi.*, p.nome AS produto_atual_nome
             FROM orcamento_itens oi
             LEFT JOIN produtos p ON p.id = oi.produto_id
             WHERE oi.orcamento_id = :orcamento_id
                AND oi.deletado_em IS NULL
             ORDER BY oi.ordem, oi.id'
        );
        $statement->execute(['orcamento_id' => $orcamentoId]);

        return $statement->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT * FROM orcamento_itens WHERE id = :id AND deletado_em IS NULL LIMIT 1'
        );
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();

        return $row ?: null;
    }

    public static function findForOrcamento(int $orcamentoId, int $id): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT * FROM orcamento_itens
             WHERE id = :id
                AND orcamento_id = :orcamento_id
                AND deletado_em IS NULL
             LIMIT 1'
        );
        $statement->execute([
            'id' => $id,
            'orcamento_id' => $orcamentoId,
        ]);
        $row = $statement->fetch();

        return $row ?: null;
    }

    public static function create(array $data): int
    {
        $statement = Database::connection()->prepare(
            'INSERT INTO orcamento_itens
                (orcamento_id, produto_id, produto_sku, produto_nome, descricao, unidade, quantidade,
                 m2, valor_unitario, desconto_tipo, desconto_valor, desconto_total, total, ordem)
             VALUES
                (:orcamento_id, :produto_id, :produto_sku, :produto_nome, :descricao, :unidade, :quantidade,
                 :m2, :valor_unitario, :desconto_tipo, :desconto_valor, :desconto_total, :total, :ordem)'
        );
        $statement->execute(self::payload($data));

        return (int) Database::connection()->lastInsertId();
    }

    public static function update(int $id, array $data): void
    {
        $payload = self::payload($data);
        $payload['id'] = $id;

        $statement = Database::connection()->prepare(
            'UPDATE orcamento_itens
             SET produto_id = :produto_id,
                 produto_sku = :produto_sku,
                 produto_nome = :produto_nome,
                 descricao = :descricao,
                 unidade = :unidade,
                 quantidade = :quantidade,
                 m2 = :m2,
                 valor_unitario = :valor_unitario,
                 desconto_tipo = :desconto_tipo,
                 desconto_valor = :desconto_valor,
                 desconto_total = :desconto_total,
                 total = :total,
                 ordem = :ordem
             WHERE id = :id
                AND orcamento_id = :orcamento_id
                AND deletado_em IS NULL'
        );
        $statement->execute($payload);
    }

    public static function softDelete(int $orcamentoId, int $id): void
    {
        $statement = Database::connection()->prepare(
            'UPDATE orcamento_itens
             SET deletado_em = NOW()
             WHERE id = :id
                AND orcamento_id = :orcamento_id
                AND deletado_em IS NULL'
        );
        $statement->execute([
            'id' => $id,
            'orcamento_id' => $orcamentoId,
        ]);
    }

    public static function nextOrder(int $orcamentoId): int
    {
        $statement = Database::connection()->prepare(
            'SELECT COALESCE(MAX(ordem), 0) + 10 FROM orcamento_itens WHERE orcamento_id = :orcamento_id'
        );
        $statement->execute(['orcamento_id' => $orcamentoId]);

        return (int) $statement->fetchColumn();
    }

    public static function sumTotals(int $orcamentoId): float
    {
        $statement = Database::connection()->prepare(
            'SELECT COALESCE(SUM(total), 0)
             FROM orcamento_itens
             WHERE orcamento_id = :orcamento_id
                AND deletado_em IS NULL'
        );
        $statement->execute(['orcamento_id' => $orcamentoId]);

        return (float) $statement->fetchColumn();
    }

    private static function payload(array $data): array
    {
        return [
            'orcamento_id' => $data['orcamento_id'],
            'produto_id' => $data['produto_id'],
            'produto_sku' => $data['produto_sku'],
            'produto_nome' => $data['produto_nome'],
            'descricao' => $data['descricao'],
            'unidade' => $data['unidade'],
            'quantidade' => $data['quantidade'],
            'm2' => $data['m2'],
            'valor_unitario' => $data['valor_unitario'],
            'desconto_tipo' => $data['desconto_tipo'],
            'desconto_valor' => $data['desconto_valor'],
            'desconto_total' => $data['desconto_total'],
            'total' => $data['total'],
            'ordem' => $data['ordem'],
        ];
    }
}
