<?php

use App\Core\Csrf;
use App\Core\Permission;

$safe = static fn ($value): string => htmlspecialchars((string) ($value ?? '-'), ENT_QUOTES, 'UTF-8');
$date = static fn ($value, string $format = 'd/m/Y H:i'): string => $value ? date($format, strtotime((string) $value)) : '-';
?>
<section class="page-header">
    <div><h1><?= $safe($entity['nome']) ?></h1><p>Extrato de pontos do escritório.</p></div>
    <div class="form-actions">
        <?php if (Permission::can('circulo.recalcular')): ?>
            <form method="post" action="/circulo/escritorios/<?= (int) $entity['id'] ?>/recalcular"><?= Csrf::field() ?><button class="button" type="submit">Recalcular</button></form>
        <?php endif; ?>
        <a class="button button--muted" href="/circulo/ranking/escritorios">Voltar</a>
    </div>
</section>
<section class="panel"><div class="panel__body"><div class="info-grid">
    <div class="info-item"><div class="info-item__label">Vendedor</div><div class="info-item__value"><?= $safe($entity['vendedor_nome']) ?></div></div>
    <div class="info-item"><div class="info-item__label">Categoria</div><div class="info-item__value"><?= $safe($summary['categoria_nome']) ?></div></div>
    <div class="info-item"><div class="info-item__label">Pontos válidos</div><div class="info-item__value"><?= (int) $summary['pontos_validos'] ?></div></div>
    <div class="info-item"><div class="info-item__label">Pontos totais</div><div class="info-item__value"><?= (int) $summary['pontos_total'] ?></div></div>
    <div class="info-item"><div class="info-item__label">Pontos expirados</div><div class="info-item__value"><?= (int) $summary['pontos_expirados'] ?></div></div>
</div></div></section>
<section class="panel"><div class="panel__header"><h2 class="panel__title">Especificadores vinculados</h2></div><div class="table-wrap"><table class="data-table">
    <thead><tr><th>Nome</th><th>Cidade</th><th>Extrato</th></tr></thead><tbody>
        <?php foreach ($architects as $architect): ?><tr><td><?= $safe($architect['nome']) ?></td><td><?= $safe($architect['cidade']) ?></td><td><a href="/circulo/arquitetos/<?= (int) $architect['id'] ?>">Abrir</a></td></tr><?php endforeach; ?>
        <?php if (empty($architects)): ?><tr><td colspan="3" class="empty-state">Nenhum especificador vinculado.</td></tr><?php endif; ?>
    </tbody>
</table></div></section>
<?php $extractTitle = 'Lançamentos do escritório e especificadores vinculados'; $showVia = true; require __DIR__ . '/extrato_lancamentos.php'; ?>
