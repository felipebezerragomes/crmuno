<?php

$safe = static fn ($value): string => htmlspecialchars((string) ($value ?? '-'), ENT_QUOTES, 'UTF-8');
$labels = [
    'vendedores' => 'Vendedores',
    'escritorios' => 'Escritorios',
    'arquitetos' => 'Especificadores',
    'clientes' => 'Clientes',
    'produtos' => 'Produtos',
];
$badge = static fn (string $status): string => in_array($status, ['concluido', 'preview'], true)
    ? 'badge--success'
    : (in_array($status, ['erro', 'concluido_com_erros', 'cancelado'], true) ? 'badge--danger' : '');
?>
<section class="page-header">
    <div>
        <h1>Importacoes</h1>
        <p>Uploads CSV com preview, validacao e confirmacao manual.</p>
    </div>
    <?php if ($canCreate): ?>
        <a class="button" href="/importacoes/nova">Nova importacao</a>
    <?php endif; ?>
</section>

<section class="panel">
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Tipo</th>
                    <th>Usuario</th>
                    <th>Vendedor</th>
                    <th>Status</th>
                    <th>Total</th>
                    <th>Validas</th>
                    <th>Invalidas</th>
                    <th>Importadas</th>
                    <th>Atualizadas</th>
                    <th>Ignoradas</th>
                    <th>Data</th>
                    <th>Acoes</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($importacoes as $importacao): ?>
                    <tr>
                        <td>#<?= (int) $importacao['id'] ?></td>
                        <td><?= $safe($labels[$importacao['tipo']] ?? $importacao['tipo']) ?></td>
                        <td><?= $safe($importacao['usuario_nome']) ?></td>
                        <td><?= $safe($importacao['vendedor_nome']) ?></td>
                        <td><span class="badge <?= $badge((string) $importacao['status']) ?>"><?= $safe($importacao['status']) ?></span></td>
                        <td><?= (int) $importacao['total_linhas'] ?></td>
                        <td><?= (int) $importacao['linhas_validas'] ?></td>
                        <td><?= (int) $importacao['linhas_invalidas'] ?></td>
                        <td><?= (int) $importacao['linhas_importadas'] ?></td>
                        <td><?= (int) $importacao['linhas_atualizadas'] ?></td>
                        <td><?= (int) $importacao['linhas_ignoradas'] ?></td>
                        <td><?= $safe($importacao['criado_em']) ?></td>
                        <td><a class="button button--small button--muted" href="/importacoes/<?= (int) $importacao['id'] ?>">Abrir</a></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($importacoes)): ?>
                    <tr><td colspan="13" class="empty-state">Nenhuma importacao encontrada.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
