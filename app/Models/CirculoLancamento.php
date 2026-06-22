<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class CirculoLancamento
{
    public static function allWithScope(?int $vendedorId = null, array $filters = []): array
    {
        $sql = self::baseSelect() . ' WHERE l.deletado_em IS NULL';
        $params = [];
        if ($vendedorId !== null) {
            $sql .= ' AND l.vendedor_id = :vendedor_id';
            $params['vendedor_id'] = $vendedorId;
        }
        if (($filters['entidade_tipo'] ?? '') !== '') {
            $sql .= ' AND l.entidade_tipo = :entidade_tipo';
            $params['entidade_tipo'] = $filters['entidade_tipo'];
        }
        if (($filters['tipo'] ?? '') !== '') {
            $sql .= ' AND l.tipo = :tipo';
            $params['tipo'] = $filters['tipo'];
        }
        if (($filters['q'] ?? '') !== '') {
            $sql .= ' AND (l.descricao LIKE :search OR a.nome LIKE :search OR e.nome LIKE :search)';
            $params['search'] = '%' . $filters['q'] . '%';
        }
        $statement = Database::connection()->prepare($sql . ' ORDER BY l.data_lancamento DESC, l.id DESC LIMIT 500');
        $statement->execute($params);

        return $statement->fetchAll();
    }

    public static function byEntity(string $entityType, int $entityId): array
    {
        $statement = Database::connection()->prepare(
            self::baseSelect() . ' WHERE l.entidade_tipo = :entidade_tipo AND l.entidade_id = :entidade_id
                AND l.deletado_em IS NULL ORDER BY l.data_lancamento DESC, l.id DESC'
        );
        $statement->execute(['entidade_tipo' => $entityType, 'entidade_id' => $entityId]);

        return $statement->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $statement = Database::connection()->prepare(
            self::baseSelect() . ' WHERE l.id = :id AND l.deletado_em IS NULL LIMIT 1'
        );
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();

        return $row ?: null;
    }

    public static function automaticExists(int $ruleId, string $entityType, int $entityId, string $originType, int $originId): bool
    {
        $statement = Database::connection()->prepare(
            "SELECT id FROM circulo_lancamentos
             WHERE regra_id = :regra_id AND entidade_tipo = :entidade_tipo AND entidade_id = :entidade_id
                 AND origem_tipo = :origem_tipo AND origem_id = :origem_id AND tipo = 'credito'
                 AND deletado_em IS NULL LIMIT 1"
        );
        $statement->execute([
            'regra_id' => $ruleId,
            'entidade_tipo' => $entityType,
            'entidade_id' => $entityId,
            'origem_tipo' => $originType,
            'origem_id' => $originId,
        ]);

        return (bool) $statement->fetchColumn();
    }

    public static function create(array $data): int
    {
        $statement = Database::connection()->prepare(
            'INSERT INTO circulo_lancamentos
                (vendedor_id, entidade_tipo, entidade_id, regra_id, tipo, origem, origem_tipo, origem_id,
                 descricao, observacoes, pontos, valor_base, percentual_aplicado, data_lancamento,
                 vence_em, estornado, estornado_por, estornado_em, motivo_estorno, criado_por, ativo)
             VALUES
                (:vendedor_id, :entidade_tipo, :entidade_id, :regra_id, :tipo, :origem, :origem_tipo, :origem_id,
                 :descricao, :observacoes, :pontos, :valor_base, :percentual_aplicado, :data_lancamento,
                 :vence_em, :estornado, :estornado_por, :estornado_em, :motivo_estorno, :criado_por, :ativo)'
        );
        $statement->execute(self::payload($data));

        return (int) Database::connection()->lastInsertId();
    }

    public static function markReversed(int $id, int $userId, string $reason): void
    {
        $statement = Database::connection()->prepare(
            'UPDATE circulo_lancamentos
             SET estornado = 1, estornado_por = :estornado_por, estornado_em = NOW(), motivo_estorno = :motivo
             WHERE id = :id AND estornado = 0 AND deletado_em IS NULL'
        );
        $statement->execute(['id' => $id, 'estornado_por' => $userId, 'motivo' => $reason]);
    }

    public static function summaryForEntity(string $entityType, int $entityId): array
    {
        $statement = Database::connection()->prepare(
            "SELECT
                COALESCE(SUM(CASE WHEN ativo = 1 AND estornado = 0 AND tipo NOT IN ('estorno', 'expiracao') THEN pontos ELSE 0 END), 0) AS pontos_total,
                COALESCE(SUM(CASE WHEN ativo = 1 AND estornado = 0 AND tipo NOT IN ('estorno', 'expiracao')
                    AND data_lancamento <= NOW() AND (vence_em IS NULL OR vence_em >= CURRENT_DATE)
                    THEN pontos ELSE 0 END), 0) AS pontos_validos,
                COALESCE(SUM(CASE WHEN ativo = 1 AND estornado = 0 AND tipo NOT IN ('estorno', 'expiracao')
                    AND vence_em IS NOT NULL AND vence_em < CURRENT_DATE AND pontos > 0
                    THEN pontos ELSE 0 END), 0) AS pontos_expirados,
                COALESCE(SUM(CASE WHEN estornado = 1 THEN ABS(pontos) ELSE 0 END), 0) AS pontos_estornados,
                COALESCE(SUM(CASE WHEN ativo = 1 AND estornado = 0 AND tipo NOT IN ('estorno', 'expiracao') AND pontos < 0
                    THEN ABS(pontos) ELSE 0 END), 0) AS pontos_debitos,
                MAX(data_lancamento) AS ultimo_lancamento_em,
                MAX(vendedor_id) AS vendedor_id
             FROM circulo_lancamentos
             WHERE entidade_tipo = :entidade_tipo AND entidade_id = :entidade_id AND deletado_em IS NULL"
        );
        $statement->execute(['entidade_tipo' => $entityType, 'entidade_id' => $entityId]);

        return $statement->fetch() ?: [];
    }

    public static function participants(): array
    {
        $statement = Database::connection()->query(
            'SELECT entidade_tipo, entidade_id, MAX(vendedor_id) AS vendedor_id
             FROM circulo_lancamentos WHERE deletado_em IS NULL
             GROUP BY entidade_tipo, entidade_id'
        );

        return $statement->fetchAll();
    }

    public static function launchesThisMonth(?int $vendedorId = null): int
    {
        $sql = "SELECT COUNT(*) FROM circulo_lancamentos
                WHERE deletado_em IS NULL AND criado_em >= DATE_FORMAT(CURRENT_DATE, '%Y-%m-01')";
        $params = [];
        if ($vendedorId !== null) {
            $sql .= ' AND vendedor_id = :vendedor_id';
            $params['vendedor_id'] = $vendedorId;
        }
        $statement = Database::connection()->prepare($sql);
        $statement->execute($params);

        return (int) $statement->fetchColumn();
    }

    private static function baseSelect(): string
    {
        return 'SELECT l.*, v.nome AS vendedor_nome, r.nome AS regra_nome, r.codigo AS regra_codigo,
                       a.nome AS arquiteto_nome, e.nome AS escritorio_nome,
                       CASE WHEN l.entidade_tipo = \'arquiteto\' THEN a.nome ELSE e.nome END AS entidade_nome
                FROM circulo_lancamentos l
                INNER JOIN vendedores v ON v.id = l.vendedor_id
                LEFT JOIN circulo_regras r ON r.id = l.regra_id
                LEFT JOIN arquitetos a ON a.id = l.entidade_id AND l.entidade_tipo = \'arquiteto\'
                LEFT JOIN escritorios e ON e.id = l.entidade_id AND l.entidade_tipo = \'escritorio\'';
    }

    private static function payload(array $data): array
    {
        return [
            'vendedor_id' => $data['vendedor_id'],
            'entidade_tipo' => $data['entidade_tipo'],
            'entidade_id' => $data['entidade_id'],
            'regra_id' => $data['regra_id'],
            'tipo' => $data['tipo'],
            'origem' => $data['origem'],
            'origem_tipo' => $data['origem_tipo'],
            'origem_id' => $data['origem_id'],
            'descricao' => $data['descricao'],
            'observacoes' => $data['observacoes'],
            'pontos' => $data['pontos'],
            'valor_base' => $data['valor_base'],
            'percentual_aplicado' => $data['percentual_aplicado'],
            'data_lancamento' => $data['data_lancamento'],
            'vence_em' => $data['vence_em'],
            'estornado' => $data['estornado'] ?? 0,
            'estornado_por' => $data['estornado_por'] ?? null,
            'estornado_em' => $data['estornado_em'] ?? null,
            'motivo_estorno' => $data['motivo_estorno'] ?? null,
            'criado_por' => $data['criado_por'],
            'ativo' => $data['ativo'] ?? 1,
        ];
    }
}
