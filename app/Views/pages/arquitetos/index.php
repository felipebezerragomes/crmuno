<?php

use App\Core\Csrf;

$safe = static fn ($value): string => htmlspecialchars((string) ($value ?? '-'), ENT_QUOTES, 'UTF-8');
?>
<section class="page-header">
    <h1>Especificadores</h1>
    <p>Cadastre arquitetos/especificadores e vincule cada um a um vendedor.</p>
</section>

<div class="toolbar">
    <div class="muted"><?= count($arquitetos) ?> especificador(es)</div>
    <a class="button" href="/arquitetos/novo">Novo especificador</a>
</div>

<div class="table-wrap">
    <table class="data-table">
        <thead>
            <tr>
                <th>Nome</th>
                <th>Vendedor</th>
                <th>Contato</th>
                <th>Cidade/UF</th>
                <th>Status</th>
                <th>Ações</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($arquitetos as $arquiteto): ?>
                <tr>
                    <td>
                        <strong><?= $safe($arquiteto['nome']) ?></strong>
                        <?php if (!empty($arquiteto['escritorio'])): ?>
                            <div class="muted"><?= $safe($arquiteto['escritorio']) ?></div>
                        <?php endif; ?>
                    </td>
                    <td><?= $safe($arquiteto['vendedor_nome']) ?></td>
                    <td>
                        <?= $safe($arquiteto['email']) ?>
                        <?php if (!empty($arquiteto['telefone'])): ?>
                            <div class="muted"><?= $safe($arquiteto['telefone']) ?></div>
                        <?php endif; ?>
                    </td>
                    <td><?= $safe(trim(($arquiteto['cidade'] ?? '') . '/' . ($arquiteto['uf'] ?? ''), '/')) ?></td>
                    <td>
                        <span class="badge <?= (int) $arquiteto['ativo'] === 1 ? 'badge--success' : 'badge--danger' ?>">
                            <?= (int) $arquiteto['ativo'] === 1 ? 'Ativo' : 'Inativo' ?>
                        </span>
                    </td>
                    <td>
                        <div class="actions">
                            <a class="button button--muted button--small" href="/arquitetos/<?= (int) $arquiteto['id'] ?>/editar">Editar</a>
                            <?php if ((int) $arquiteto['ativo'] === 1): ?>
                                <form class="inline-form" method="post" action="/arquitetos/<?= (int) $arquiteto['id'] ?>/desativar">
                                    <?= Csrf::field() ?>
                                    <button class="button button--danger button--small" type="submit">Desativar</button>
                                </form>
                            <?php else: ?>
                                <form class="inline-form" method="post" action="/arquitetos/<?= (int) $arquiteto['id'] ?>/ativar">
                                    <?= Csrf::field() ?>
                                    <button class="button button--muted button--small" type="submit">Ativar</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>

            <?php if ($arquitetos === []): ?>
                <tr><td colspan="6"><div class="empty-state">Nenhum especificador cadastrado.</div></td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
