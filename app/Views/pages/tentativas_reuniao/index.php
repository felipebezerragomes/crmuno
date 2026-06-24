<?php

use App\Core\Csrf;

$safe = static fn ($value): string => htmlspecialchars((string) ($value ?? '-'), ENT_QUOTES, 'UTF-8');
$responseLabels = [
    'sem_resposta' => 'Pendente',
    'aceitou' => 'Positiva',
    'recusou' => 'Negativa',
    'remarcar' => 'Pendente / remarcar',
    'outro' => 'Pendente / outro',
];
?>
<section class="page-header">
    <div>
        <h1>Tentativas de reunião</h1>
        <p>Registros de contato para agendar ou confirmar reunioes.</p>
    </div>
    <a class="button" href="/tentativas-reuniao/nova">Nova tentativa</a>
</section>

<section class="toolbar">
    <form method="get" action="/tentativas-reuniao" class="search-form search-form--wide">
        <input name="q" value="<?= $safe($filters['q'] ?? '') ?>" placeholder="Buscar por objetivo, cliente ou negociação">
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
                    <th>Data</th>
                    <th>Meio</th>
                    <th>Cliente</th>
                    <th>Especificador</th>
                    <th>Negociação</th>
                    <th>Resposta</th>
                    <th>Vendedor</th>
                    <th>Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($tentativas as $tentativa): ?>
                    <tr>
                        <td><?= $safe($tentativa['data_tentativa']) ?></td>
                        <td><?= $safe($tentativa['meio']) ?></td>
                        <td><?= $safe($tentativa['cliente_nome']) ?></td>
                        <td><?= $safe($tentativa['arquiteto_nome']) ?></td>
                        <td>
                            <?php if ($tentativa['negociacao_id']): ?>
                                <a href="/negociacoes/<?= (int) $tentativa['negociacao_id'] ?>"><?= $safe($tentativa['negociacao_titulo']) ?></a>
                            <?php else: ?>
                                <?= $safe(null) ?>
                            <?php endif; ?>
                        </td>
                        <td><?= $safe($responseLabels[$tentativa['resposta']] ?? $tentativa['resposta']) ?></td>
                        <td><?= $safe($tentativa['vendedor_nome']) ?></td>
                        <td>
                            <div class="actions">
                                <a class="button button--small button--muted" href="/tentativas-reuniao/<?= (int) $tentativa['id'] ?>/editar">Editar</a>
                                <?php if ((int) $tentativa['ativo'] === 1): ?>
                                    <form class="inline-form" method="post" action="/tentativas-reuniao/<?= (int) $tentativa['id'] ?>/desativar">
                                        <?= Csrf::field() ?>
                                        <button class="button button--small button--danger" type="submit">Desativar</button>
                                    </form>
                                <?php else: ?>
                                    <form class="inline-form" method="post" action="/tentativas-reuniao/<?= (int) $tentativa['id'] ?>/ativar">
                                        <?= Csrf::field() ?>
                                        <button class="button button--small" type="submit">Ativar</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($tentativas)): ?>
                    <tr><td colspan="8" class="empty-state">Nenhuma tentativa encontrada.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
