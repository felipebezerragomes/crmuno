<?php

use App\Core\Csrf;

$safe = static fn ($value): string => htmlspecialchars((string) ($value ?? '-'), ENT_QUOTES, 'UTF-8');
?>
<section class="page-header">
    <div>
        <h1>Atividades</h1>
        <p>Tarefas e acompanhamentos comerciais da carteira.</p>
    </div>
    <a class="button" href="/atividades/nova">Nova atividade</a>
</section>

<section class="toolbar">
    <form method="get" action="/atividades" class="search-form search-form--wide">
        <input name="q" value="<?= $safe($filters['q'] ?? '') ?>" placeholder="Buscar por titulo, cliente ou negociacao">
        <select name="status" aria-label="Status">
            <option value="">Todos os status</option>
            <?php foreach (['pendente' => 'Pendentes', 'realizada' => 'Realizadas', 'cancelada' => 'Canceladas'] as $value => $label): ?>
                <option value="<?= $safe($value) ?>" <?= ($filters['status'] ?? '') === $value ? 'selected' : '' ?>><?= $safe($label) ?></option>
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
                    <th>Tipo</th>
                    <th>Cliente</th>
                    <th>Especificador</th>
                    <th>Negociacao</th>
                    <th>Vendedor</th>
                    <th>Prioridade</th>
                    <th>Prevista</th>
                    <th>Status</th>
                    <th>Acoes</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($atividades as $atividade): ?>
                    <tr>
                        <td><?= $safe($atividade['titulo']) ?></td>
                        <td><?= $safe($atividade['tipo']) ?></td>
                        <td><?= $safe($atividade['cliente_nome']) ?></td>
                        <td><?= $safe($atividade['arquiteto_nome']) ?></td>
                        <td>
                            <?php if ($atividade['negociacao_id']): ?>
                                <a href="/negociacoes/<?= (int) $atividade['negociacao_id'] ?>"><?= $safe($atividade['negociacao_titulo']) ?></a>
                            <?php else: ?>
                                <?= $safe(null) ?>
                            <?php endif; ?>
                        </td>
                        <td><?= $safe($atividade['vendedor_nome']) ?></td>
                        <td><?= $safe($atividade['prioridade']) ?></td>
                        <td><?= $safe($atividade['data_prevista']) ?></td>
                        <td>
                            <span class="badge <?= $atividade['status'] === 'realizada' ? 'badge--success' : ($atividade['status'] === 'cancelada' ? 'badge--danger' : '') ?>">
                                <?= $safe($atividade['status']) ?>
                            </span>
                            <?php if ((int) $atividade['ativo'] !== 1): ?>
                                <span class="badge badge--danger">Inativa</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="actions">
                                <a class="button button--small button--muted" href="/atividades/<?= (int) $atividade['id'] ?>/editar">Editar</a>
                                <?php if ($atividade['status'] === 'pendente'): ?>
                                    <form class="inline-form" method="post" action="/atividades/<?= (int) $atividade['id'] ?>/realizar">
                                        <?= Csrf::field() ?>
                                        <button class="button button--small" type="submit">Realizar</button>
                                    </form>
                                <?php endif; ?>
                                <?php if ($atividade['status'] !== 'cancelada'): ?>
                                    <form class="inline-form" method="post" action="/atividades/<?= (int) $atividade['id'] ?>/cancelar">
                                        <?= Csrf::field() ?>
                                        <button class="button button--small button--danger" type="submit">Cancelar</button>
                                    </form>
                                <?php endif; ?>
                                <?php if ((int) $atividade['ativo'] === 1): ?>
                                    <form class="inline-form" method="post" action="/atividades/<?= (int) $atividade['id'] ?>/desativar">
                                        <?= Csrf::field() ?>
                                        <button class="button button--small button--danger" type="submit">Desativar</button>
                                    </form>
                                <?php else: ?>
                                    <form class="inline-form" method="post" action="/atividades/<?= (int) $atividade['id'] ?>/ativar">
                                        <?= Csrf::field() ?>
                                        <button class="button button--small" type="submit">Ativar</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($atividades)): ?>
                    <tr><td colspan="10" class="empty-state">Nenhuma atividade encontrada.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
