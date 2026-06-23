<?php

use App\Core\Csrf;

$safe = static fn ($value): string => htmlspecialchars((string) ($value ?? '-'), ENT_QUOTES, 'UTF-8');
?>
<section class="page-header">
    <div>
        <h1>Escritórios</h1>
        <p>Carteira de escritorios vinculada aos vendedores.</p>
    </div>
    <a class="button" href="/escritorios/novo">Novo escritorio</a>
</section>

<section class="toolbar">
    <form method="get" action="/escritorios" class="search-form">
        <input name="q" value="<?= $safe($search ?? '') ?>" placeholder="Buscar por nome">
        <button class="button button--muted" type="submit">Buscar</button>
    </form>
</section>

<section class="panel">
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Nome</th>
                    <th>Vendedor</th>
                    <th>Telefone</th>
                    <th>E-mail</th>
                    <th>Cidade/UF</th>
                    <th>Especificadores</th>
                    <th>Status</th>
                    <th>Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($escritorios as $escritorio): ?>
                    <tr>
                        <td><?= $safe($escritorio['nome']) ?></td>
                        <td><?= $safe($escritorio['vendedor_nome']) ?></td>
                        <td><?= $safe($escritorio['telefone']) ?></td>
                        <td><?= $safe($escritorio['email']) ?></td>
                        <td><?= $safe(trim(($escritorio['cidade'] ?? '') . '/' . ($escritorio['uf'] ?? ''), '/')) ?></td>
                        <td><?= (int) ($escritorio['arquitetos_total'] ?? 0) ?></td>
                        <td>
                            <span class="badge <?= (int) $escritorio['ativo'] === 1 ? 'badge--success' : 'badge--danger' ?>">
                                <?= (int) $escritorio['ativo'] === 1 ? 'Ativo' : 'Inativo' ?>
                            </span>
                        </td>
                        <td>
                            <div class="actions">
                                <a class="button button--small button--muted" href="/escritorios/<?= (int) $escritorio['id'] ?>/editar">Editar</a>
                                <?php if ((int) $escritorio['ativo'] === 1): ?>
                                    <form class="inline-form" method="post" action="/escritorios/<?= (int) $escritorio['id'] ?>/desativar">
                                        <?= Csrf::field() ?>
                                        <button class="button button--small button--danger" type="submit">Desativar</button>
                                    </form>
                                <?php else: ?>
                                    <form class="inline-form" method="post" action="/escritorios/<?= (int) $escritorio['id'] ?>/ativar">
                                        <?= Csrf::field() ?>
                                        <button class="button button--small" type="submit">Ativar</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($escritorios)): ?>
                    <tr><td colspan="8" class="empty-state">Nenhum escritorio encontrado.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
