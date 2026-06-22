<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class CirculoResumo
{
    public static function find(string $entityType, int $entityId): ?array
    {
        $statement = Database::connection()->prepare(
            self::baseSelect() . ' WHERE cr.entidade_tipo = :entidade_tipo AND cr.entidade_id = :entidade_id LIMIT 1'
        );
        $statement->execute(['entidade_tipo' => $entityType, 'entidade_id' => $entityId]);
        $row = $statement->fetch();

        return $row ?: null;
    }

    public static function upsert(array $data): void
    {
        $statement = Database::connection()->prepare(
            'INSERT INTO circulo_resumos
                (vendedor_id, entidade_tipo, entidade_id, pontos_total, pontos_validos, pontos_expirados,
                 pontos_estornados, pontos_debitos, categoria_id, ultimo_lancamento_em)
             VALUES
                (:vendedor_id, :entidade_tipo, :entidade_id, :pontos_total, :pontos_validos, :pontos_expirados,
                 :pontos_estornados, :pontos_debitos, :categoria_id, :ultimo_lancamento_em)
             ON DUPLICATE KEY UPDATE
                vendedor_id = VALUES(vendedor_id), pontos_total = VALUES(pontos_total),
                pontos_validos = VALUES(pontos_validos), pontos_expirados = VALUES(pontos_expirados),
                pontos_estornados = VALUES(pontos_estornados), pontos_debitos = VALUES(pontos_debitos),
                categoria_id = VALUES(categoria_id), ultimo_lancamento_em = VALUES(ultimo_lancamento_em)'
        );
        $statement->execute($data);
    }

    public static function ranking(string $entityType, ?int $vendedorId = null, int $limit = 200): array
    {
        $sql = self::baseSelect() . ' WHERE cr.entidade_tipo = :entidade_tipo';
        $params = ['entidade_tipo' => $entityType];
        if ($vendedorId !== null) {
            $sql .= ' AND cr.vendedor_id = :vendedor_id';
            $params['vendedor_id'] = $vendedorId;
        }
        $sql .= ' ORDER BY cr.pontos_validos DESC, cr.pontos_total DESC, entidade_nome LIMIT ' . max(1, $limit);
        $statement = Database::connection()->prepare($sql);
        $statement->execute($params);

        return $statement->fetchAll();
    }

    public static function stats(?int $vendedorId = null): array
    {
        $sql = "SELECT
                    COUNT(*) AS participantes,
                    SUM(CASE WHEN entidade_tipo = 'arquiteto' THEN 1 ELSE 0 END) AS arquitetos,
                    SUM(CASE WHEN entidade_tipo = 'escritorio' THEN 1 ELSE 0 END) AS escritorios,
                    COALESCE(SUM(pontos_validos), 0) AS pontos_validos,
                    COALESCE(SUM(pontos_expirados), 0) AS pontos_expirados
                FROM circulo_resumos WHERE pontos_total <> 0 OR pontos_estornados <> 0";
        $params = [];
        if ($vendedorId !== null) {
            $sql .= ' AND vendedor_id = :vendedor_id';
            $params['vendedor_id'] = $vendedorId;
        }
        $statement = Database::connection()->prepare($sql);
        $statement->execute($params);
        $row = $statement->fetch() ?: [];

        return [
            'participantes' => (int) ($row['participantes'] ?? 0),
            'arquitetos' => (int) ($row['arquitetos'] ?? 0),
            'escritorios' => (int) ($row['escritorios'] ?? 0),
            'pontos_validos' => (int) ($row['pontos_validos'] ?? 0),
            'pontos_expirados' => (int) ($row['pontos_expirados'] ?? 0),
        ];
    }

    private static function baseSelect(): string
    {
        return 'SELECT cr.*, cc.nome AS categoria_nome, cc.codigo AS categoria_codigo,
                       v.nome AS vendedor_nome, a.nome AS arquiteto_nome,
                       a.escritorio_id AS arquiteto_escritorio_id, ae.nome AS arquiteto_escritorio_nome,
                       e.nome AS escritorio_nome,
                       CASE WHEN cr.entidade_tipo = \'arquiteto\' THEN a.nome ELSE e.nome END AS entidade_nome
                FROM circulo_resumos cr
                INNER JOIN vendedores v ON v.id = cr.vendedor_id
                LEFT JOIN circulo_categorias cc ON cc.id = cr.categoria_id
                LEFT JOIN arquitetos a ON a.id = cr.entidade_id AND cr.entidade_tipo = \'arquiteto\'
                LEFT JOIN escritorios ae ON ae.id = a.escritorio_id
                LEFT JOIN escritorios e ON e.id = cr.entidade_id AND cr.entidade_tipo = \'escritorio\'';
    }
}
