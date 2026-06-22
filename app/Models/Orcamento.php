<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class Orcamento
{
    public static function allWithScope(?int $vendedorId = null, array $filters = []): array
    {
        $sql = self::baseSelect() . ' WHERE o.deletado_em IS NULL';
        $params = [];

        if ($vendedorId !== null) {
            $sql .= ' AND o.vendedor_id = :vendedor_id';
            $params['vendedor_id'] = $vendedorId;
        }

        if (($filters['q'] ?? '') !== '') {
            $sql .= ' AND (o.numero LIKE :search OR o.titulo LIKE :search OR c.nome LIKE :search OR n.titulo LIKE :search)';
            $params['search'] = '%' . $filters['q'] . '%';
        }

        if (($filters['status'] ?? '') !== '') {
            $sql .= ' AND o.status = :status';
            $params['status'] = $filters['status'];
        }

        if (array_key_exists('ativo', $filters) && $filters['ativo'] !== '') {
            $sql .= ' AND o.ativo = :ativo';
            $params['ativo'] = (int) $filters['ativo'];
        }

        $sql .= ' ORDER BY o.data_orcamento DESC, o.id DESC';

        $statement = Database::connection()->prepare($sql);
        $statement->execute($params);

        return $statement->fetchAll();
    }

    public static function byNegociacao(int $negociacaoId): array
    {
        $statement = Database::connection()->prepare(
            self::baseSelect() . ' WHERE o.negociacao_id = :negociacao_id
                AND o.deletado_em IS NULL
             ORDER BY o.data_orcamento DESC, o.id DESC'
        );
        $statement->execute(['negociacao_id' => $negociacaoId]);

        return $statement->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $statement = Database::connection()->prepare(
            self::baseSelect() . ' WHERE o.id = :id AND o.deletado_em IS NULL LIMIT 1'
        );
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();

        return $row ?: null;
    }

    public static function create(array $data): int
    {
        $statement = Database::connection()->prepare(
            'INSERT INTO orcamentos
                (numero, vendedor_id, cliente_id, arquiteto_id, escritorio_id, negociacao_id, status,
                 data_orcamento, valido_ate, titulo, observacoes, condicoes_pagamento, prazo_entrega,
                 frete_tipo, frete_valor, desconto_tipo, desconto_valor, subtotal, desconto_total, total,
                 criado_por, atualizado_por, ativo)
             VALUES
                (:numero, :vendedor_id, :cliente_id, :arquiteto_id, :escritorio_id, :negociacao_id, :status,
                 :data_orcamento, :valido_ate, :titulo, :observacoes, :condicoes_pagamento, :prazo_entrega,
                 :frete_tipo, :frete_valor, :desconto_tipo, :desconto_valor, :subtotal, :desconto_total, :total,
                 :criado_por, :atualizado_por, :ativo)'
        );
        $statement->execute(self::payload($data));

        return (int) Database::connection()->lastInsertId();
    }

    public static function update(int $id, array $data): void
    {
        $payload = self::payload($data);
        unset($payload['numero'], $payload['criado_por']);
        $payload['id'] = $id;

        $statement = Database::connection()->prepare(
            'UPDATE orcamentos
             SET vendedor_id = :vendedor_id,
                 cliente_id = :cliente_id,
                 arquiteto_id = :arquiteto_id,
                 escritorio_id = :escritorio_id,
                 negociacao_id = :negociacao_id,
                 status = :status,
                 data_orcamento = :data_orcamento,
                 valido_ate = :valido_ate,
                 titulo = :titulo,
                 observacoes = :observacoes,
                 condicoes_pagamento = :condicoes_pagamento,
                 prazo_entrega = :prazo_entrega,
                 frete_tipo = :frete_tipo,
                 frete_valor = :frete_valor,
                 desconto_tipo = :desconto_tipo,
                 desconto_valor = :desconto_valor,
                 subtotal = :subtotal,
                 desconto_total = :desconto_total,
                 total = :total,
                 atualizado_por = :atualizado_por,
                 ativo = :ativo
             WHERE id = :id AND deletado_em IS NULL'
        );
        $statement->execute($payload);
    }

    public static function updateTotals(int $id, array $totals, int $userId): void
    {
        $statement = Database::connection()->prepare(
            'UPDATE orcamentos
             SET subtotal = :subtotal,
                 desconto_total = :desconto_total,
                 total = :total,
                 atualizado_por = :atualizado_por
             WHERE id = :id AND deletado_em IS NULL'
        );
        $statement->execute([
            'id' => $id,
            'subtotal' => $totals['subtotal'],
            'desconto_total' => $totals['desconto_total'],
            'total' => $totals['total'],
            'atualizado_por' => $userId,
        ]);
    }

    public static function setStatus(int $id, string $status, int $userId, ?string $motivoRecusa = null): void
    {
        $columns = [
            'status = :status',
            'atualizado_por = :atualizado_por',
        ];
        $params = [
            'id' => $id,
            'status' => $status,
            'atualizado_por' => $userId,
        ];

        if ($status === 'enviado') {
            $columns[] = 'enviado_em = NOW()';
        } elseif ($status === 'aprovado') {
            $columns[] = 'aprovado_em = NOW()';
        } elseif ($status === 'recusado') {
            $columns[] = 'recusado_em = NOW()';
            $columns[] = 'motivo_recusa = :motivo_recusa';
            $params['motivo_recusa'] = $motivoRecusa;
        } elseif ($status === 'cancelado') {
            $columns[] = 'cancelado_em = NOW()';
        }

        $statement = Database::connection()->prepare(
            'UPDATE orcamentos SET ' . implode(', ', $columns) . ' WHERE id = :id AND deletado_em IS NULL'
        );
        $statement->execute($params);
    }

    public static function nextNumber(): string
    {
        $year = date('Y');
        $statement = Database::connection()->prepare(
            'SELECT numero
             FROM orcamentos
             WHERE numero LIKE :prefix
             ORDER BY numero DESC
             LIMIT 1'
        );
        $statement->execute(['prefix' => 'ORC-' . $year . '-%']);
        $last = (string) ($statement->fetchColumn() ?: '');
        $sequence = 1;

        if (preg_match('/^ORC-' . preg_quote($year, '/') . '-(\d+)$/', $last, $matches)) {
            $sequence = (int) $matches[1] + 1;
        }

        do {
            $number = sprintf('ORC-%s-%06d', $year, $sequence++);
        } while (self::numberExists($number));

        return $number;
    }

    public static function numberExists(string $numero): bool
    {
        $statement = Database::connection()->prepare(
            'SELECT id FROM orcamentos WHERE numero = :numero LIMIT 1'
        );
        $statement->execute(['numero' => $numero]);

        return (bool) $statement->fetch();
    }

    public static function stats(?int $vendedorId = null): array
    {
        $sql = "SELECT
                    SUM(CASE WHEN status = 'rascunho' AND ativo = 1 THEN 1 ELSE 0 END) AS rascunhos,
                    SUM(CASE WHEN status = 'enviado' AND ativo = 1 THEN 1 ELSE 0 END) AS enviados,
                    SUM(CASE WHEN status = 'aprovado' AND ativo = 1 THEN 1 ELSE 0 END) AS aprovados,
                    SUM(CASE WHEN status = 'recusado' AND ativo = 1 THEN 1 ELSE 0 END) AS recusados,
                    COALESCE(SUM(CASE WHEN status = 'enviado' AND ativo = 1 THEN total ELSE 0 END), 0) AS valor_enviado,
                    COALESCE(SUM(CASE
                        WHEN status = 'aprovado'
                            AND ativo = 1
                            AND aprovado_em >= DATE_FORMAT(CURRENT_DATE, '%Y-%m-01')
                        THEN total ELSE 0 END), 0) AS valor_aprovado_mes
                FROM orcamentos
                WHERE deletado_em IS NULL";
        $params = [];

        if ($vendedorId !== null) {
            $sql .= ' AND vendedor_id = :vendedor_id';
            $params['vendedor_id'] = $vendedorId;
        }

        $statement = Database::connection()->prepare($sql);
        $statement->execute($params);
        $row = $statement->fetch() ?: [];

        return [
            'rascunhos' => (int) ($row['rascunhos'] ?? 0),
            'enviados' => (int) ($row['enviados'] ?? 0),
            'aprovados' => (int) ($row['aprovados'] ?? 0),
            'recusados' => (int) ($row['recusados'] ?? 0),
            'valor_enviado' => (float) ($row['valor_enviado'] ?? 0),
            'valor_aprovado_mes' => (float) ($row['valor_aprovado_mes'] ?? 0),
        ];
    }

    private static function baseSelect(): string
    {
        return 'SELECT o.*,
                       v.nome AS vendedor_nome,
                       c.nome AS cliente_nome,
                       ar.nome AS arquiteto_nome,
                       e.nome AS escritorio_nome,
                       n.titulo AS negociacao_titulo
                FROM orcamentos o
                INNER JOIN vendedores v ON v.id = o.vendedor_id
                INNER JOIN clientes c ON c.id = o.cliente_id
                LEFT JOIN arquitetos ar ON ar.id = o.arquiteto_id
                LEFT JOIN escritorios e ON e.id = o.escritorio_id
                LEFT JOIN negociacoes n ON n.id = o.negociacao_id';
    }

    private static function payload(array $data): array
    {
        return [
            'numero' => $data['numero'],
            'vendedor_id' => $data['vendedor_id'],
            'cliente_id' => $data['cliente_id'],
            'arquiteto_id' => $data['arquiteto_id'],
            'escritorio_id' => $data['escritorio_id'],
            'negociacao_id' => $data['negociacao_id'],
            'status' => $data['status'],
            'data_orcamento' => $data['data_orcamento'],
            'valido_ate' => $data['valido_ate'],
            'titulo' => $data['titulo'],
            'observacoes' => $data['observacoes'],
            'condicoes_pagamento' => $data['condicoes_pagamento'],
            'prazo_entrega' => $data['prazo_entrega'],
            'frete_tipo' => $data['frete_tipo'],
            'frete_valor' => $data['frete_valor'],
            'desconto_tipo' => $data['desconto_tipo'],
            'desconto_valor' => $data['desconto_valor'],
            'subtotal' => $data['subtotal'],
            'desconto_total' => $data['desconto_total'],
            'total' => $data['total'],
            'criado_por' => $data['criado_por'],
            'atualizado_por' => $data['atualizado_por'],
            'ativo' => $data['ativo'],
        ];
    }
}
