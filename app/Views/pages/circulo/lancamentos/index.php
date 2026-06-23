<?php

use App\Core\Csrf;

$safe = static fn ($value): string => htmlspecialchars((string) ($value ?? '-'), ENT_QUOTES, 'UTF-8');
$date = static fn ($value, string $format = 'd/m/Y H:i'): string => $value ? date($format, strtotime((string) $value)) : '-';
?>
<section class="page-header">
    <div><h1>Lancamentos do Circulo</h1><p>Ledger de creditos, debitos, ajustes, estornos e expiracoes.</p></div>
    <?php if ($canCreate): ?><a class="button" href="/circulo/lancamentos/novo">Novo lancamento</a><?php endif; ?>
</section>
<section class="toolbar"><form method="get" action="/circulo/lancamentos" class="search-form search-form--wide">
    <input name="q" value="<?= $safe($filters['q'] ?? '') ?>" placeholder="Buscar participante ou descricao">
    <select name="entidade_tipo"><option value="">Todos os participantes</option><option value="arquiteto" <?= ($filters['entidade_tipo'] ?? '') === 'arquiteto' ? 'selected' : '' ?>>Especificadores</option><option value="escritorio" <?= ($filters['entidade_tipo'] ?? '') === 'escritorio' ? 'selected' : '' ?>>Escritorios</option></select>
    <select name="tipo"><option value="">Todos os tipos</option><?php foreach (['credito', 'debito', 'ajuste', 'estorno', 'expiracao'] as $type): ?><option value="<?= $type ?>" <?= ($filters['tipo'] ?? '') === $type ? 'selected' : '' ?>><?= $type ?></option><?php endforeach; ?></select>
    <button class="button button--muted" type="submit">Filtrar</button>
</form></section>
<section class="panel"><div class="table-wrap"><table class="data-table">
    <thead><tr><th>Data</th><th>Entidade</th><th>Vendedor</th><th>Tipo</th><th>Origem</th><th>Regra</th><th>Descricao</th><th>Pontos</th><th>Vencimento</th><th>Status</th><th>Acoes</th></tr></thead>
    <tbody>
        <?php foreach ($lancamentos as $launch): ?>
            <?php $origin = trim((string) ($launch['origem'] ?? '') . (!empty($launch['origem_tipo']) ? ' / ' . $launch['origem_tipo'] . '#' . (int) $launch['origem_id'] : '')); ?>
            <tr>
                <td><?= $safe($date($launch['data_lancamento'])) ?></td>
                <td><a href="/circulo/<?= $launch['entidade_tipo'] === 'arquiteto' ? 'arquitetos' : 'escritorios' ?>/<?= (int) $launch['entidade_id'] ?>"><?= $safe($launch['entidade_nome']) ?></a></td>
                <td><?= $safe($launch['vendedor_nome']) ?></td><td><?= $safe($launch['tipo']) ?></td><td><?= $safe($origin) ?></td>
                <td><?= $safe($launch['regra_nome'] ?? $launch['regra_codigo'] ?? '-') ?></td>
                <td><?= $safe($launch['descricao']) ?></td><td><strong><?= (int) $launch['pontos'] ?></strong></td><td><?= $safe($date($launch['vence_em'], 'd/m/Y')) ?></td>
                <td><span class="badge <?= (int) $launch['estornado'] === 1 ? 'badge--danger' : 'badge--success' ?>"><?= (int) $launch['estornado'] === 1 ? 'estornado' : 'ativo' ?></span></td>
                <td>
                    <?php if ($canReverse && (int) $launch['estornado'] !== 1 && $launch['tipo'] !== 'estorno'): ?>
                        <form method="post" action="/circulo/lancamentos/<?= (int) $launch['id'] ?>/estornar" class="inline-form">
                            <?= Csrf::field() ?><input name="motivo_estorno" placeholder="Motivo" required><button class="button button--small button--danger" type="submit">Estornar</button>
                        </form>
                    <?php else: ?>-<?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (empty($lancamentos)): ?><tr><td colspan="11" class="empty-state">Nenhum lancamento encontrado.</td></tr><?php endif; ?>
    </tbody>
</table></div></section>
