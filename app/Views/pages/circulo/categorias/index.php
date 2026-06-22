<?php

use App\Core\Csrf;

$safe = static fn ($value): string => htmlspecialchars((string) ($value ?? '-'), ENT_QUOTES, 'UTF-8');
?>
<section class="page-header"><div><h1>Categorias do Circulo</h1><p>Faixas de classificacao por pontos validos.</p></div><a class="button" href="/circulo/categorias/nova">Nova categoria</a></section>
<section class="panel"><div class="table-wrap"><table class="data-table"><thead><tr><th>Ordem</th><th>Codigo</th><th>Nome</th><th>Pontos minimos</th><th>Pontos maximos</th><th>Status</th><th>Acoes</th></tr></thead><tbody>
<?php foreach ($categorias as $category): ?><tr><td><?= (int) $category['ordem'] ?></td><td><?= $safe($category['codigo']) ?></td><td><?= $safe($category['nome']) ?></td><td><?= (int) $category['pontos_minimos'] ?></td><td><?= $category['pontos_maximos'] === null ? 'Sem limite' : (int) $category['pontos_maximos'] ?></td><td><span class="badge <?= (int) $category['ativo'] === 1 ? 'badge--success' : 'badge--danger' ?>"><?= (int) $category['ativo'] === 1 ? 'Ativa' : 'Inativa' ?></span></td><td><div class="form-actions"><a class="button button--small button--muted" href="/circulo/categorias/<?= (int) $category['id'] ?>/editar">Editar</a><form method="post" action="/circulo/categorias/<?= (int) $category['id'] ?>/<?= (int) $category['ativo'] === 1 ? 'desativar' : 'ativar' ?>"><?= Csrf::field() ?><button class="button button--small" type="submit"><?= (int) $category['ativo'] === 1 ? 'Desativar' : 'Ativar' ?></button></form></div></td></tr><?php endforeach; ?>
<?php if (empty($categorias)): ?><tr><td colspan="7" class="empty-state">Nenhuma categoria encontrada.</td></tr><?php endif; ?>
</tbody></table></div></section>
