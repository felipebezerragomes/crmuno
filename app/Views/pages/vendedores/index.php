<?php

use App\Core\Csrf;

$safe = static fn ($value): string => htmlspecialchars((string) ($value ?? '-'), ENT_QUOTES, 'UTF-8');
?>
<section class="page-header">
    <div>
        <h1>Vendedores</h1>
        <p>Base de responsaveis comerciais do CRM.</p>
    </div>
    <a class="button" href="/vendedores/novo">Novo vendedor</a>
</section>

<section class="panel">
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Nome</th>
                    <th>E-mail</th>
                    <th>Telefone</th>
                    <th>Status</th>
                    <th>Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($vendedores as $vendedor): ?>
                    <tr>
                        <td><?= $safe($vendedor['nome']) ?></td>
                        <td><?= $safe($vendedor['email']) ?></td>
                        <td><?= $safe($vendedor['telefone']) ?></td>
                        <td>
                            <span class="badge <?= (int) $vendedor['ativo'] === 1 ? 'badge--success' : 'badge--danger' ?>">
                                <?= (int) $vendedor['ativo'] === 1 ? 'Ativo' : 'Inativo' ?>
                            </span>
                        </td>
                        <td>
                            <div class="actions">
                                <a class="button button--small button--muted" href="/vendedores/<?= (int) $vendedor['id'] ?>/editar">Editar</a>
                                <?php if ((int) $vendedor['ativo'] === 1): ?>
                                    <form class="inline-form" method="post" action="/vendedores/<?= (int) $vendedor['id'] ?>/desativar">
                                        <?= Csrf::field() ?>
                                        <button class="button button--small button--danger" type="submit">Desativar</button>
                                    </form>
                                <?php else: ?>
                                    <form class="inline-form" method="post" action="/vendedores/<?= (int) $vendedor['id'] ?>/ativar">
                                        <?= Csrf::field() ?>
                                        <button class="button button--small" type="submit">Ativar</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($vendedores)): ?>
                    <tr><td colspan="5" class="empty-state">Nenhum vendedor cadastrado.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
