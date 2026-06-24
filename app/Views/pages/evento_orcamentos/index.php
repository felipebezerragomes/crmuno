<?php

use App\Core\Csrf;

$safe = static fn ($value): string => htmlspecialchars((string) ($value ?? '-'), ENT_QUOTES, 'UTF-8');
$money = static fn ($value): string => 'R$ ' . number_format((float) ($value ?? 0), 2, ',', '.');
$categoryLabels = [
    'alimentacao' => 'Alimentação',
    'materiais' => 'Materiais',
    'estrutura' => 'Estrutura',
    'equipe' => 'Equipe',
    'foto_video_brindes' => 'Foto, vídeo e brindes',
    'outros' => 'Outros',
    'espaco' => 'Espaço',
    'buffet' => 'Buffet',
    'decoracao' => 'Decoração',
    'brindes' => 'Brindes',
    'transporte' => 'Transporte',
    'midia' => 'Mídia',
];
$statusLabels = ['previsto' => 'Cotado', 'aprovado' => 'Fechado', 'realizado' => 'Fechado realizado', 'cancelado' => 'Cancelado'];
?>
<section class="page-header">
    <div><h1>Custos do evento</h1><p><?= $safe($evento['nome']) ?></p></div>
    <div class="actions">
        <a class="button button--muted" href="/eventos/<?= (int) $evento['id'] ?>">Voltar</a>
        <?php if ($canCreate && $evento['status'] !== 'cancelado'): ?><a class="button" href="/eventos/<?= (int) $evento['id'] ?>/orcamento/novo">Novo custo</a><?php endif; ?>
    </div>
</section>

<section class="panel"><div class="panel__body"><div class="info-grid">
    <div class="info-item"><div class="info-item__label">Total cotado</div><div class="info-item__value"><?= $safe($money($evento['custo_previsto'])) ?></div></div>
    <div class="info-item"><div class="info-item__label">Total fechado</div><div class="info-item__value"><?= $safe($money($evento['custo_realizado'])) ?></div></div>
</div></div></section>

<section class="panel">
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>Categoria</th><th>Descricao</th><th>Fornecedor</th><th>Cotado</th><th>Fechado</th><th>Datas</th><th>Status</th><th>Status interno</th><th>Acoes</th></tr></thead>
            <tbody>
                <?php foreach ($custos as $custo): ?>
                    <tr>
                        <td><?= $safe($categoryLabels[$custo['categoria']] ?? $custo['categoria']) ?></td>
                        <td><?= $safe($custo['descricao']) ?></td>
                        <td><?= $safe($custo['fornecedor']) ?></td>
                        <td><?= $safe($money($custo['valor_previsto'])) ?></td>
                        <td><?= $safe($money($custo['valor_realizado'])) ?></td>
                        <td><?= $safe($custo['data_prevista']) ?><br><?= $safe($custo['data_realizada']) ?></td>
                        <td><span class="badge <?= in_array($custo['status'], ['aprovado', 'realizado'], true) ? 'badge--success' : ($custo['status'] === 'cancelado' ? 'badge--danger' : '') ?>"><?= $safe($statusLabels[$custo['status']] ?? $custo['status']) ?></span></td>
                        <td><?= (int) $custo['ativo'] === 1 ? 'Ativo' : 'Inativo' ?></td>
                        <td><div class="actions">
                            <?php if ($canUpdate && $evento['status'] !== 'cancelado' && $custo['status'] !== 'cancelado'): ?><a class="button button--small button--muted" href="/eventos/<?= (int) $evento['id'] ?>/orcamento/<?= (int) $custo['id'] ?>/editar">Editar</a><?php endif; ?>
                            <?php if ($canCancel && $custo['status'] !== 'cancelado'): ?><form class="inline-form" method="post" action="/eventos/<?= (int) $evento['id'] ?>/orcamento/<?= (int) $custo['id'] ?>/cancelar"><?= Csrf::field() ?><button class="button button--small button--danger" type="submit">Cancelar</button></form><?php endif; ?>
                            <?php if ($canUpdate): ?><form class="inline-form" method="post" action="/eventos/<?= (int) $evento['id'] ?>/orcamento/<?= (int) $custo['id'] ?>/<?= (int) $custo['ativo'] === 1 ? 'desativar' : 'ativar' ?>"><?= Csrf::field() ?><button class="button button--small button--muted" type="submit"><?= (int) $custo['ativo'] === 1 ? 'Desativar' : 'Ativar' ?></button></form><?php endif; ?>
                        </div></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($custos)): ?><tr><td colspan="9" class="empty-state">Nenhum custo encontrado.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
