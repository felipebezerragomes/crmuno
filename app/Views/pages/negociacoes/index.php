<?php

use App\Core\Csrf;

$safe = static fn ($value): string => htmlspecialchars((string) ($value ?? '-'), ENT_QUOTES, 'UTF-8');
$money = static fn ($value): string => 'R$ ' . number_format((float) ($value ?? 0), 2, ',', '.');
?>
<section class="page-header">
    <div>
        <h1>Negociacoes</h1>
        <p>Lista operacional das oportunidades comerciais.</p>
    </div>
    <?php if ($canCreate): ?>
        <a class="button" href="/negociacoes/nova">Nova negociacao</a>
    <?php endif; ?>
</section>

<section class="toolbar">
    <form method="get" action="/negociacoes" class="search-form search-form--wide">
        <input name="q" value="<?= $safe($filters['q'] ?? '') ?>" placeholder="Buscar por titulo ou cliente">
        <select name="status" aria-label="Status">
            <option value="">Todos os status</option>
            <option value="aberta" <?= ($filters['status'] ?? '') === 'aberta' ? 'selected' : '' ?>>Abertas</option>
            <option value="ganha" <?= ($filters['status'] ?? '') === 'ganha' ? 'selected' : '' ?>>Ganhas</option>
            <option value="perdida" <?= ($filters['status'] ?? '') === 'perdida' ? 'selected' : '' ?>>Perdidas</option>
        </select>
        <select name="etapa_id" aria-label="Etapa">
            <option value="">Todas as etapas</option>
            <?php foreach ($etapas as $etapa): ?>
                <option value="<?= (int) $etapa['id'] ?>" <?= (int) ($filters['etapa_id'] ?? 0) === (int) $etapa['id'] ? 'selected' : '' ?>>
                    <?= $safe($etapa['nome']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <select name="ativo" aria-label="Ativo">
            <option value="">Ativas e inativas</option>
            <option value="1" <?= ($filters['ativo'] ?? '') === '1' ? 'selected' : '' ?>>Ativas</option>
            <option value="0" <?= ($filters['ativo'] ?? '') === '0' ? 'selected' : '' ?>>Inativas</option>
        </select>
        <button class="button button--muted" type="submit">Filtrar</button>
    </form>
</section>

<section class="panel">
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Titulo</th>
                    <th>Cliente</th>
                    <th>Vendedor</th>
                    <th>Etapa</th>
                    <th>Valor</th>
                    <th>Prob.</th>
                    <th>Status</th>
                    <th>Previsao</th>
                    <th>Acoes</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($negociacoes as $negociacao): ?>
                    <tr>
                        <td>
                            <a href="/negociacoes/<?= (int) $negociacao['id'] ?>"><?= $safe($negociacao['titulo']) ?></a>
                            <?php if ((int) $negociacao['ativo'] !== 1): ?>
                                <span class="badge badge--danger">Inativa</span>
                            <?php endif; ?>
                        </td>
                        <td><?= $safe($negociacao['cliente_nome']) ?></td>
                        <td><?= $safe($negociacao['vendedor_nome']) ?></td>
                        <td>
                            <span class="stage-label">
                                <span class="stage-dot" style="--stage-color: <?= $safe($negociacao['etapa_cor'] ?? '#1c1b19') ?>"></span>
                                <?= $safe($negociacao['etapa_nome']) ?>
                            </span>
                        </td>
                        <td><?= $safe($money($negociacao['valor_estimado'] ?? 0)) ?></td>
                        <td><?= (int) $negociacao['probabilidade'] ?>%</td>
                        <td>
                            <span class="badge <?= $negociacao['status'] === 'ganha' ? 'badge--success' : ($negociacao['status'] === 'perdida' ? 'badge--danger' : '') ?>">
                                <?= $safe($negociacao['status']) ?>
                            </span>
                        </td>
                        <td><?= $safe($negociacao['data_previsao_fechamento']) ?></td>
                        <td>
                            <div class="actions">
                                <a class="button button--small button--muted" href="/negociacoes/<?= (int) $negociacao['id'] ?>">Ver</a>
                                <a class="button button--small button--muted" href="/negociacoes/<?= (int) $negociacao['id'] ?>/editar">Editar</a>
                                <?php if ((int) $negociacao['ativo'] === 1): ?>
                                    <form class="inline-form" method="post" action="/negociacoes/<?= (int) $negociacao['id'] ?>/desativar">
                                        <?= Csrf::field() ?>
                                        <input type="hidden" name="_redirect" value="index">
                                        <button class="button button--small button--danger" type="submit">Desativar</button>
                                    </form>
                                <?php else: ?>
                                    <form class="inline-form" method="post" action="/negociacoes/<?= (int) $negociacao['id'] ?>/ativar">
                                        <?= Csrf::field() ?>
                                        <input type="hidden" name="_redirect" value="index">
                                        <button class="button button--small" type="submit">Ativar</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($negociacoes)): ?>
                    <tr><td colspan="9" class="empty-state">Nenhuma negociacao encontrada.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
