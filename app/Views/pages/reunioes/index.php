<?php

use App\Core\Csrf;

$safe = static fn ($value): string => htmlspecialchars((string) ($value ?? '-'), ENT_QUOTES, 'UTF-8');
$statusLabels = ['agendada' => 'Agendada', 'realizada' => 'Realizada', 'cancelada' => 'Cancelada', 'remarcada' => 'Remarcada'];
$resultLabels = ['pendente' => 'Pendente', 'produtiva' => 'Produtiva', 'sem_avanco' => 'Sem avanço', 'reagendar' => 'Reagendar', 'oportunidade' => 'Oportunidade', 'outro' => 'Outro'];
?>
<section class="page-header">
    <div>
        <h1>Reuniões</h1>
        <p>Agenda e resultado das reuniões comerciais.</p>
    </div>
    <a class="button" href="/reunioes/nova">Nova reunião</a>
</section>

<section class="toolbar">
    <form method="get" action="/reunioes" class="search-form search-form--wide">
        <input name="q" value="<?= $safe($filters['q'] ?? '') ?>" placeholder="Buscar por título, cliente ou negociação">
        <select name="status" aria-label="Status">
            <option value="">Todos os status</option>
            <?php foreach (['agendada', 'realizada', 'cancelada', 'remarcada'] as $status): ?>
                <option value="<?= $safe($status) ?>" <?= ($filters['status'] ?? '') === $status ? 'selected' : '' ?>><?= $safe($statusLabels[$status]) ?></option>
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
                    <th>Título</th>
                    <th>Data</th>
                    <th>Formato</th>
                    <th>Cliente</th>
                    <th>Especificador</th>
                    <th>Negociação</th>
                    <th>Status</th>
                    <th>Resultado</th>
                    <th>Vendedor</th>
                    <th>Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($reunioes as $reuniao): ?>
                    <tr>
                        <td><a href="/reunioes/<?= (int) $reuniao['id'] ?>"><?= $safe($reuniao['titulo']) ?></a></td>
                        <td><?= $safe($reuniao['data_reuniao']) ?></td>
                        <td><?= $safe($reuniao['formato']) ?></td>
                        <td><?= $safe($reuniao['cliente_nome']) ?></td>
                        <td><?= $safe($reuniao['arquiteto_nome']) ?></td>
                        <td>
                            <?php if ($reuniao['negociacao_id']): ?>
                                <a href="/negociacoes/<?= (int) $reuniao['negociacao_id'] ?>"><?= $safe($reuniao['negociacao_titulo']) ?></a>
                            <?php else: ?>
                                <?= $safe(null) ?>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge <?= $reuniao['status'] === 'realizada' ? 'badge--success' : ($reuniao['status'] === 'cancelada' ? 'badge--danger' : '') ?>">
                                <?= $safe($statusLabels[$reuniao['status']] ?? $reuniao['status']) ?>
                            </span>
                        </td>
                        <td><?= $safe($resultLabels[$reuniao['resultado']] ?? $reuniao['resultado']) ?></td>
                        <td><?= $safe($reuniao['vendedor_nome']) ?></td>
                        <td>
                            <div class="actions">
                                <a class="button button--small button--muted" href="/reunioes/<?= (int) $reuniao['id'] ?>">Ver</a>
                                <a class="button button--small button--muted" href="/reunioes/<?= (int) $reuniao['id'] ?>/editar">Editar</a>
                                <?php if (!in_array($reuniao['status'], ['realizada', 'cancelada'], true)): ?>
                                    <form class="inline-form" method="post" action="/reunioes/<?= (int) $reuniao['id'] ?>/realizar">
                                        <?= Csrf::field() ?>
                                        <button class="button button--small" type="submit">Realizar</button>
                                    </form>
                                    <form class="inline-form" method="post" action="/reunioes/<?= (int) $reuniao['id'] ?>/cancelar">
                                        <?= Csrf::field() ?>
                                        <button class="button button--small button--danger" type="submit">Cancelar</button>
                                    </form>
                                <?php endif; ?>
                                <?php if ((int) $reuniao['ativo'] === 1): ?>
                                    <form class="inline-form" method="post" action="/reunioes/<?= (int) $reuniao['id'] ?>/desativar">
                                        <?= Csrf::field() ?>
                                        <button class="button button--small button--danger" type="submit">Desativar</button>
                                    </form>
                                <?php else: ?>
                                    <form class="inline-form" method="post" action="/reunioes/<?= (int) $reuniao['id'] ?>/ativar">
                                        <?= Csrf::field() ?>
                                        <button class="button button--small" type="submit">Ativar</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($reunioes)): ?>
                    <tr><td colspan="10" class="empty-state">Nenhuma reunião encontrada.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
