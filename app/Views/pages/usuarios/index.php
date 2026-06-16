<?php

use App\Core\Csrf;

$safe = static fn ($value): string => htmlspecialchars((string) ($value ?? '-'), ENT_QUOTES, 'UTF-8');
?>
<section class="page-header">
    <div>
        <h1>Usuarios</h1>
        <p>Cadastre acessos para admins, vendedores e especificadores.</p>
    </div>
    <a class="button" href="/usuarios/novo">Novo usuario</a>
</section>

<section class="panel">
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Nome</th>
                    <th>E-mail</th>
                    <th>Papel</th>
                    <th>Vendedor</th>
                    <th>Especificador</th>
                    <th>Status</th>
                    <th>Acoes</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($usuarios as $usuario): ?>
                    <tr>
                        <td><?= $safe($usuario['nome']) ?></td>
                        <td><?= $safe($usuario['email']) ?></td>
                        <td><?= $safe($usuario['papel']) ?></td>
                        <td><?= $safe($usuario['vendedor_nome'] ?? null) ?></td>
                        <td><?= $safe($usuario['arquiteto_nome'] ?? null) ?></td>
                        <td>
                            <span class="badge <?= (int) $usuario['ativo'] === 1 ? 'badge--success' : 'badge--danger' ?>">
                                <?= (int) $usuario['ativo'] === 1 ? 'Ativo' : 'Inativo' ?>
                            </span>
                        </td>
                        <td>
                            <div class="actions">
                                <a class="button button--small button--muted" href="/usuarios/<?= (int) $usuario['id'] ?>/editar">Editar</a>
                                <a class="button button--small button--muted" href="/usuarios/<?= (int) $usuario['id'] ?>/senha">Senha</a>
                                <?php if ((int) $usuario['ativo'] === 1): ?>
                                    <form class="inline-form" method="post" action="/usuarios/<?= (int) $usuario['id'] ?>/desativar">
                                        <?= Csrf::field() ?>
                                        <button class="button button--small button--danger" type="submit">Desativar</button>
                                    </form>
                                <?php else: ?>
                                    <form class="inline-form" method="post" action="/usuarios/<?= (int) $usuario['id'] ?>/ativar">
                                        <?= Csrf::field() ?>
                                        <button class="button button--small" type="submit">Ativar</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($usuarios)): ?>
                    <tr><td colspan="7" class="empty-state">Nenhum usuario cadastrado.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
