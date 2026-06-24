<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Scope;
use App\Models\Vendedor;
use PDO;

class RelatorioService
{
    private const TIPOS = ['completo', 'comercial', 'tentativas', 'reunioes', 'orcamentos', 'eventos', 'circulo'];

    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::connection();
    }

    public function build(array $input): array
    {
        $filters = $this->filters($input);
        $vendedorId = Scope::isVendedor() ? Scope::currentVendedorIdOrFail() : $filters['vendedor_id'];

        return [
            'filters' => $filters,
            'vendedores' => Scope::isAdmin() ? Vendedor::active() : [],
            'isAdmin' => Scope::isAdmin(),
            'sections' => $this->sections($filters['tipo']),
            'comercial' => $this->commercial($filters, $vendedorId),
            'tentativas' => $this->meetingAttempts($filters, $vendedorId),
            'reunioes' => $this->meetings($filters, $vendedorId),
            'orcamentos' => $this->budgets($filters, $vendedorId),
            'eventos' => $this->events($filters, $vendedorId),
            'circulo' => $this->circle($filters, $vendedorId),
        ];
    }

    private function filters(array $input): array
    {
        $today = new \DateTimeImmutable('today');
        $startDefault = $today->modify('first day of this month')->format('Y-m-d');
        $endDefault = $today->format('Y-m-d');
        $type = (string) ($input['tipo'] ?? 'completo');

        return [
            'inicio' => $this->dateOrDefault($input['inicio'] ?? null, $startDefault),
            'fim' => $this->dateOrDefault($input['fim'] ?? null, $endDefault),
            'vendedor_id' => Scope::isAdmin() ? $this->intOrNull($input['vendedor_id'] ?? null) : null,
            'tipo' => in_array($type, self::TIPOS, true) ? $type : 'completo',
        ];
    }

    private function sections(string $type): array
    {
        if ($type === 'completo') {
            return ['comercial', 'tentativas', 'reunioes', 'orcamentos', 'eventos', 'circulo'];
        }

        return [$type];
    }

    private function commercial(array $filters, ?int $vendedorId): array
    {
        $params = [];
        $where = $this->where('n', 'data_abertura', $filters, $vendedorId, $params, false);
        $summary = $this->one(
            "SELECT
                COUNT(*) AS total,
                SUM(CASE WHEN n.status = 'aberta' THEN 1 ELSE 0 END) AS abertas,
                SUM(CASE WHEN n.status = 'ganha' THEN 1 ELSE 0 END) AS ganhas,
                SUM(CASE WHEN n.status = 'perdida' THEN 1 ELSE 0 END) AS perdidas,
                COALESCE(SUM(CASE WHEN n.status = 'aberta' THEN n.valor_estimado ELSE 0 END), 0) AS valor_aberto,
                COALESCE(SUM(CASE WHEN n.status = 'ganha' THEN n.valor_estimado ELSE 0 END), 0) AS valor_ganho,
                COALESCE(SUM(CASE WHEN n.status = 'perdida' THEN n.valor_estimado ELSE 0 END), 0) AS valor_perdido
             FROM negociacoes n
             {$where}",
            $params
        );

        $closed = (int) ($summary['ganhas'] ?? 0) + (int) ($summary['perdidas'] ?? 0);

        return [
            'summary' => [
                'total' => (int) ($summary['total'] ?? 0),
                'abertas' => (int) ($summary['abertas'] ?? 0),
                'ganhas' => (int) ($summary['ganhas'] ?? 0),
                'perdidas' => (int) ($summary['perdidas'] ?? 0),
                'valor_aberto' => (float) ($summary['valor_aberto'] ?? 0),
                'valor_ganho' => (float) ($summary['valor_ganho'] ?? 0),
                'valor_perdido' => (float) ($summary['valor_perdido'] ?? 0),
                'conversao' => $closed > 0 ? round((int) ($summary['ganhas'] ?? 0) * 100 / $closed, 1) : 0.0,
            ],
            'by_vendedor' => $this->rows(
                "SELECT v.nome AS label, COUNT(*) AS total,
                        COALESCE(SUM(n.valor_estimado), 0) AS valor
                 FROM negociacoes n
                 INNER JOIN vendedores v ON v.id = n.vendedor_id
                 {$where}
                 GROUP BY v.id, v.nome
                 ORDER BY total DESC, v.nome",
                $params
            ),
            'by_status' => $this->rows(
                "SELECT n.status AS label, COUNT(*) AS total,
                        COALESCE(SUM(n.valor_estimado), 0) AS valor
                 FROM negociacoes n
                 {$where}
                 GROUP BY n.status
                 ORDER BY FIELD(n.status, 'aberta', 'ganha', 'perdida')",
                $params
            ),
        ];
    }

    private function meetingAttempts(array $filters, ?int $vendedorId): array
    {
        $params = [];
        $where = $this->where('t', 'data_tentativa', $filters, $vendedorId, $params, true);
        $summary = $this->one(
            "SELECT COUNT(*) AS total,
                    SUM(CASE WHEN t.resposta = 'aceitou' THEN 1 ELSE 0 END) AS positivas,
                    SUM(CASE WHEN t.resposta = 'recusou' THEN 1 ELSE 0 END) AS negativas,
                    SUM(CASE WHEN t.resposta IN ('sem_resposta', 'remarcar', 'outro') THEN 1 ELSE 0 END) AS pendentes,
                    SUM(CASE WHEN t.gerou_reuniao = 1 THEN 1 ELSE 0 END) AS geraram_reuniao
             FROM tentativas_reuniao t
             {$where}",
            $params
        );

        return [
            'summary' => [
                'total' => (int) ($summary['total'] ?? 0),
                'positivas' => (int) ($summary['positivas'] ?? 0),
                'negativas' => (int) ($summary['negativas'] ?? 0),
                'pendentes' => (int) ($summary['pendentes'] ?? 0),
                'geraram_reuniao' => (int) ($summary['geraram_reuniao'] ?? 0),
            ],
            'by_resposta' => $this->groupRows('tentativas_reuniao', 't', 'resposta', 'data_tentativa', $filters, $vendedorId, true),
            'by_meio' => $this->groupRows('tentativas_reuniao', 't', 'meio', 'data_tentativa', $filters, $vendedorId, true),
        ];
    }

    private function meetings(array $filters, ?int $vendedorId): array
    {
        $params = [];
        $where = $this->where('r', 'data_reuniao', $filters, $vendedorId, $params, true);
        $summary = $this->one(
            "SELECT COUNT(*) AS total,
                    SUM(CASE WHEN r.status IN ('agendada', 'remarcada') THEN 1 ELSE 0 END) AS agenda,
                    SUM(CASE WHEN r.status = 'realizada' THEN 1 ELSE 0 END) AS realizadas,
                    SUM(CASE WHEN r.status = 'cancelada' THEN 1 ELSE 0 END) AS canceladas
             FROM reunioes r
             {$where}",
            $params
        );

        return [
            'summary' => [
                'total' => (int) ($summary['total'] ?? 0),
                'agenda' => (int) ($summary['agenda'] ?? 0),
                'realizadas' => (int) ($summary['realizadas'] ?? 0),
                'canceladas' => (int) ($summary['canceladas'] ?? 0),
            ],
            'by_status' => $this->groupRows('reunioes', 'r', 'status', 'data_reuniao', $filters, $vendedorId, true),
            'by_formato' => $this->groupRows('reunioes', 'r', 'formato', 'data_reuniao', $filters, $vendedorId, true),
            'by_resultado' => $this->groupRows('reunioes', 'r', 'resultado', 'data_reuniao', $filters, $vendedorId, true),
        ];
    }

    private function budgets(array $filters, ?int $vendedorId): array
    {
        $params = [];
        $where = $this->where('o', 'data_orcamento', $filters, $vendedorId, $params, false);
        $summary = $this->one(
            "SELECT COUNT(*) AS total,
                    SUM(CASE WHEN o.status = 'rascunho' THEN 1 ELSE 0 END) AS rascunhos,
                    SUM(CASE WHEN o.status IN ('enviado', 'aprovado', 'recusado', 'cancelado') THEN 1 ELSE 0 END) AS emitidos,
                    SUM(CASE WHEN o.status = 'aprovado' THEN 1 ELSE 0 END) AS aprovados,
                    SUM(CASE WHEN o.status IN ('recusado', 'cancelado') THEN 1 ELSE 0 END) AS perdidos,
                    COALESCE(SUM(o.total), 0) AS valor_total,
                    COALESCE(SUM(CASE WHEN o.status = 'aprovado' THEN o.total ELSE 0 END), 0) AS valor_aprovado
             FROM orcamentos o
             {$where}",
            $params
        );

        return [
            'summary' => [
                'total' => (int) ($summary['total'] ?? 0),
                'rascunhos' => (int) ($summary['rascunhos'] ?? 0),
                'emitidos' => (int) ($summary['emitidos'] ?? 0),
                'aprovados' => (int) ($summary['aprovados'] ?? 0),
                'perdidos' => (int) ($summary['perdidos'] ?? 0),
                'valor_total' => (float) ($summary['valor_total'] ?? 0),
                'valor_aprovado' => (float) ($summary['valor_aprovado'] ?? 0),
            ],
            'by_status' => $this->rows(
                "SELECT o.status AS label, COUNT(*) AS total, COALESCE(SUM(o.total), 0) AS valor
                 FROM orcamentos o
                 {$where}
                 GROUP BY o.status
                 ORDER BY FIELD(o.status, 'rascunho', 'enviado', 'aprovado', 'recusado', 'cancelado')",
                $params
            ),
        ];
    }

    private function events(array $filters, ?int $vendedorId): array
    {
        $params = [];
        $where = $this->where('ev', 'data_inicio', $filters, $vendedorId, $params, true);
        $summary = $this->one(
            "SELECT COUNT(*) AS total,
                    SUM(CASE WHEN ev.status = 'agendado' THEN 1 ELSE 0 END) AS agendados,
                    SUM(CASE WHEN ev.status = 'realizado' THEN 1 ELSE 0 END) AS realizados,
                    SUM(CASE WHEN ev.status = 'cancelado' THEN 1 ELSE 0 END) AS cancelados,
                    COALESCE(SUM(ev.custo_previsto), 0) AS total_cotado,
                    COALESCE(SUM(ev.custo_realizado), 0) AS total_fechado
             FROM eventos ev
             {$where}",
            $params
        );

        $costParams = [];
        $costWhere = $this->where('ev', 'data_inicio', $filters, $vendedorId, $costParams, true);
        $costs = $this->one(
            "SELECT COALESCE(SUM(CASE WHEN eo.status <> 'cancelado' THEN eo.valor_previsto ELSE 0 END), 0) AS cotado,
                    COALESCE(SUM(CASE WHEN eo.status IN ('aprovado', 'realizado')
                        THEN CASE WHEN eo.valor_realizado > 0 THEN eo.valor_realizado ELSE eo.valor_previsto END
                        ELSE 0 END), 0) AS fechado
             FROM evento_orcamentos eo
             INNER JOIN eventos ev ON ev.id = eo.evento_id
             {$costWhere}
                AND eo.ativo = 1
                AND eo.deletado_em IS NULL",
            $costParams
        );

        $inviteParams = [];
        $inviteWhere = $this->where('ev', 'data_inicio', $filters, $vendedorId, $inviteParams, true);
        $invites = $this->one(
            "SELECT COUNT(ec.id) AS total,
                    SUM(CASE WHEN ec.status_convite = 'confirmado' THEN 1 ELSE 0 END) AS confirmados,
                    SUM(CASE WHEN ec.status_convite = 'recusado' THEN 1 ELSE 0 END) AS recusados,
                    SUM(CASE WHEN ec.presenca = 'presente' THEN 1 ELSE 0 END) AS presentes,
                    SUM(CASE WHEN ec.presenca = 'ausente' THEN 1 ELSE 0 END) AS ausentes
             FROM evento_convites ec
             INNER JOIN eventos ev ON ev.id = ec.evento_id
             {$inviteWhere}
                AND ec.ativo = 1
                AND ec.deletado_em IS NULL",
            $inviteParams
        );

        return [
            'summary' => [
                'total' => (int) ($summary['total'] ?? 0),
                'agendados' => (int) ($summary['agendados'] ?? 0),
                'realizados' => (int) ($summary['realizados'] ?? 0),
                'cancelados' => (int) ($summary['cancelados'] ?? 0),
                'total_cotado' => (float) ($costs['cotado'] ?? ($summary['total_cotado'] ?? 0)),
                'total_fechado' => (float) ($costs['fechado'] ?? ($summary['total_fechado'] ?? 0)),
            ],
            'invites' => [
                'total' => (int) ($invites['total'] ?? 0),
                'confirmados' => (int) ($invites['confirmados'] ?? 0),
                'recusados' => (int) ($invites['recusados'] ?? 0),
                'presentes' => (int) ($invites['presentes'] ?? 0),
                'ausentes' => (int) ($invites['ausentes'] ?? 0),
            ],
            'by_status' => $this->groupRows('eventos', 'ev', 'status', 'data_inicio', $filters, $vendedorId, true),
            'by_categoria' => $this->rows(
                "SELECT COALESCE(ev.categoria_html, ev.categoria) AS label, COUNT(*) AS total
                 FROM eventos ev
                 {$where}
                 GROUP BY COALESCE(ev.categoria_html, ev.categoria)
                 ORDER BY total DESC, label",
                $params
            ),
            'by_camada' => $this->rows(
                "SELECT COALESCE(ev.camada, 'nao_informada') AS label, COUNT(*) AS total
                 FROM eventos ev
                 {$where}
                 GROUP BY COALESCE(ev.camada, 'nao_informada')
                 ORDER BY total DESC, label",
                $params
            ),
        ];
    }

    private function circle(array $filters, ?int $vendedorId): array
    {
        $launchParams = [];
        $launchWhere = $this->where('cl', 'data_lancamento', $filters, $vendedorId, $launchParams, true, false);
        $launchSummary = $this->one(
            "SELECT COUNT(*) AS lancamentos,
                    COALESCE(SUM(CASE WHEN cl.tipo = 'credito' THEN cl.pontos ELSE 0 END), 0) AS pontos_credito,
                    COALESCE(SUM(CASE WHEN cl.tipo IN ('debito', 'estorno', 'expiracao') THEN cl.pontos ELSE 0 END), 0) AS pontos_debito,
                    COALESCE(SUM(cl.pontos), 0) AS pontos_liquidos
             FROM circulo_lancamentos cl
             {$launchWhere}",
            $launchParams
        );

        $summaryParams = [];
        $summaryWhere = $this->where('cr', null, $filters, $vendedorId, $summaryParams, false, false, false);
        $summary = $this->one(
            "SELECT COUNT(*) AS participantes,
                    SUM(CASE WHEN cr.entidade_tipo = 'arquiteto' THEN 1 ELSE 0 END) AS arquitetos,
                    SUM(CASE WHEN cr.entidade_tipo = 'escritorio' THEN 1 ELSE 0 END) AS escritorios,
                    COALESCE(SUM(cr.pontos_validos), 0) AS pontos_validos,
                    COALESCE(SUM(cr.pontos_total), 0) AS pontos_total
             FROM circulo_resumos cr
             {$summaryWhere}
                AND (cr.pontos_total <> 0 OR cr.pontos_estornados <> 0)",
            $summaryParams
        );

        return [
            'summary' => [
                'participantes' => (int) ($summary['participantes'] ?? 0),
                'arquitetos' => (int) ($summary['arquitetos'] ?? 0),
                'escritorios' => (int) ($summary['escritorios'] ?? 0),
                'pontos_validos' => (int) ($summary['pontos_validos'] ?? 0),
                'pontos_total' => (int) ($summary['pontos_total'] ?? 0),
                'lancamentos' => (int) ($launchSummary['lancamentos'] ?? 0),
                'pontos_credito' => (int) ($launchSummary['pontos_credito'] ?? 0),
                'pontos_debito' => (int) ($launchSummary['pontos_debito'] ?? 0),
                'pontos_liquidos' => (int) ($launchSummary['pontos_liquidos'] ?? 0),
            ],
            'by_categoria' => $this->rows(
                "SELECT COALESCE(cc.nome, 'Sem categoria') AS label, COUNT(*) AS total,
                        COALESCE(SUM(cr.pontos_validos), 0) AS valor
                 FROM circulo_resumos cr
                 LEFT JOIN circulo_categorias cc ON cc.id = cr.categoria_id
                 {$summaryWhere}
                    AND (cr.pontos_total <> 0 OR cr.pontos_estornados <> 0)
                 GROUP BY cc.id, cc.nome
                 ORDER BY valor DESC, label",
                $summaryParams
            ),
            'top_participantes' => $this->rows(
                "SELECT CASE WHEN cr.entidade_tipo = 'arquiteto' THEN a.nome ELSE e.nome END AS label,
                        cr.entidade_tipo AS tipo,
                        cr.pontos_validos AS total,
                        COALESCE(cc.nome, '-') AS categoria
                 FROM circulo_resumos cr
                 LEFT JOIN arquitetos a ON a.id = cr.entidade_id AND cr.entidade_tipo = 'arquiteto'
                 LEFT JOIN escritorios e ON e.id = cr.entidade_id AND cr.entidade_tipo = 'escritorio'
                 LEFT JOIN circulo_categorias cc ON cc.id = cr.categoria_id
                 {$summaryWhere}
                    AND (cr.pontos_total <> 0 OR cr.pontos_estornados <> 0)
                 ORDER BY cr.pontos_validos DESC, cr.pontos_total DESC, label
                 LIMIT 10",
                $summaryParams
            ),
        ];
    }

    private function groupRows(
        string $table,
        string $alias,
        string $column,
        string $dateColumn,
        array $filters,
        ?int $vendedorId,
        bool $dateTime
    ): array {
        $params = [];
        $where = $this->where($alias, $dateColumn, $filters, $vendedorId, $params, $dateTime);

        return $this->rows(
            "SELECT {$alias}.{$column} AS label, COUNT(*) AS total
             FROM {$table} {$alias}
             {$where}
             GROUP BY {$alias}.{$column}
             ORDER BY total DESC, label",
            $params
        );
    }

    private function where(
        string $alias,
        ?string $dateColumn,
        array $filters,
        ?int $vendedorId,
        array &$params,
        bool $dateTime,
        bool $onlyActive = true,
        bool $hasSoftDelete = true
    ): string {
        $clauses = [];
        if ($hasSoftDelete) {
            $clauses[] = $alias . '.deletado_em IS NULL';
        }
        if ($onlyActive) {
            $clauses[] = $alias . '.ativo = 1';
        }
        if ($dateColumn !== null) {
            $clauses[] = $dateTime
                ? "{$alias}.{$dateColumn} >= :inicio AND {$alias}.{$dateColumn} < DATE_ADD(:fim, INTERVAL 1 DAY)"
                : "{$alias}.{$dateColumn} >= :inicio AND {$alias}.{$dateColumn} <= :fim";
            $params['inicio'] = $filters['inicio'];
            $params['fim'] = $filters['fim'];
        }
        if ($vendedorId !== null) {
            $clauses[] = $alias . '.vendedor_id = :vendedor_id';
            $params['vendedor_id'] = $vendedorId;
        }

        return 'WHERE ' . implode(' AND ', $clauses ?: ['1 = 1']);
    }

    private function rows(string $sql, array $params = []): array
    {
        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);

        return $statement->fetchAll();
    }

    private function one(string $sql, array $params = []): array
    {
        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);

        return $statement->fetch() ?: [];
    }

    private function dateOrDefault(mixed $value, string $default): string
    {
        $value = trim((string) ($value ?? ''));
        $date = \DateTime::createFromFormat('Y-m-d', $value);

        return $date && $date->format('Y-m-d') === $value ? $value : $default;
    }

    private function intOrNull(mixed $value): ?int
    {
        if ($value === null || trim((string) $value) === '') {
            return null;
        }

        $value = filter_var($value, FILTER_VALIDATE_INT);

        return $value === false ? null : (int) $value;
    }
}
