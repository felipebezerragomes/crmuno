<?php

use App\Core\Csrf;

$safe = static fn ($value): string => htmlspecialchars((string) ($value ?? '-'), ENT_QUOTES, 'UTF-8');
?>
<section class="page-header">
    <div>
        <h1>Clientes</h1>
        <p>Clientes vinculados a vendedor e especificador da carteira.</p>
    </div>
    <a class="button" href="/clientes/novo">Novo cliente</a>
</section>

<section class="toolbar">
    <form method="get" action="/clientes" class="search-form">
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
                    <th>Especificador</th>
                    <th>Telefone</th>
                    <th>E-mail</th>
                    <th>Cidade/UF</th>
                    <th>Origem</th>
                    <th>Status</th>
                    <th>Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($clientes as $cliente): ?>
                    <tr>
                        <td><?= $safe($cliente['nome']) ?></td>
                        <td><?= $safe($cliente['vendedor_nome']) ?></td>
                        <td><?= $safe($cliente['arquiteto_nome']) ?></td>
                        <td><?= $safe($cliente['telefone']) ?></td>
                        <td><?= $safe($cliente['email']) ?></td>
                        <td><?= $safe(trim(($cliente['cidade'] ?? '') . '/' . ($cliente['uf'] ?? ''), '/')) ?></td>
                        <td><?= $safe($cliente['origem']) ?></td>
                        <td>
                            <span class="badge <?= (int) $cliente['ativo'] === 1 ? 'badge--success' : 'badge--danger' ?>">
                                <?= (int) $cliente['ativo'] === 1 ? 'Ativo' : 'Inativo' ?>
                            </span>
                        </td>
                        <td>
                            <div class="actions">
                                <a class="button button--small button--muted" href="/clientes/<?= (int) $cliente['id'] ?>/editar">Editar</a>
                                <?php if ((int) $cliente['ativo'] === 1): ?>
                                    <form class="inline-form" method="post" action="/clientes/<?= (int) $cliente['id'] ?>/desativar">
                                        <?= Csrf::field() ?>
                                        <button class="button button--small button--danger" type="submit">Desativar</button>
                                    </form>
                                <?php else: ?>
                                    <form class="inline-form" method="post" action="/clientes/<?= (int) $cliente['id'] ?>/ativar">
                                        <?= Csrf::field() ?>
                                        <button class="button button--small" type="submit">Ativar</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($clientes)): ?>
                    <tr><td colspan="9" class="empty-state">Nenhum cliente encontrado.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
