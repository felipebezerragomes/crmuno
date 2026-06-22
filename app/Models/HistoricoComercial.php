<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class HistoricoComercial
{
    public static function allWithScope(?int $vendedorId = null, array $filters = []): array
    {
        $sql = self::baseSelect() . ' WHERE 1 = 1';
        $params = [];

        if ($vendedorId !== null) {
            $sql .= ' AND h.vendedor_id = :vendedor_id';
            $params['vendedor_id'] = $vendedorId;
        }

        if (($filters['q'] ?? '') !== '') {
            $sql .= ' AND (h.titulo LIKE :search OR h.descricao LIKE :search OR c.nome LIKE :search OR n.titulo LIKE :search OR o.numero LIKE :search OR o.titulo LIKE :search OR ev.nome LIKE :search)';
            $params['search'] = '%' . $filters['q'] . '%';
        }

        if (($filters['tipo_evento'] ?? '') !== '') {
            $sql .= ' AND h.tipo_evento = :tipo_evento';
            $params['tipo_evento'] = $filters['tipo_evento'];
        }

        $sql .= ' ORDER BY h.criado_em DESC, h.id DESC LIMIT 300';

        $statement = Database::connection()->prepare($sql);
        $statement->execute($params);

        return $statement->fetchAll();
    }

    public static function byNegociacao(int $negociacaoId): array
    {
        $statement = Database::connection()->prepare(
            self::baseSelect() . ' WHERE h.negociacao_id = :negociacao_id ORDER BY h.criado_em DESC, h.id DESC'
        );
        $statement->execute(['negociacao_id' => $negociacaoId]);

        return $statement->fetchAll();
    }

    public static function byOrcamento(int $orcamentoId): array
    {
        $statement = Database::connection()->prepare(
            self::baseSelect() . ' WHERE h.orcamento_id = :orcamento_id ORDER BY h.criado_em DESC, h.id DESC'
        );
        $statement->execute(['orcamento_id' => $orcamentoId]);

        return $statement->fetchAll();
    }

    public static function byEntity(string $type, int $id): array
    {
        $statement = Database::connection()->prepare(
            self::baseSelect() . ' WHERE h.entidade_tipo = :entidade_tipo
                AND h.entidade_id = :entidade_id
                ORDER BY h.criado_em DESC, h.id DESC'
        );
        $statement->execute(['entidade_tipo' => $type, 'entidade_id' => $id]);

        return $statement->fetchAll();
    }

    public static function create(array $data): int
    {
        $statement = Database::connection()->prepare(
            'INSERT INTO historico_comercial
                (vendedor_id, usuario_id, negociacao_id, orcamento_id, cliente_id, arquiteto_id, escritorio_id,
                 entidade_tipo, entidade_id, tipo_evento, titulo, descricao, dados_antes, dados_depois)
             VALUES
                (:vendedor_id, :usuario_id, :negociacao_id, :orcamento_id, :cliente_id, :arquiteto_id, :escritorio_id,
                 :entidade_tipo, :entidade_id, :tipo_evento, :titulo, :descricao, :dados_antes, :dados_depois)'
        );
        $statement->execute([
            'vendedor_id' => $data['vendedor_id'],
            'usuario_id' => $data['usuario_id'],
            'negociacao_id' => $data['negociacao_id'],
            'orcamento_id' => $data['orcamento_id'],
            'cliente_id' => $data['cliente_id'],
            'arquiteto_id' => $data['arquiteto_id'],
            'escritorio_id' => $data['escritorio_id'],
            'entidade_tipo' => $data['entidade_tipo'],
            'entidade_id' => $data['entidade_id'],
            'tipo_evento' => $data['tipo_evento'],
            'titulo' => $data['titulo'],
            'descricao' => $data['descricao'],
            'dados_antes' => $data['dados_antes'],
            'dados_depois' => $data['dados_depois'],
        ]);

        return (int) Database::connection()->lastInsertId();
    }

    private static function baseSelect(): string
    {
        return 'SELECT h.*,
                       v.nome AS vendedor_nome,
                       n.titulo AS negociacao_titulo,
                       o.numero AS orcamento_numero,
                       o.titulo AS orcamento_titulo,
                       ev.nome AS evento_nome,
                       c.nome AS cliente_nome,
                       ar.nome AS arquiteto_nome,
                       e.nome AS escritorio_nome,
                       u.nome AS usuario_nome
                FROM historico_comercial h
                INNER JOIN vendedores v ON v.id = h.vendedor_id
                LEFT JOIN negociacoes n ON n.id = h.negociacao_id
                LEFT JOIN orcamentos o ON o.id = h.orcamento_id
                LEFT JOIN eventos ev ON ev.id = h.entidade_id AND h.entidade_tipo = \'evento\'
                LEFT JOIN clientes c ON c.id = h.cliente_id
                LEFT JOIN arquitetos ar ON ar.id = h.arquiteto_id
                LEFT JOIN escritorios e ON e.id = h.escritorio_id
                LEFT JOIN usuarios u ON u.id = h.usuario_id';
    }
}
