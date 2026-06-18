<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class Negociacao
{
    public static function allWithScope(?int $vendedorId = null, array $filters = []): array
    {
        $sql = self::baseSelect() . ' WHERE n.deletado_em IS NULL';
        $params = [];

        if ($vendedorId !== null) {
            $sql .= ' AND n.vendedor_id = :vendedor_id';
            $params['vendedor_id'] = $vendedorId;
        }

        if (($filters['q'] ?? '') !== '') {
            $sql .= ' AND (n.titulo LIKE :search OR c.nome LIKE :search)';
            $params['search'] = '%' . $filters['q'] . '%';
        }

        if (($filters['status'] ?? '') !== '') {
            $sql .= ' AND n.status = :status';
            $params['status'] = $filters['status'];
        }

        if (!empty($filters['etapa_id'])) {
            $sql .= ' AND n.etapa_id = :etapa_id';
            $params['etapa_id'] = (int) $filters['etapa_id'];
        }

        if (array_key_exists('ativo', $filters) && $filters['ativo'] !== '') {
            $sql .= ' AND n.ativo = :ativo';
            $params['ativo'] = (int) $filters['ativo'];
        }

        $sql .= " ORDER BY FIELD(n.status, 'aberta', 'ganha', 'perdida'), n.atualizado_em DESC, n.id DESC";

        $statement = Database::connection()->prepare($sql);
        $statement->execute($params);

        return $statement->fetchAll();
    }

    public static function allForFunil(?int $vendedorId = null): array
    {
        $sql = self::baseSelect() . ' WHERE n.deletado_em IS NULL AND n.ativo = 1';
        $params = [];

        if ($vendedorId !== null) {
            $sql .= ' AND n.vendedor_id = :vendedor_id';
            $params['vendedor_id'] = $vendedorId;
        }

        $sql .= ' ORDER BY fe.ordem, n.atualizado_em DESC, n.id DESC';

        $statement = Database::connection()->prepare($sql);
        $statement->execute($params);

        return $statement->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $statement = Database::connection()->prepare(
            self::baseSelect() . ' WHERE n.id = :id AND n.deletado_em IS NULL LIMIT 1'
        );
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();

        return $row ?: null;
    }

    public static function create(array $data): int
    {
        $statement = Database::connection()->prepare(
            'INSERT INTO negociacoes
                (vendedor_id, cliente_id, arquiteto_id, escritorio_id, etapa_id, titulo, descricao,
                 valor_estimado, probabilidade, origem, temperatura, status, resultado, motivo_perda,
                 data_abertura, data_previsao_fechamento, encerrada_em, criado_por, atualizado_por, ativo)
             VALUES
                (:vendedor_id, :cliente_id, :arquiteto_id, :escritorio_id, :etapa_id, :titulo, :descricao,
                 :valor_estimado, :probabilidade, :origem, :temperatura, :status, :resultado, :motivo_perda,
                 :data_abertura, :data_previsao_fechamento, :encerrada_em, :criado_por, :atualizado_por, :ativo)'
        );
        $statement->execute(self::payload($data));

        return (int) Database::connection()->lastInsertId();
    }

    public static function update(int $id, array $data): void
    {
        $payload = self::payload($data);
        $payload['id'] = $id;

        $statement = Database::connection()->prepare(
            'UPDATE negociacoes
             SET vendedor_id = :vendedor_id,
                 cliente_id = :cliente_id,
                 arquiteto_id = :arquiteto_id,
                 escritorio_id = :escritorio_id,
                 etapa_id = :etapa_id,
                 titulo = :titulo,
                 descricao = :descricao,
                 valor_estimado = :valor_estimado,
                 probabilidade = :probabilidade,
                 origem = :origem,
                 temperatura = :temperatura,
                 status = :status,
                 resultado = :resultado,
                 motivo_perda = :motivo_perda,
                 data_abertura = :data_abertura,
                 data_previsao_fechamento = :data_previsao_fechamento,
                 encerrada_em = :encerrada_em,
                 atualizado_por = :atualizado_por,
                 ativo = :ativo
             WHERE id = :id AND deletado_em IS NULL'
        );
        $statement->execute($payload);
    }

    public static function changeStage(int $id, int $etapaId, int $userId): void
    {
        $statement = Database::connection()->prepare(
            'UPDATE negociacoes
             SET etapa_id = :etapa_id, atualizado_por = :atualizado_por
             WHERE id = :id AND deletado_em IS NULL'
        );
        $statement->execute([
            'id' => $id,
            'etapa_id' => $etapaId,
            'atualizado_por' => $userId,
        ]);
    }

    public static function close(int $id, array $data): void
    {
        $statement = Database::connection()->prepare(
            'UPDATE negociacoes
             SET etapa_id = :etapa_id,
                 status = :status,
                 resultado = :resultado,
                 motivo_perda = :motivo_perda,
                 probabilidade = :probabilidade,
                 encerrada_em = NOW(),
                 atualizado_por = :atualizado_por
             WHERE id = :id AND deletado_em IS NULL'
        );
        $statement->execute([
            'id' => $id,
            'etapa_id' => $data['etapa_id'],
            'status' => $data['status'],
            'resultado' => $data['resultado'],
            'motivo_perda' => $data['motivo_perda'],
            'probabilidade' => $data['probabilidade'],
            'atualizado_por' => $data['atualizado_por'],
        ]);
    }

    public static function reopen(int $id, int $etapaId, int $userId): void
    {
        $statement = Database::connection()->prepare(
            "UPDATE negociacoes
             SET etapa_id = :etapa_id,
                 status = 'aberta',
                 resultado = NULL,
                 motivo_perda = NULL,
                 encerrada_em = NULL,
                 atualizado_por = :atualizado_por
             WHERE id = :id AND deletado_em IS NULL"
        );
        $statement->execute([
            'id' => $id,
            'etapa_id' => $etapaId,
            'atualizado_por' => $userId,
        ]);
    }

    public static function setActive(int $id, bool $active, int $userId): void
    {
        $statement = Database::connection()->prepare(
            'UPDATE negociacoes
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
                    SUM(CASE WHEN status = 'aberta' AND ativo = 1 THEN 1 ELSE 0 END) AS abertas,
                    COALESCE(SUM(CASE WHEN status = 'aberta' AND ativo = 1 THEN valor_estimado ELSE 0 END), 0) AS valor_aberto,
                    SUM(CASE WHEN status = 'ganha' THEN 1 ELSE 0 END) AS ganhas,
                    SUM(CASE WHEN status = 'perdida' THEN 1 ELSE 0 END) AS perdidas
                FROM negociacoes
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
            'abertas' => (int) ($row['abertas'] ?? 0),
            'valor_aberto' => (float) ($row['valor_aberto'] ?? 0),
            'ganhas' => (int) ($row['ganhas'] ?? 0),
            'perdidas' => (int) ($row['perdidas'] ?? 0),
        ];
    }

    private static function baseSelect(): string
    {
        return 'SELECT n.*,
                       v.nome AS vendedor_nome,
                       c.nome AS cliente_nome,
                       a.nome AS arquiteto_nome,
                       e.nome AS escritorio_nome,
                       fe.codigo AS etapa_codigo,
                       fe.nome AS etapa_nome,
                       fe.cor AS etapa_cor
                FROM negociacoes n
                INNER JOIN vendedores v ON v.id = n.vendedor_id
                INNER JOIN clientes c ON c.id = n.cliente_id
                LEFT JOIN arquitetos a ON a.id = n.arquiteto_id
                LEFT JOIN escritorios e ON e.id = n.escritorio_id
                INNER JOIN funil_etapas fe ON fe.id = n.etapa_id';
    }

    private static function payload(array $data): array
    {
        return [
            'vendedor_id' => $data['vendedor_id'],
            'cliente_id' => $data['cliente_id'],
            'arquiteto_id' => $data['arquiteto_id'],
            'escritorio_id' => $data['escritorio_id'],
            'etapa_id' => $data['etapa_id'],
            'titulo' => $data['titulo'],
            'descricao' => $data['descricao'],
            'valor_estimado' => $data['valor_estimado'],
            'probabilidade' => $data['probabilidade'],
            'origem' => $data['origem'],
            'temperatura' => $data['temperatura'],
            'status' => $data['status'],
            'resultado' => $data['resultado'],
            'motivo_perda' => $data['motivo_perda'],
            'data_abertura' => $data['data_abertura'],
            'data_previsao_fechamento' => $data['data_previsao_fechamento'],
            'encerrada_em' => $data['encerrada_em'],
            'criado_por' => $data['criado_por'],
            'atualizado_por' => $data['atualizado_por'],
            'ativo' => $data['ativo'],
        ];
    }
}
