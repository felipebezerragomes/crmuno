<?php

use App\Core\Csrf;

$safe = static fn ($value): string => htmlspecialchars((string) ($value ?? '-'), ENT_QUOTES, 'UTF-8');
$money = static fn ($value): string => 'R$ ' . number_format((float) ($value ?? 0), 2, ',', '.');
?>
<section class="page-header">
    <div>
        <h1>Produtos</h1>
        <p>Catálogo usado nos itens de orçamento.</p>
    </div>
    <?php if ($canManage): ?>
        <a class="button" href="/produtos/novo">Novo produto</a>
    <?php endif; ?>
</section>

<section class="toolbar">
    <form method="get" action="/produtos" class="search-form">
        <input name="q" value="<?= $safe($search ?? '') ?>" placeholder="Buscar por SKU, nome ou categoria">
        <button class="button button--muted" type="submit">Buscar</button>
    </form>
</section>

<section class="panel">
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>SKU</th>
                    <th>Nome</th>
                    <th>Categoria</th>
                    <th>Unidade</th>
                    <th>Preço unitário</th>
                    <th>Status</th>
                    <?php if ($canManage): ?><th>Ações</th><?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($produtos as $produto): ?>
                    <tr>
                        <td><?= $safe($produto['sku']) ?></td>
                        <td><?= $safe($produto['nome']) ?></td>
                        <td><?= $safe($produto['categoria']) ?></td>
                        <td><?= $safe($produto['unidade']) ?></td>
                        <td><?= $safe($money($produto['preco_unitario'])) ?></td>
                        <td>
                            <span class="badge <?= (int) $produto['ativo'] === 1 ? 'badge--success' : 'badge--danger' ?>">
                                <?= (int) $produto['ativo'] === 1 ? 'Ativo' : 'Inativo' ?>
                            </span>
                        </td>
                        <?php if ($canManage): ?>
                            <td>
                                <div class="actions">
                                    <a class="button button--small button--muted" href="/produtos/<?= (int) $produto['id'] ?>/editar">Editar</a>
                                    <?php if ((int) $produto['ativo'] === 1): ?>
                                        <form class="inline-form" method="post" action="/produtos/<?= (int) $produto['id'] ?>/desativar">
                                            <?= Csrf::field() ?>
                                            <button class="button button--small button--danger" type="submit">Desativar</button>
                                        </form>
                                    <?php else: ?>
                                        <form class="inline-form" method="post" action="/produtos/<?= (int) $produto['id'] ?>/ativar">
                                            <?= Csrf::field() ?>
                                            <button class="button button--small" type="submit">Ativar</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($produtos)): ?>
                    <tr><td colspan="<?= $canManage ? 7 : 6 ?>" class="empty-state">Nenhum produto encontrado.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
