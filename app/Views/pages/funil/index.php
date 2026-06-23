<?php

use App\Core\Csrf;

$safe = static fn ($value): string => htmlspecialchars((string) ($value ?? '-'), ENT_QUOTES, 'UTF-8');
$money = static fn ($value): string => 'R$ ' . number_format((float) ($value ?? 0), 2, ',', '.');
?>
<section class="page-header">
    <div>
        <h1>Funil</h1>
        <p>Negociações organizadas por etapa comercial.</p>
    </div>
    <div class="actions">
        <?php if ($canManageEtapas): ?>
            <a class="button button--muted" href="/funil/etapas">Etapas</a>
        <?php endif; ?>
        <a class="button" href="/negociacoes/nova">Nova negociação</a>
    </div>
</section>

<section class="panel">
    <div class="panel__body">
        <div class="metric-grid">
            <a class="metric-card" href="/negociacoes?status=aberta">
                <span>Abertas</span>
                <strong><?= $safe($stats['abertas'] ?? 0) ?></strong>
            </a>
            <a class="metric-card" href="/negociacoes?status=aberta">
                <span>Valor aberto</span>
                <strong class="metric-card__money"><?= $safe($money($stats['valor_aberto'] ?? 0)) ?></strong>
            </a>
            <a class="metric-card" href="/negociacoes?status=ganha">
                <span>Ganhas</span>
                <strong><?= $safe($stats['ganhas'] ?? 0) ?></strong>
            </a>
            <a class="metric-card" href="/negociacoes?status=perdida">
                <span>Perdidas</span>
                <strong><?= $safe($stats['perdidas'] ?? 0) ?></strong>
            </a>
        </div>
    </div>
</section>

<section class="funil-board" aria-label="Quadro do funil">
    <?php foreach ($columns as $column): ?>
        <?php
            $etapa = $column['etapa'];
            $negociacoes = $column['negociacoes'];
            $isFinal = in_array($etapa['codigo'], ['ganho', 'perdido'], true);
        ?>
        <article class="funil-column">
            <header class="funil-column__header">
                <div>
                    <h2>
                        <span class="stage-dot" style="--stage-color: <?= $safe($etapa['cor'] ?? '#1c1b19') ?>"></span>
                        <?= $safe($etapa['nome']) ?>
                    </h2>
                    <p><?= count($negociacoes) ?> <?= count($negociacoes) === 1 ? 'negociação' : 'negociações' ?></p>
                </div>
                <strong><?= $safe($money($column['valor'])) ?></strong>
            </header>

            <div class="funil-column__body">
                <?php foreach ($negociacoes as $negociacao): ?>
                    <article class="deal-card">
                        <div class="deal-card__top">
                            <a href="/negociacoes/<?= (int) $negociacao['id'] ?>"><?= $safe($negociacao['titulo']) ?></a>
                            <span class="badge <?= $negociacao['status'] === 'ganha' ? 'badge--success' : ($negociacao['status'] === 'perdida' ? 'badge--danger' : '') ?>">
                                <?= $safe($negociacao['status']) ?>
                            </span>
                        </div>
                        <div class="deal-card__meta"><?= $safe($negociacao['cliente_nome']) ?> · <?= $safe($negociacao['vendedor_nome']) ?></div>
                        <div class="deal-card__value"><?= $safe($money($negociacao['valor_estimado'] ?? 0)) ?></div>
                        <div class="deal-card__meta"><?= (int) $negociacao['probabilidade'] ?>% · <?= $safe($negociacao['temperatura']) ?></div>

                        <?php if ($negociacao['status'] === 'aberta'): ?>
                            <form class="deal-card__stage" method="post" action="/negociacoes/<?= (int) $negociacao['id'] ?>/etapa">
                                <?= Csrf::field() ?>
                                <input type="hidden" name="_redirect" value="funil">
                                <select name="etapa_id" aria-label="Mudar etapa">
                                    <?php foreach ($etapasAbertas as $etapaAberta): ?>
                                        <option value="<?= (int) $etapaAberta['id'] ?>" <?= (int) $negociacao['etapa_id'] === (int) $etapaAberta['id'] ? 'selected' : '' ?>>
                                            <?= $safe($etapaAberta['nome']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <button class="button button--small button--muted" type="submit">Mover</button>
                            </form>
                            <?php if (!$isFinal): ?>
                                <div class="deal-card__actions">
                                    <form method="post" action="/negociacoes/<?= (int) $negociacao['id'] ?>/ganhar">
                                        <?= Csrf::field() ?>
                                        <input type="hidden" name="_redirect" value="funil">
                                        <button class="button button--small" type="submit">Ganhar</button>
                                    </form>
                                    <form method="post" action="/negociacoes/<?= (int) $negociacao['id'] ?>/perder">
                                        <?= Csrf::field() ?>
                                        <input type="hidden" name="_redirect" value="funil">
                                        <input name="motivo_perda" placeholder="Motivo da perda" required>
                                        <button class="button button--small button--danger" type="submit">Perder</button>
                                    </form>
                                </div>
                            <?php endif; ?>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>

                <?php if (empty($negociacoes)): ?>
                    <div class="empty-state">Sem negociações nesta etapa.</div>
                <?php endif; ?>
            </div>
        </article>
    <?php endforeach; ?>
</section>
