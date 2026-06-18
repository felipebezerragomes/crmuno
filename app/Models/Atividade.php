<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class Atividade
{
    public static function allWithScope(?int $vendedorId = null, array $filters = []): array
    {
        $sql = self::baseSelect() . ' WHERE a.deletado_em IS NULL';
        $params = [];

        if ($vendedorId !== null) {
            $sql .= ' AND a.vendedor_id = :vendedor_id';
            $params['vendedor_id'] = $vendedorId;
        }

        if (($filters['q'] ?? '') !== '') {
            $sql .= ' AND (a.titulo LIKE :search OR c.nome LIKE :search OR n.titulo LIKE :search)';
            $params['search'] = '%' . $filters['q'] . '%';
        }

        if (($filters['status'] ?? '') !== '') {
            $sql .= ' AND a.status = :status';
            $params['status'] = $filters['status'];
        }

        if (array_key_exists('ativo', $filters) && $filters['ativo'] !== '') {
            $sql .= ' AND a.ativo = :ativo';
            $params['ativo'] = (int) $filters['ativo'];
        }

        $sql .= " ORDER BY FIELD(a.status, 'pendente', 'realizada', 'cancelada'), a.data_prevista IS NULL, a.data_prevista, a.id DESC";

        $statement = Database::connection()->prepare($sql);
        $statement->execute($params);

        return $statement->fetchAll();
    }

    public static function byNegociacao(int $negociacaoId): array
    {
        $statement = Database::connection()->prepare(
            self::baseSelect() . " WHERE a.negociacao_id = :negociacao_id
                AND a.deletado_em IS NULL
             ORDER BY FIELD(a.status, 'pendente', 'realizada', 'cancelada'), a.data_prevista IS NULL, a.data_prevista, a.id DESC"
        );
        $statement->execute(['negociacao_id' => $negociacaoId]);

        return $statement->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $statement = Database::connection()->prepare(
            self::baseSelect() . ' WHERE a.id = :id AND a.deletado_em IS NULL LIMIT 1'
        );
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();

        return $row ?: null;
    }

    public static function create(array $data): int
    {
        $statement = Database::connection()->prepare(
            'INSERT INTO atividades
                (vendedor_id, usuario_id, negociacao_id, cliente_id, arquiteto_id, escritorio_id,
                 entidade_tipo, entidade_id, tipo, titulo, descricao, prioridade, status, data_prevista,
                 data_realizada, criado_por, atualizado_por, ativo)
             VALUES
                (:vendedor_id, :usuario_id, :negociacao_id, :cliente_id, :arquiteto_id, :escritorio_id,
                 :entidade_tipo, :entidade_id, :tipo, :titulo, :descricao, :prioridade, :status, :data_prevista,
                 :data_realizada, :criado_por, :atualizado_por, :ativo)'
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
            'UPDATE atividades
             SET vendedor_id = :vendedor_id,
                 usuario_id = :usuario_id,
                 negociacao_id = :negociacao_id,
                 cliente_id = :cliente_id,
                 arquiteto_id = :arquiteto_id,
                 escritorio_id = :escritorio_id,
                 entidade_tipo = :entidade_tipo,
                 entidade_id = :entidade_id,
                 tipo = :tipo,
                 titulo = :titulo,
                 descricao = :descricao,
                 prioridade = :prioridade,
                 status = :status,
                 data_prevista = :data_prevista,
                 data_realizada = :data_realizada,
                 atualizado_por = :atualizado_por,
                 ativo = :ativo
             WHERE id = :id AND deletado_em IS NULL'
        );
        $statement->execute($payload);
    }

    public static function markStatus(int $id, string $status, ?string $dataRealizada, int $userId): void
    {
        $statement = Database::connection()->prepare(
            'UPDATE atividades
             SET status = :status,
                 data_realizada = :data_realizada,
                 atualizado_por = :atualizado_por
             WHERE id = :id AND deletado_em IS NULL'
        );
        $statement->execute([
            'id' => $id,
            'status' => $status,
            'data_realizada' => $dataRealizada,
            'atualizado_por' => $userId,
        ]);
    }

    public static function setActive(int $id, bool $active, int $userId): void
    {
        $statement = Database::connection()->prepare(
            'UPDATE atividades
             SET ativo = :ativo, atualizado_por = :atualizado_por
             WHERE id = :id AND deletado_em IS NULL'
        );
        $statement->execute([
            'id' => $id,
            'ativo' => $active ? 1 : 0,
            'atualizado_por' => $userId,
        ]);
    }

    public static function stats(?int $vendedorId = null): array
    {
        $sql = "SELECT
                    SUM(CASE WHEN status = 'pendente' AND ativo = 1 THEN 1 ELSE 0 END) AS pendentes,
                    SUM(CASE WHEN status = 'pendente' AND ativo = 1 AND data_prevista < NOW() THEN 1 ELSE 0 END) AS vencidas
                FROM atividades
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
            'pendentes' => (int) ($row['pendentes'] ?? 0),
            'vencidas' => (int) ($row['vencidas'] ?? 0),
        ];
    }

    private static function baseSelect(): string
    {
        return 'SELECT a.*,
                       v.nome AS vendedor_nome,
                       n.titulo AS negociacao_titulo,
                       c.nome AS cliente_nome,
                       ar.nome AS arquiteto_nome,
                       e.nome AS escritorio_nome,
                       u.nome AS usuario_nome
                FROM atividades a
                INNER JOIN vendedores v ON v.id = a.vendedor_id
                LEFT JOIN negociacoes n ON n.id = a.negociacao_id
                LEFT JOIN clientes c ON c.id = a.cliente_id
                LEFT JOIN arquitetos ar ON ar.id = a.arquiteto_id
                LEFT JOIN escritorios e ON e.id = a.escritorio_id
                LEFT JOIN usuarios u ON u.id = a.usuario_id';
    }

    private static function payload(array $data): array
    {
        return [
            'vendedor_id' => $data['vendedor_id'],
            'usuario_id' => $data['usuario_id'],
            'negociacao_id' => $data['negociacao_id'],
            'cliente_id' => $data['cliente_id'],
            'arquiteto_id' => $data['arquiteto_id'],
            'escritorio_id' => $data['escritorio_id'],
            'entidade_tipo' => $data['entidade_tipo'],
            'entidade_id' => $data['entidade_id'],
            'tipo' => $data['tipo'],
            'titulo' => $data['titulo'],
            'descricao' => $data['descricao'],
            'prioridade' => $data['prioridade'],
            'status' => $data['status'],
            'data_prevista' => $data['data_prevista'],
            'data_realizada' => $data['data_realizada'],
            'criado_por' => $data['criado_por'],
            'atualizado_por' => $data['atualizado_por'],
            'ativo' => $data['ativo'],
        ];
    }
}
