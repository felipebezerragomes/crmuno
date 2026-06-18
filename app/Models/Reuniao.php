<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class Reuniao
{
    public static function allWithScope(?int $vendedorId = null, array $filters = []): array
    {
        $sql = self::baseSelect() . ' WHERE r.deletado_em IS NULL';
        $params = [];

        if ($vendedorId !== null) {
            $sql .= ' AND r.vendedor_id = :vendedor_id';
            $params['vendedor_id'] = $vendedorId;
        }

        if (($filters['q'] ?? '') !== '') {
            $sql .= ' AND (r.titulo LIKE :search OR c.nome LIKE :search OR n.titulo LIKE :search)';
            $params['search'] = '%' . $filters['q'] . '%';
        }

        if (($filters['status'] ?? '') !== '') {
            $sql .= ' AND r.status = :status';
            $params['status'] = $filters['status'];
        }

        if (array_key_exists('ativo', $filters) && $filters['ativo'] !== '') {
            $sql .= ' AND r.ativo = :ativo';
            $params['ativo'] = (int) $filters['ativo'];
        }

        $sql .= " ORDER BY FIELD(r.status, 'agendada', 'remarcada', 'realizada', 'cancelada'), r.data_reuniao DESC, r.id DESC";

        $statement = Database::connection()->prepare($sql);
        $statement->execute($params);

        return $statement->fetchAll();
    }

    public static function byNegociacao(int $negociacaoId): array
    {
        $statement = Database::connection()->prepare(
            self::baseSelect() . " WHERE r.negociacao_id = :negociacao_id
                AND r.deletado_em IS NULL
             ORDER BY FIELD(r.status, 'agendada', 'remarcada', 'realizada', 'cancelada'), r.data_reuniao DESC"
        );
        $statement->execute(['negociacao_id' => $negociacaoId]);

        return $statement->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $statement = Database::connection()->prepare(
            self::baseSelect() . ' WHERE r.id = :id AND r.deletado_em IS NULL LIMIT 1'
        );
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();

        return $row ?: null;
    }

    public static function create(array $data): int
    {
        $statement = Database::connection()->prepare(
            'INSERT INTO reunioes
                (vendedor_id, usuario_id, negociacao_id, cliente_id, arquiteto_id, escritorio_id,
                 titulo, descricao, formato, local, link, data_reuniao, data_fim, status,
                 resumo, proximos_passos, resultado, criado_por, atualizado_por, ativo)
             VALUES
                (:vendedor_id, :usuario_id, :negociacao_id, :cliente_id, :arquiteto_id, :escritorio_id,
                 :titulo, :descricao, :formato, :local, :link, :data_reuniao, :data_fim, :status,
                 :resumo, :proximos_passos, :resultado, :criado_por, :atualizado_por, :ativo)'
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
            'UPDATE reunioes
             SET vendedor_id = :vendedor_id,
                 usuario_id = :usuario_id,
                 negociacao_id = :negociacao_id,
                 cliente_id = :cliente_id,
                 arquiteto_id = :arquiteto_id,
                 escritorio_id = :escritorio_id,
                 titulo = :titulo,
                 descricao = :descricao,
                 formato = :formato,
                 local = :local,
                 link = :link,
                 data_reuniao = :data_reuniao,
                 data_fim = :data_fim,
                 status = :status,
                 resumo = :resumo,
                 proximos_passos = :proximos_passos,
                 resultado = :resultado,
                 atualizado_por = :atualizado_por,
                 ativo = :ativo
             WHERE id = :id AND deletado_em IS NULL'
        );
        $statement->execute($payload);
    }

    public static function markStatus(
        int $id,
        string $status,
        ?string $resumo,
        ?string $proximosPassos,
        ?string $resultado,
        int $userId
    ): void {
        $statement = Database::connection()->prepare(
            'UPDATE reunioes
             SET status = :status,
                 resumo = COALESCE(:resumo, resumo),
                 proximos_passos = COALESCE(:proximos_passos, proximos_passos),
                 resultado = :resultado,
                 atualizado_por = :atualizado_por
             WHERE id = :id AND deletado_em IS NULL'
        );
        $statement->execute([
            'id' => $id,
            'status' => $status,
            'resumo' => $resumo,
            'proximos_passos' => $proximosPassos,
            'resultado' => $resultado ?? 'pendente',
            'atualizado_por' => $userId,
        ]);
    }

    public static function setActive(int $id, bool $active, int $userId): void
    {
        $statement = Database::connection()->prepare(
            'UPDATE reunioes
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
                    SUM(CASE WHEN status IN ('agendada', 'remarcada') AND ativo = 1 THEN 1 ELSE 0 END) AS agendadas,
                    SUM(CASE WHEN status = 'realizada' AND ativo = 1 THEN 1 ELSE 0 END) AS realizadas
                FROM reunioes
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
            'agendadas' => (int) ($row['agendadas'] ?? 0),
            'realizadas' => (int) ($row['realizadas'] ?? 0),
        ];
    }

    private static function baseSelect(): string
    {
        return 'SELECT r.*,
                       v.nome AS vendedor_nome,
                       n.titulo AS negociacao_titulo,
                       c.nome AS cliente_nome,
                       ar.nome AS arquiteto_nome,
                       e.nome AS escritorio_nome,
                       u.nome AS usuario_nome
                FROM reunioes r
                INNER JOIN vendedores v ON v.id = r.vendedor_id
                LEFT JOIN negociacoes n ON n.id = r.negociacao_id
                LEFT JOIN clientes c ON c.id = r.cliente_id
                LEFT JOIN arquitetos ar ON ar.id = r.arquiteto_id
                LEFT JOIN escritorios e ON e.id = r.escritorio_id
                LEFT JOIN usuarios u ON u.id = r.usuario_id';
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
            'titulo' => $data['titulo'],
            'descricao' => $data['descricao'],
            'formato' => $data['formato'],
            'local' => $data['local'],
            'link' => $data['link'],
            'data_reuniao' => $data['data_reuniao'],
            'data_fim' => $data['data_fim'],
            'status' => $data['status'],
            'resumo' => $data['resumo'],
            'proximos_passos' => $data['proximos_passos'],
            'resultado' => $data['resultado'],
            'criado_por' => $data['criado_por'],
            'atualizado_por' => $data['atualizado_por'],
            'ativo' => $data['ativo'],
        ];
    }
}
