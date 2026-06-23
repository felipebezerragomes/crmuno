<?php

use App\Core\Csrf;

$safe = static fn ($value): string => htmlspecialchars((string) ($value ?? '-'), ENT_QUOTES, 'UTF-8');
?>
<section class="page-header">
    <div>
        <h1>Etapas do funil</h1>
        <p>Ordem, cor e ativação das etapas comerciais.</p>
    </div>
    <div class="actions">
        <a class="button button--muted" href="/funil">Voltar ao funil</a>
        <a class="button" href="/funil/etapas/nova">Nova etapa</a>
    </div>
</section>

<section class="panel">
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Ordem</th>
                    <th>Etapa</th>
                    <th>Código</th>
                    <th>Cor</th>
                    <th>Fixa</th>
                    <th>Status</th>
                    <th>Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($etapas as $etapa): ?>
                    <tr>
                        <td><?= (int) $etapa['ordem'] ?></td>
                        <td><?= $safe($etapa['nome']) ?></td>
                        <td><?= $safe($etapa['codigo']) ?></td>
                        <td>
                            <span class="color-chip" style="--stage-color: <?= $safe($etapa['cor'] ?? '#1c1b19') ?>"></span>
                            <?= $safe($etapa['cor']) ?>
                        </td>
                        <td><?= (int) $etapa['fixa'] === 1 ? 'Sim' : 'Não' ?></td>
                        <td>
                            <span class="badge <?= (int) $etapa['ativo'] === 1 ? 'badge--success' : 'badge--danger' ?>">
                                <?= (int) $etapa['ativo'] === 1 ? 'Ativa' : 'Inativa' ?>
                            </span>
                        </td>
                        <td>
                            <div class="actions">
                                <a class="button button--small button--muted" href="/funil/etapas/<?= (int) $etapa['id'] ?>/editar">Editar</a>
                                <?php if ((int) $etapa['ativo'] === 1): ?>
                                    <form class="inline-form" method="post" action="/funil/etapas/<?= (int) $etapa['id'] ?>/desativar">
                                        <?= Csrf::field() ?>
                                        <button class="button button--small button--danger" type="submit">Desativar</button>
                                    </form>
                                <?php else: ?>
                                    <form class="inline-form" method="post" action="/funil/etapas/<?= (int) $etapa['id'] ?>/ativar">
                                        <?= Csrf::field() ?>
                                        <button class="button button--small" type="submit">Ativar</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($etapas)): ?>
                    <tr><td colspan="7" class="empty-state">Nenhuma etapa encontrada.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
