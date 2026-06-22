<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class EventoConvite
{
    public static function byEvento(int $eventoId): array
    {
        $statement = Database::connection()->prepare(
            self::baseSelect() . ' WHERE ec.evento_id = :evento_id AND ec.deletado_em IS NULL
                ORDER BY ec.ativo DESC, ec.nome_convidado, ec.id'
        );
        $statement->execute(['evento_id' => $eventoId]);

        return $statement->fetchAll();
    }

    public static function findForEvento(int $eventoId, int $id): ?array
    {
        $statement = Database::connection()->prepare(
            self::baseSelect() . ' WHERE ec.id = :id AND ec.evento_id = :evento_id
                AND ec.deletado_em IS NULL LIMIT 1'
        );
        $statement->execute(['id' => $id, 'evento_id' => $eventoId]);
        $row = $statement->fetch();

        return $row ?: null;
    }

    public static function duplicateExists(
        int $eventoId,
        string $tipo,
        int $convidadoId,
        ?int $ignoreId = null
    ): bool {
        $column = match ($tipo) {
            'arquiteto' => 'arquiteto_id',
            'escritorio' => 'escritorio_id',
            'cliente' => 'cliente_id',
            default => null,
        };

        if ($column === null) {
            return false;
        }

        $sql = "SELECT id FROM evento_convites
                WHERE evento_id = :evento_id AND convidado_tipo = :tipo
                    AND {$column} = :convidado_id AND deletado_em IS NULL";
        $params = ['evento_id' => $eventoId, 'tipo' => $tipo, 'convidado_id' => $convidadoId];
        if ($ignoreId !== null) {
            $sql .= ' AND id <> :ignore_id';
            $params['ignore_id'] = $ignoreId;
        }

        $statement = Database::connection()->prepare($sql . ' LIMIT 1');
        $statement->execute($params);

        return (bool) $statement->fetch();
    }

    public static function create(array $data): int
    {
        $statement = Database::connection()->prepare(
            'INSERT INTO evento_convites
                (evento_id, vendedor_id, convidado_tipo, escritorio_id, arquiteto_id, cliente_id,
                 nome_convidado, email_convidado, telefone_convidado, status_convite, resposta,
                 presenca, data_convite, data_resposta, data_presenca, observacoes,
                 criado_por, atualizado_por, ativo)
             VALUES
                (:evento_id, :vendedor_id, :convidado_tipo, :escritorio_id, :arquiteto_id, :cliente_id,
                 :nome_convidado, :email_convidado, :telefone_convidado, :status_convite, :resposta,
                 :presenca, :data_convite, :data_resposta, :data_presenca, :observacoes,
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
            'UPDATE evento_convites
             SET vendedor_id = :vendedor_id,
                 convidado_tipo = :convidado_tipo,
                 escritorio_id = :escritorio_id,
                 arquiteto_id = :arquiteto_id,
                 cliente_id = :cliente_id,
                 nome_convidado = :nome_convidado,
                 email_convidado = :email_convidado,
                 telefone_convidado = :telefone_convidado,
                 status_convite = :status_convite,
                 resposta = :resposta,
                 presenca = :presenca,
                 data_convite = :data_convite,
                 data_resposta = :data_resposta,
                 data_presenca = :data_presenca,
                 observacoes = :observacoes,
                 atualizado_por = :atualizado_por,
                 ativo = :ativo
             WHERE id = :id AND evento_id = :evento_id AND deletado_em IS NULL'
        );
        $statement->execute($payload);
    }

    public static function setInvitationStatus(
        int $eventoId,
        int $id,
        string $status,
        string $resposta,
        int $userId
    ): void {
        $statement = Database::connection()->prepare(
            'UPDATE evento_convites
             SET status_convite = :status_convite,
                 resposta = :resposta,
                 data_resposta = NOW(),
                 atualizado_por = :atualizado_por
             WHERE id = :id AND evento_id = :evento_id AND deletado_em IS NULL'
        );
        $statement->execute([
            'id' => $id,
            'evento_id' => $eventoId,
            'status_convite' => $status,
            'resposta' => $resposta,
            'atualizado_por' => $userId,
        ]);
    }

    public static function setPresence(int $eventoId, int $id, string $presenca, int $userId): void
    {
        $statement = Database::connection()->prepare(
            'UPDATE evento_convites
             SET presenca = :presenca,
                 data_presenca = NOW(),
                 atualizado_por = :atualizado_por
             WHERE id = :id AND evento_id = :evento_id AND deletado_em IS NULL'
        );
        $statement->execute([
            'id' => $id,
            'evento_id' => $eventoId,
            'presenca' => $presenca,
            'atualizado_por' => $userId,
        ]);
    }

    public static function setActive(int $eventoId, int $id, bool $active, int $userId): void
    {
        $statement = Database::connection()->prepare(
            'UPDATE evento_convites SET ativo = :ativo, atualizado_por = :atualizado_por
             WHERE id = :id AND evento_id = :evento_id AND deletado_em IS NULL'
        );
        $statement->execute([
            'id' => $id,
            'evento_id' => $eventoId,
            'ativo' => $active ? 1 : 0,
            'atualizado_por' => $userId,
        ]);
    }

    public static function summary(int $eventoId): array
    {
        $statement = Database::connection()->prepare(
            "SELECT
                COUNT(*) AS total,
                SUM(CASE WHEN status_convite IN ('pendente', 'convidado') THEN 1 ELSE 0 END) AS pendentes,
                SUM(CASE WHEN status_convite = 'confirmado' THEN 1 ELSE 0 END) AS confirmados,
                SUM(CASE WHEN status_convite = 'recusado' THEN 1 ELSE 0 END) AS recusados,
                SUM(CASE WHEN presenca = 'presente' THEN 1 ELSE 0 END) AS presentes,
                SUM(CASE WHEN presenca = 'ausente' THEN 1 ELSE 0 END) AS ausentes
             FROM evento_convites
             WHERE evento_id = :evento_id AND ativo = 1 AND deletado_em IS NULL"
        );
        $statement->execute(['evento_id' => $eventoId]);
        $row = $statement->fetch() ?: [];

        return [
            'total' => (int) ($row['total'] ?? 0),
            'pendentes' => (int) ($row['pendentes'] ?? 0),
            'confirmados' => (int) ($row['confirmados'] ?? 0),
            'recusados' => (int) ($row['recusados'] ?? 0),
            'presentes' => (int) ($row['presentes'] ?? 0),
            'ausentes' => (int) ($row['ausentes'] ?? 0),
        ];
    }

    private static function baseSelect(): string
    {
        return 'SELECT ec.*,
                       ev.nome AS evento_nome,
                       v.nome AS vendedor_nome,
                       ar.nome AS arquiteto_nome,
                       es.nome AS escritorio_nome,
                       c.nome AS cliente_nome
                FROM evento_convites ec
                INNER JOIN eventos ev ON ev.id = ec.evento_id
                INNER JOIN vendedores v ON v.id = ec.vendedor_id
                LEFT JOIN arquitetos ar ON ar.id = ec.arquiteto_id
                LEFT JOIN escritorios es ON es.id = ec.escritorio_id
                LEFT JOIN clientes c ON c.id = ec.cliente_id';
    }

    private static function payload(array $data): array
    {
        return [
            'evento_id' => $data['evento_id'],
            'vendedor_id' => $data['vendedor_id'],
            'convidado_tipo' => $data['convidado_tipo'],
            'escritorio_id' => $data['escritorio_id'],
            'arquiteto_id' => $data['arquiteto_id'],
            'cliente_id' => $data['cliente_id'],
            'nome_convidado' => $data['nome_convidado'],
            'email_convidado' => $data['email_convidado'],
            'telefone_convidado' => $data['telefone_convidado'],
            'status_convite' => $data['status_convite'],
            'resposta' => $data['resposta'],
            'presenca' => $data['presenca'],
            'data_convite' => $data['data_convite'],
            'data_resposta' => $data['data_resposta'],
            'data_presenca' => $data['data_presenca'],
            'observacoes' => $data['observacoes'],
            'criado_por' => $data['criado_por'],
            'atualizado_por' => $data['atualizado_por'],
            'ativo' => $data['ativo'],
        ];
    }
}
