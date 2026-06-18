<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class TentativaReuniao
{
    public static function allWithScope(?int $vendedorId = null, array $filters = []): array
    {
        $sql = self::baseSelect() . ' WHERE t.deletado_em IS NULL';
        $params = [];

        if ($vendedorId !== null) {
            $sql .= ' AND t.vendedor_id = :vendedor_id';
            $params['vendedor_id'] = $vendedorId;
        }

        if (($filters['q'] ?? '') !== '') {
            $sql .= ' AND (t.objetivo LIKE :search OR c.nome LIKE :search OR n.titulo LIKE :search)';
            $params['search'] = '%' . $filters['q'] . '%';
        }

        if (array_key_exists('ativo', $filters) && $filters['ativo'] !== '') {
            $sql .= ' AND t.ativo = :ativo';
            $params['ativo'] = (int) $filters['ativo'];
        }

        $sql .= ' ORDER BY t.data_tentativa DESC, t.id DESC';

        $statement = Database::connection()->prepare($sql);
        $statement->execute($params);

        return $statement->fetchAll();
    }

    public static function byNegociacao(int $negociacaoId): array
    {
        $statement = Database::connection()->prepare(
            self::baseSelect() . ' WHERE t.negociacao_id = :negociacao_id
                AND t.deletado_em IS NULL
             ORDER BY t.data_tentativa DESC, t.id DESC'
        );
        $statement->execute(['negociacao_id' => $negociacaoId]);

        return $statement->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $statement = Database::connection()->prepare(
            self::baseSelect() . ' WHERE t.id = :id AND t.deletado_em IS NULL LIMIT 1'
        );
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();

        return $row ?: null;
    }

    public static function create(array $data): int
    {
        $statement = Database::connection()->prepare(
            'INSERT INTO tentativas_reuniao
                (vendedor_id, usuario_id, negociacao_id, cliente_id, arquiteto_id, escritorio_id,
                 entidade_tipo, entidade_id, meio, objetivo, data_tentativa, resposta, observacoes,
                 gerou_reuniao, reuniao_id, criado_por, atualizado_por, ativo)
             VALUES
                (:vendedor_id, :usuario_id, :negociacao_id, :cliente_id, :arquiteto_id, :escritorio_id,
                 :entidade_tipo, :entidade_id, :meio, :objetivo, :data_tentativa, :resposta, :observacoes,
                 :gerou_reuniao, :reuniao_id, :criado_por, :atualizado_por, :ativo)'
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
            'UPDATE tentativas_reuniao
             SET vendedor_id = :vendedor_id,
                 usuario_id = :usuario_id,
                 negociacao_id = :negociacao_id,
                 cliente_id = :cliente_id,
                 arquiteto_id = :arquiteto_id,
                 escritorio_id = :escritorio_id,
                 entidade_tipo = :entidade_tipo,
                 entidade_id = :entidade_id,
                 meio = :meio,
                 objetivo = :objetivo,
                 data_tentativa = :data_tentativa,
                 resposta = :resposta,
                 observacoes = :observacoes,
                 gerou_reuniao = :gerou_reuniao,
                 reuniao_id = :reuniao_id,
                 atualizado_por = :atualizado_por,
                 ativo = :ativo
             WHERE id = :id AND deletado_em IS NULL'
        );
        $statement->execute($payload);
    }

    public static function setActive(int $id, bool $active, int $userId): void
    {
        $statement = Database::connection()->prepare(
            'UPDATE tentativas_reuniao
             SET ativo = :ativo, atualizado_por = :atualizado_por
             WHERE id = :id AND deletado_em IS NULL'
        );
        $statement->execute([
            'id' => $id,
            'ativo' => $active ? 1 : 0,
            'atualizado_por' => $userId,
        ]);
    }

    public static function countLastSevenDays(?int $vendedorId = null): int
    {
        $sql = 'SELECT COUNT(*)
                FROM tentativas_reuniao
                WHERE ativo = 1
                    AND deletado_em IS NULL
                    AND data_tentativa >= DATE_SUB(NOW(), INTERVAL 7 DAY)';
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
        return 'SELECT t.*,
                       v.nome AS vendedor_nome,
                       n.titulo AS negociacao_titulo,
                       c.nome AS cliente_nome,
                       ar.nome AS arquiteto_nome,
                       e.nome AS escritorio_nome,
                       u.nome AS usuario_nome
                FROM tentativas_reuniao t
                INNER JOIN vendedores v ON v.id = t.vendedor_id
                LEFT JOIN negociacoes n ON n.id = t.negociacao_id
                LEFT JOIN clientes c ON c.id = t.cliente_id
                LEFT JOIN arquitetos ar ON ar.id = t.arquiteto_id
                LEFT JOIN escritorios e ON e.id = t.escritorio_id
                LEFT JOIN usuarios u ON u.id = t.usuario_id';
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
            'meio' => $data['meio'],
            'objetivo' => $data['objetivo'],
            'data_tentativa' => $data['data_tentativa'],
            'resposta' => $data['resposta'],
            'observacoes' => $data['observacoes'],
            'gerou_reuniao' => $data['gerou_reuniao'],
            'reuniao_id' => $data['reuniao_id'],
            'criado_por' => $data['criado_por'],
            'atualizado_por' => $data['atualizado_por'],
            'ativo' => $data['ativo'],
        ];
    }
}
