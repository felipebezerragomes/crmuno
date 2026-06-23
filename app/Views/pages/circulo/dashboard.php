<?php

use App\Core\Csrf;
use App\Core\Permission;

$safe = static fn ($value): string => htmlspecialchars((string) ($value ?? '-'), ENT_QUOTES, 'UTF-8');
?>
<section class="page-header">
    <div>
        <h1>Círculo Munó</h1>
        <p>Pontuacao, categorias e desempenho dos participantes da carteira.</p>
    </div>
    <?php if (Permission::can('circulo.recalcular')): ?>
        <form method="post" action="/circulo/recalcular">
            <?= Csrf::field() ?>
            <button class="button" type="submit">Recalcular resumos</button>
        </form>
    <?php endif; ?>
</section>

<section class="panel">
    <div class="panel__body">
        <div class="metric-grid">
            <a class="metric-card" href="/circulo/ranking"><span>Participantes</span><strong><?= $safe($stats['participantes']) ?></strong></a>
            <a class="metric-card" href="/circulo/ranking/arquitetos"><span>Especificadores</span><strong><?= $safe($stats['arquitetos']) ?></strong></a>
            <a class="metric-card" href="/circulo/ranking/escritorios"><span>Escritórios</span><strong><?= $safe($stats['escritorios']) ?></strong></a>
            <a class="metric-card" href="/circulo/ranking"><span>Pontos válidos</span><strong><?= $safe($stats['pontos_validos']) ?></strong></a>
            <a class="metric-card" href="/circulo/lancamentos"><span>Pontos expirados</span><strong><?= $safe($stats['pontos_expirados']) ?></strong></a>
            <a class="metric-card" href="/circulo/lancamentos"><span>Lançamentos no mês</span><strong><?= $safe($stats['lancamentos_mes']) ?></strong></a>
        </div>
    </div>
</section>

<section class="toolbar">
    <a class="button button--muted" href="/circulo/ranking">Ranking geral</a>
    <a class="button button--muted" href="/circulo/lancamentos">Lançamentos</a>
    <?php if (Permission::can('circulo.lancamentos.create')): ?><a class="button" href="/circulo/lancamentos/novo">Novo lançamento</a><?php endif; ?>
    <?php if (Permission::can('circulo.regras.view')): ?><a class="button button--muted" href="/circulo/regras">Regras</a><?php endif; ?>
    <?php if (Permission::can('circulo.categorias.view')): ?><a class="button button--muted" href="/circulo/categorias">Categorias</a><?php endif; ?>
</section>

<?php foreach ([['Top especificadores', $topArquitetos, 'arquiteto'], ['Top escritórios', $topEscritorios, 'escritorio']] as [$heading, $rows, $type]): ?>
    <section class="panel">
        <div class="panel__header"><h2 class="panel__title"><?= $safe($heading) ?></h2></div>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Posição</th><th>Participante</th><th>Pontos válidos</th><th>Categoria</th><th>Extrato</th></tr></thead>
                <tbody>
                    <?php foreach ($rows as $index => $row): ?>
                        <tr>
                            <td><?= $index + 1 ?></td>
                            <td><?= $safe($row['entidade_nome']) ?></td>
                            <td><?= (int) $row['pontos_validos'] ?></td>
                            <td><?= $safe($row['categoria_nome']) ?></td>
                            <td><a href="/circulo/<?= $type === 'arquiteto' ? 'arquitetos' : 'escritorios' ?>/<?= (int) $row['entidade_id'] ?>">Abrir</a></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (empty($rows)): ?><tr><td colspan="5" class="empty-state">Nenhum participante pontuado.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
<?php endforeach; ?>
