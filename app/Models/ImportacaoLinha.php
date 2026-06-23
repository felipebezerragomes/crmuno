<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class ImportacaoLinha
{
    public static function create(array $data): int
    {
        $statement = Database::connection()->prepare(
            'INSERT INTO importacao_linhas
                (importacao_id, numero_linha, status, acao, entidade_tipo, entidade_id, dados_json, erros_json, avisos_json)
             VALUES
                (:importacao_id, :numero_linha, :status, :acao, :entidade_tipo, :entidade_id, :dados_json, :erros_json, :avisos_json)'
        );
        $statement->execute([
            'importacao_id' => $data['importacao_id'],
            'numero_linha' => $data['numero_linha'],
            'status' => $data['status'],
            'acao' => $data['acao'],
            'entidade_tipo' => $data['entidade_tipo'] ?? null,
            'entidade_id' => $data['entidade_id'] ?? null,
            'dados_json' => $data['dados_json'] ?? null,
            'erros_json' => $data['erros_json'] ?? null,
            'avisos_json' => $data['avisos_json'] ?? null,
        ]);

        return (int) Database::connection()->lastInsertId();
    }

    public static function allByImportacao(int $importacaoId): array
    {
        $statement = Database::connection()->prepare(
            'SELECT *
             FROM importacao_linhas
             WHERE importacao_id = :importacao_id
             ORDER BY numero_linha, id'
        );
        $statement->execute(['importacao_id' => $importacaoId]);

        return $statement->fetchAll();
    }

    public static function validByImportacao(int $importacaoId): array
    {
        $statement = Database::connection()->prepare(
            "SELECT *
             FROM importacao_linhas
             WHERE importacao_id = :importacao_id AND status = 'valida'
             ORDER BY numero_linha, id"
        );
        $statement->execute(['importacao_id' => $importacaoId]);

        return $statement->fetchAll();
    }

    public static function updateResult(
        int $id,
        string $status,
        string $action,
        ?string $entityType,
        ?int $entityId,
        array $errors = [],
        array $warnings = []
    ): void {
        $statement = Database::connection()->prepare(
            'UPDATE importacao_linhas
             SET status = :status,
                 acao = :acao,
                 entidade_tipo = :entidade_tipo,
                 entidade_id = :entidade_id,
                 erros_json = :erros_json,
                 avisos_json = :avisos_json
             WHERE id = :id'
        );
        $statement->execute([
            'id' => $id,
            'status' => $status,
            'acao' => $action,
            'entidade_tipo' => $entityType,
            'entidade_id' => $entityId,
            'erros_json' => $errors === [] ? null : json_encode($errors, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'avisos_json' => $warnings === [] ? null : json_encode($warnings, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ]);
    }
}
