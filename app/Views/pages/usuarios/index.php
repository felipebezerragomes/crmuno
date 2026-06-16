<?php

use App\Core\Csrf;

$safe = static fn ($value): string => htmlspecialchars((string) ($value ?? '-'), ENT_QUOTES, 'UTF-8');
?>
<section class="page-header">
    <h1>Usuários</h1>
    <p>Gerencie acessos, papéis e vínculos de vendedores e especificadores.</p>
</section>

<div class="toolbar">
    <div class="muted"><?= count($usuarios) ?> usuário(s)</div>
    <a class="button" href="/usuarios/novo">Novo usuário</a>
</div>

<div class="table-wrap">
    <table class="data-table">
        <thead>
            <tr>
                <th>Nome</th>
                <th>E-mail</th>
                <th>Papel</th>
                <th>Vínculo</th>
                <th>Status</th>
                <th>Ações</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($usuarios as $usuario): ?>
                <tr>
                    <td><strong><?= $safe($usuario['nome']) ?></strong></td>
                    <td><?= $safe($usuario['email']) ?></td>
                    <td><?= $safe($usuario['papel']) ?></td>
                    <td>
                        <?php if ($usuario['papel'] === 'vendedor'): ?>
                            <?= $safe($usuario['vendedor_nome'] ?? 'Vendedor #' . $usuario['vendedor_id']) ?>
                        <?php elseif ($usuario['papel'] === 'especificador'): ?>
                            <?= $safe($usuario['arquiteto_nome'] ?? 'Especificador #' . $usuario['arquiteto_id']) ?>
                        <?php else: ?>
                            -
                        <?php endif; ?>
                    </td>
                    <td>
                        <span class="badge <?= (int) $usuario['ativo'] === 1 ? 'badge--success' : 'badge--danger' ?>">
                            <?= (int) $usuario['ativo'] === 1 ? 'Ativo' : 'Inativo' ?>
                        </span>
                    </td>
                    <td>
                        <div class="actions">
                            <a class="button button--muted button--small" href="/usuarios/<?= (int) $usuario['id'] ?>/editar">Editar</a>
                            <a class="button button--muted button--small" href="/usuarios/<?= (int) $usuario['id'] ?>/senha">Senha</a>
                            <?php if ((int) $usuario['ativo'] === 1): ?>
                                <form class="inline-form" method="post" action="/usuarios/<?= (int) $usuario['id'] ?>/desativar">
                                    <?= Csrf::field() ?>
                                    <button class="button button--danger button--small" type="submit">Desativar</button>
                                </form>
                            <?php else: ?>
                                <form class="inline-form" method="post" action="/usuarios/<?= (int) $usuario['id'] ?>/ativar">
                                    <?= Csrf::field() ?>
                                    <button class="button button--muted button--small" type="submit">Ativar</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>

            <?php if ($usuarios === []): ?>
                <tr>
                    <td colspan="6"><div class="empty-state">Nenhum usuário cadastrado.</div></td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
