<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class Importacao
{
    public static function allWithScope(?int $vendedorId = null): array
    {
        $sql = self::baseSelect() . ' WHERE i.deletado_em IS NULL';
        $params = [];

        if ($vendedorId !== null) {
            $sql .= ' AND i.vendedor_id = :vendedor_id';
            $params['vendedor_id'] = $vendedorId;
        }

        $sql .= ' ORDER BY i.criado_em DESC, i.id DESC LIMIT 200';

        $statement = Database::connection()->prepare($sql);
        $statement->execute($params);

        return $statement->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $statement = Database::connection()->prepare(
            self::baseSelect() . ' WHERE i.id = :id AND i.deletado_em IS NULL LIMIT 1'
        );
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();

        return $row ?: null;
    }

    public static function create(array $data): int
    {
        $statement = Database::connection()->prepare(
            'INSERT INTO importacoes
                (usuario_id, vendedor_id, tipo, status, nome_arquivo_original, caminho_arquivo, delimitador,
                 total_linhas, linhas_validas, linhas_invalidas, linhas_importadas, linhas_atualizadas,
                 linhas_ignoradas, erro_geral, observacoes)
             VALUES
                (:usuario_id, :vendedor_id, :tipo, :status, :nome_arquivo_original, :caminho_arquivo, :delimitador,
                 :total_linhas, :linhas_validas, :linhas_invalidas, :linhas_importadas, :linhas_atualizadas,
                 :linhas_ignoradas, :erro_geral, :observacoes)'
        );
        $statement->execute([
            'usuario_id' => $data['usuario_id'],
            'vendedor_id' => $data['vendedor_id'],
            'tipo' => $data['tipo'],
            'status' => $data['status'] ?? 'preview',
            'nome_arquivo_original' => $data['nome_arquivo_original'],
            'caminho_arquivo' => $data['caminho_arquivo'],
            'delimitador' => $data['delimitador'],
            'total_linhas' => $data['total_linhas'],
            'linhas_validas' => $data['linhas_validas'],
            'linhas_invalidas' => $data['linhas_invalidas'],
            'linhas_importadas' => $data['linhas_importadas'] ?? 0,
            'linhas_atualizadas' => $data['linhas_atualizadas'] ?? 0,
            'linhas_ignoradas' => $data['linhas_ignoradas'],
            'erro_geral' => $data['erro_geral'] ?? null,
            'observacoes' => $data['observacoes'] ?? null,
        ]);

        return (int) Database::connection()->lastInsertId();
    }

    public static function markProcessing(int $id): void
    {
        $statement = Database::connection()->prepare(
            "UPDATE importacoes
             SET status = 'processando', confirmado_em = NOW()
             WHERE id = :id AND status = 'preview' AND deletado_em IS NULL"
        );
        $statement->execute(['id' => $id]);
    }

    public static function finish(int $id, array $totals, string $status, ?string $error = null): void
    {
        $statement = Database::connection()->prepare(
            'UPDATE importacoes
             SET status = :status,
                 linhas_importadas = :linhas_importadas,
                 linhas_atualizadas = :linhas_atualizadas,
                 linhas_ignoradas = :linhas_ignoradas,
                 erro_geral = :erro_geral,
                 finalizado_em = NOW()
             WHERE id = :id AND deletado_em IS NULL'
        );
        $statement->execute([
            'id' => $id,
            'status' => $status,
            'linhas_importadas' => $totals['linhas_importadas'] ?? 0,
            'linhas_atualizadas' => $totals['linhas_atualizadas'] ?? 0,
            'linhas_ignoradas' => $totals['linhas_ignoradas'] ?? 0,
            'erro_geral' => $error,
        ]);
    }

    public static function cancel(int $id): void
    {
        $statement = Database::connection()->prepare(
            "UPDATE importacoes
             SET status = 'cancelado', cancelado_em = NOW(), finalizado_em = NOW()
             WHERE id = :id AND status = 'preview' AND deletado_em IS NULL"
        );
        $statement->execute(['id' => $id]);
    }

    public static function stats(?int $vendedorId = null): array
    {
        $sql = "SELECT
                    COALESCE(SUM(CASE WHEN i.criado_em >= DATE_FORMAT(CURDATE(), '%Y-%m-01') THEN 1 ELSE 0 END), 0) AS importacoes_mes,
                    COALESCE(SUM(CASE WHEN i.status IN ('erro', 'concluido_com_erros') THEN 1 ELSE 0 END), 0) AS importacoes_com_erro,
                    COALESCE(SUM(CASE WHEN i.finalizado_em >= DATE_FORMAT(CURDATE(), '%Y-%m-01') THEN i.linhas_importadas + i.linhas_atualizadas ELSE 0 END), 0) AS linhas_importadas_mes
                FROM importacoes i
                WHERE i.deletado_em IS NULL";
        $params = [];

        if ($vendedorId !== null) {
            $sql .= ' AND i.vendedor_id = :vendedor_id';
            $params['vendedor_id'] = $vendedorId;
        }

        $statement = Database::connection()->prepare($sql);
        $statement->execute($params);
        $row = $statement->fetch() ?: [];

        return [
            'importacoes_mes' => (int) ($row['importacoes_mes'] ?? 0),
            'importacoes_com_erro' => (int) ($row['importacoes_com_erro'] ?? 0),
            'linhas_importadas_mes' => (int) ($row['linhas_importadas_mes'] ?? 0),
        ];
    }

    private static function baseSelect(): string
    {
        return 'SELECT i.*,
                       u.nome AS usuario_nome,
                       v.nome AS vendedor_nome
                FROM importacoes i
                INNER JOIN usuarios u ON u.id = i.usuario_id
                LEFT JOIN vendedores v ON v.id = i.vendedor_id';
    }
}
