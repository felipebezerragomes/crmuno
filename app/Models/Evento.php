<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class Evento
{
    public static function allWithScope(?int $vendedorId = null, array $filters = []): array
    {
        $sql = self::baseSelect() . ' WHERE ev.deletado_em IS NULL';
        $params = [];

        if ($vendedorId !== null) {
            $sql .= ' AND ev.vendedor_id = :vendedor_id';
            $params['vendedor_id'] = $vendedorId;
        }

        if (($filters['q'] ?? '') !== '') {
            $sql .= ' AND (ev.nome LIKE :search OR ev.local LIKE :search OR ev.cidade LIKE :search OR v.nome LIKE :search)';
            $params['search'] = '%' . $filters['q'] . '%';
        }

        if (($filters['status'] ?? '') !== '') {
            $sql .= ' AND ev.status = :status';
            $params['status'] = $filters['status'];
        }

        if (($filters['categoria'] ?? '') !== '') {
            $sql .= ' AND (ev.categoria = :categoria OR ev.categoria_html = :categoria)';
            $params['categoria'] = $filters['categoria'];
        }

        if (array_key_exists('ativo', $filters) && $filters['ativo'] !== '') {
            $sql .= ' AND ev.ativo = :ativo';
            $params['ativo'] = (int) $filters['ativo'];
        }

        $sql .= " ORDER BY FIELD(ev.status, 'agendado', 'rascunho', 'realizado', 'cancelado'), ev.data_inicio DESC, ev.id DESC";
        $statement = Database::connection()->prepare($sql);
        $statement->execute($params);

        return $statement->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $statement = Database::connection()->prepare(
            self::baseSelect() . ' WHERE ev.id = :id AND ev.deletado_em IS NULL LIMIT 1'
        );
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();

        return $row ?: null;
    }

    public static function create(array $data): int
    {
        $statement = Database::connection()->prepare(
            'INSERT INTO eventos
                (vendedor_id, nome, descricao, categoria, categoria_html, camada, tipo_evento, status, data_inicio, data_fim,
                 local, endereco, cidade, uf, publico_alvo, objetivo, capacidade, observacoes,
                 custo_previsto, custo_realizado, criado_por, atualizado_por, ativo)
             VALUES
                (:vendedor_id, :nome, :descricao, :categoria, :categoria_html, :camada, :tipo_evento, :status, :data_inicio, :data_fim,
                 :local, :endereco, :cidade, :uf, :publico_alvo, :objetivo, :capacidade, :observacoes,
                 :custo_previsto, :custo_realizado, :criado_por, :atualizado_por, :ativo)'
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
            'UPDATE eventos
             SET vendedor_id = :vendedor_id,
                 nome = :nome,
                 descricao = :descricao,
                 categoria = :categoria,
                 categoria_html = :categoria_html,
                 camada = :camada,
                 tipo_evento = :tipo_evento,
                 status = :status,
                 data_inicio = :data_inicio,
                 data_fim = :data_fim,
                 local = :local,
                 endereco = :endereco,
                 cidade = :cidade,
                 uf = :uf,
                 publico_alvo = :publico_alvo,
                 objetivo = :objetivo,
                 capacidade = :capacidade,
                 observacoes = :observacoes,
                 custo_previsto = :custo_previsto,
                 custo_realizado = :custo_realizado,
                 atualizado_por = :atualizado_por,
                 ativo = :ativo
             WHERE id = :id AND deletado_em IS NULL'
        );
        $statement->execute($payload);
    }

    public static function setStatus(int $id, string $status, int $userId): void
    {
        $statement = Database::connection()->prepare(
            'UPDATE eventos SET status = :status, atualizado_por = :atualizado_por
             WHERE id = :id AND deletado_em IS NULL'
        );
        $statement->execute(['id' => $id, 'status' => $status, 'atualizado_por' => $userId]);
    }

    public static function setActive(int $id, bool $active, int $userId): void
    {
        $statement = Database::connection()->prepare(
            'UPDATE eventos SET ativo = :ativo, atualizado_por = :atualizado_por
             WHERE id = :id AND deletado_em IS NULL'
        );
        $statement->execute(['id' => $id, 'ativo' => $active ? 1 : 0, 'atualizado_por' => $userId]);
    }

    public static function updateCosts(int $id, float $previsto, float $realizado, int $userId): void
    {
        $statement = Database::connection()->prepare(
            'UPDATE eventos
             SET custo_previsto = :custo_previsto,
                 custo_realizado = :custo_realizado,
                 atualizado_por = :atualizado_por
             WHERE id = :id AND deletado_em IS NULL'
        );
        $statement->execute([
            'id' => $id,
            'custo_previsto' => number_format($previsto, 2, '.', ''),
            'custo_realizado' => number_format($realizado, 2, '.', ''),
            'atualizado_por' => $userId,
        ]);
    }

    public static function stats(?int $vendedorId = null): array
    {
        $eventSql = "SELECT
                        SUM(CASE WHEN status = 'agendado' AND ativo = 1 THEN 1 ELSE 0 END) AS agendados,
                        SUM(CASE WHEN status = 'realizado' AND ativo = 1 THEN 1 ELSE 0 END) AS realizados,
                        SUM(CASE WHEN status = 'cancelado' AND ativo = 1 THEN 1 ELSE 0 END) AS cancelados,
                        COALESCE(SUM(CASE WHEN status IN ('rascunho', 'agendado') AND ativo = 1 THEN custo_previsto ELSE 0 END), 0) AS custo_previsto_abertos,
                        COALESCE(SUM(CASE WHEN status = 'realizado' AND ativo = 1 THEN custo_realizado ELSE 0 END), 0) AS custo_realizado_realizados
                     FROM eventos WHERE deletado_em IS NULL";
        $params = [];
        if ($vendedorId !== null) {
            $eventSql .= ' AND vendedor_id = :vendedor_id';
            $params['vendedor_id'] = $vendedorId;
        }
        $statement = Database::connection()->prepare($eventSql);
        $statement->execute($params);
        $event = $statement->fetch() ?: [];

        $inviteSql = "SELECT
                          SUM(CASE WHEN status_convite IN ('pendente', 'convidado') AND ativo = 1 THEN 1 ELSE 0 END) AS pendentes,
                          SUM(CASE WHEN status_convite = 'confirmado' AND ativo = 1 THEN 1 ELSE 0 END) AS confirmados,
                          SUM(CASE WHEN presenca = 'presente' AND ativo = 1 THEN 1 ELSE 0 END) AS presentes
                      FROM evento_convites WHERE deletado_em IS NULL";
        $inviteParams = [];
        if ($vendedorId !== null) {
            $inviteSql .= ' AND vendedor_id = :vendedor_id';
            $inviteParams['vendedor_id'] = $vendedorId;
        }
        $statement = Database::connection()->prepare($inviteSql);
        $statement->execute($inviteParams);
        $invite = $statement->fetch() ?: [];

        return [
            'agendados' => (int) ($event['agendados'] ?? 0),
            'realizados' => (int) ($event['realizados'] ?? 0),
            'cancelados' => (int) ($event['cancelados'] ?? 0),
            'convites_pendentes' => (int) ($invite['pendentes'] ?? 0),
            'convites_confirmados' => (int) ($invite['confirmados'] ?? 0),
            'presencas_confirmadas' => (int) ($invite['presentes'] ?? 0),
            'custo_previsto_abertos' => (float) ($event['custo_previsto_abertos'] ?? 0),
            'custo_realizado_realizados' => (float) ($event['custo_realizado_realizados'] ?? 0),
        ];
    }

    private static function baseSelect(): string
    {
        return "SELECT ev.*,
                       v.nome AS vendedor_nome,
                       (SELECT COUNT(*) FROM evento_convites ec WHERE ec.evento_id = ev.id AND ec.ativo = 1 AND ec.deletado_em IS NULL) AS convites_total,
                       (SELECT COUNT(*) FROM evento_convites ec WHERE ec.evento_id = ev.id AND ec.status_convite = 'confirmado' AND ec.ativo = 1 AND ec.deletado_em IS NULL) AS confirmados_total,
                       (SELECT COUNT(*) FROM evento_convites ec WHERE ec.evento_id = ev.id AND ec.presenca = 'presente' AND ec.ativo = 1 AND ec.deletado_em IS NULL) AS presentes_total
                FROM eventos ev
                INNER JOIN vendedores v ON v.id = ev.vendedor_id";
    }

    private static function payload(array $data): array
    {
        return [
            'vendedor_id' => $data['vendedor_id'],
            'nome' => $data['nome'],
            'descricao' => $data['descricao'],
            'categoria' => $data['categoria'],
            'categoria_html' => $data['categoria_html'],
            'camada' => $data['camada'],
            'tipo_evento' => $data['tipo_evento'],
            'status' => $data['status'],
            'data_inicio' => $data['data_inicio'],
            'data_fim' => $data['data_fim'],
            'local' => $data['local'],
            'endereco' => $data['endereco'],
            'cidade' => $data['cidade'],
            'uf' => $data['uf'],
            'publico_alvo' => $data['publico_alvo'],
            'objetivo' => $data['objetivo'],
            'capacidade' => $data['capacidade'],
            'observacoes' => $data['observacoes'],
            'custo_previsto' => $data['custo_previsto'],
            'custo_realizado' => $data['custo_realizado'],
            'criado_por' => $data['criado_por'],
            'atualizado_por' => $data['atualizado_por'],
            'ativo' => $data['ativo'],
        ];
    }
}
