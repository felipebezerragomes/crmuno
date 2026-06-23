<section class="panel">
    <div class="panel__header"><h2 class="panel__title"><?= $safe($extractTitle) ?></h2></div>
    <div class="table-wrap"><table class="data-table">
        <thead><tr><th>Data</th><th>Origem</th><th>Regra</th><th>Descricao</th><th>Pontos</th><th>Vencimento</th><th>Status</th></tr></thead>
        <tbody>
            <?php foreach ($launches as $launch): ?>
                <?php $expired = !empty($launch['vence_em']) && $launch['vence_em'] < date('Y-m-d'); ?>
                <?php $origin = trim((string) ($launch['origem'] ?? '') . (!empty($launch['origem_tipo']) ? ' / ' . $launch['origem_tipo'] . '#' . (int) $launch['origem_id'] : '')); ?>
                <?php $via = !empty($showVia) && !empty($launch['via_arquiteto_nome']) ? ' via ' . $launch['via_arquiteto_nome'] : ''; ?>
                <tr>
                    <td><?= $safe($date($launch['data_lancamento'])) ?></td><td><?= $safe($origin) ?></td>
                    <td><?= $safe($launch['regra_nome'] ?? $launch['regra_codigo'] ?? '-') ?></td>
                    <td><?= $safe((string) $launch['descricao'] . $via) ?></td><td><?= (int) $launch['pontos'] ?></td>
                    <td><?= $safe($date($launch['vence_em'], 'd/m/Y')) ?></td>
                    <td><span class="badge <?= (int) $launch['estornado'] === 1 ? 'badge--danger' : ($expired ? 'badge--danger' : 'badge--success') ?>"><?= (int) $launch['estornado'] === 1 ? 'estornado' : ($expired ? 'expirado' : 'valido') ?></span></td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($launches)): ?><tr><td colspan="7" class="empty-state">Nenhum lancamento encontrado.</td></tr><?php endif; ?>
        </tbody>
    </table></div>
</section>
