<?php

use App\Core\Csrf;

$safe = static fn ($value): string => htmlspecialchars((string) ($value ?? '-'), ENT_QUOTES, 'UTF-8');
?>
<section class="page-header">
    <div>
        <h1>Especificadores</h1>
        <p>Arquitetos e especificadores vinculados a vendedores e escritorios.</p>
    </div>
    <a class="button" href="/arquitetos/novo">Novo especificador</a>
</section>

<section class="panel">
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Nome</th>
                    <th>Vendedor</th>
                    <th>Escritorio</th>
                    <th>Telefone</th>
                    <th>E-mail</th>
                    <th>Cidade/UF</th>
                    <th>Status</th>
                    <th>Acoes</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($arquitetos as $arquiteto): ?>
                    <tr>
                        <td><?= $safe($arquiteto['nome']) ?></td>
                        <td><?= $safe($arquiteto['vendedor_nome']) ?></td>
                        <td><?= $safe($arquiteto['escritorio_nome'] ?? $arquiteto['escritorio'] ?? null) ?></td>
                        <td><?= $safe($arquiteto['telefone']) ?></td>
                        <td><?= $safe($arquiteto['email']) ?></td>
                        <td><?= $safe(trim(($arquiteto['cidade'] ?? '') . '/' . ($arquiteto['uf'] ?? ''), '/')) ?></td>
                        <td>
                            <span class="badge <?= (int) $arquiteto['ativo'] === 1 ? 'badge--success' : 'badge--danger' ?>">
                                <?= (int) $arquiteto['ativo'] === 1 ? 'Ativo' : 'Inativo' ?>
                            </span>
                        </td>
                        <td>
                            <div class="actions">
                                <a class="button button--small button--muted" href="/arquitetos/<?= (int) $arquiteto['id'] ?>/editar">Editar</a>
                                <?php if ((int) $arquiteto['ativo'] === 1): ?>
                                    <form class="inline-form" method="post" action="/arquitetos/<?= (int) $arquiteto['id'] ?>/desativar">
                                        <?= Csrf::field() ?>
                                        <button class="button button--small button--danger" type="submit">Desativar</button>
                                    </form>
                                <?php else: ?>
                                    <form class="inline-form" method="post" action="/arquitetos/<?= (int) $arquiteto['id'] ?>/ativar">
                                        <?= Csrf::field() ?>
                                        <button class="button button--small" type="submit">Ativar</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($arquitetos)): ?>
                    <tr><td colspan="8" class="empty-state">Nenhum especificador encontrado.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
