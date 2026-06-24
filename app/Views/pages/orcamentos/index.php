<?php

use App\Core\Csrf;

$safe = static fn ($value): string => htmlspecialchars((string) ($value ?? '-'), ENT_QUOTES, 'UTF-8');
$money = static fn ($value): string => 'R$ ' . number_format((float) ($value ?? 0), 2, ',', '.');
$statusLabels = [
    'rascunho' => 'Em elaboração',
    'enviado' => 'Emitido',
    'aprovado' => 'Venda / aprovado',
    'recusado' => 'Recusado',
    'cancelado' => 'Cancelado',
];
?>
<section class="page-header">
    <div>
        <h1>Orçamentos</h1>
        <p>Propostas comerciais ligadas a clientes, especificadores e negociações.</p>
    </div>
    <?php if ($canCreate): ?>
        <a class="button" href="/orcamentos/novo">Novo orçamento</a>
    <?php endif; ?>
</section>

<section class="toolbar">
    <form method="get" action="/orcamentos" class="search-form search-form--wide">
        <input name="q" value="<?= $safe($filters['q'] ?? '') ?>" placeholder="Buscar por número, título, cliente ou negociação">
        <select name="status" aria-label="Status">
            <option value="">Todos os status</option>
            <?php foreach (['rascunho', 'enviado', 'aprovado', 'recusado', 'cancelado'] as $status): ?>
                <option value="<?= $safe($status) ?>" <?= ($filters['status'] ?? '') === $status ? 'selected' : '' ?>><?= $safe($statusLabels[$status]) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="ativo" aria-label="Ativo">
            <option value="">Ativos e inativos</option>
            <option value="1" <?= ($filters['ativo'] ?? '') === '1' ? 'selected' : '' ?>>Ativos</option>
            <option value="0" <?= ($filters['ativo'] ?? '') === '0' ? 'selected' : '' ?>>Inativos</option>
        </select>
        <button class="button button--muted" type="submit">Filtrar</button>
    </form>
</section>

<section class="panel">
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Número</th>
                    <th>Título</th>
                    <th>Cliente</th>
                    <th>Especificador</th>
                    <th>Negociação</th>
                    <th>Vendedor</th>
                    <th>Data</th>
                    <th>Status</th>
                    <th>Total</th>
                    <th>Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($orcamentos as $orcamento): ?>
                    <tr>
                        <td><a href="/orcamentos/<?= (int) $orcamento['id'] ?>"><?= $safe($orcamento['numero']) ?></a></td>
                        <td><?= $safe($orcamento['titulo']) ?></td>
                        <td><?= $safe($orcamento['cliente_nome']) ?></td>
                        <td><?= $safe($orcamento['arquiteto_nome']) ?></td>
                        <td>
                            <?php if ($orcamento['negociacao_id']): ?>
                                <a href="/negociacoes/<?= (int) $orcamento['negociacao_id'] ?>"><?= $safe($orcamento['negociacao_titulo']) ?></a>
                            <?php else: ?>
                                <?= $safe(null) ?>
                            <?php endif; ?>
                        </td>
                        <td><?= $safe($orcamento['vendedor_nome']) ?></td>
                        <td><?= $safe($orcamento['data_orcamento']) ?></td>
                        <td>
                            <span class="badge <?= $orcamento['status'] === 'aprovado' ? 'badge--success' : (in_array($orcamento['status'], ['recusado', 'cancelado'], true) ? 'badge--danger' : '') ?>">
                                <?= $safe($statusLabels[$orcamento['status']] ?? $orcamento['status']) ?>
                            </span>
                            <?php if ((int) $orcamento['ativo'] !== 1): ?>
                                <span class="badge badge--danger">Inativo</span>
                            <?php endif; ?>
                        </td>
                        <td><?= $safe($money($orcamento['total'] ?? 0)) ?></td>
                        <td>
                            <div class="actions">
                                <a class="button button--small button--muted" href="/orcamentos/<?= (int) $orcamento['id'] ?>">Abrir</a>
                                <?php if ($canCreate): ?>
                                    <form class="inline-form" method="post" action="/orcamentos/<?= (int) $orcamento['id'] ?>/duplicar">
                                        <?= Csrf::field() ?>
                                        <button class="button button--small" type="submit">Duplicar</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($orcamentos)): ?>
                    <tr><td colspan="10" class="empty-state">Nenhum orçamento encontrado.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
