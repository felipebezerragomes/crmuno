<?php

use App\Core\Csrf;

$safe = static fn ($value): string => htmlspecialchars((string) ($value ?? '-'), ENT_QUOTES, 'UTF-8');
?>
<section class="page-header"><div><h1>Regras do Círculo</h1><p>Configuração da pontuação manual e automática.</p></div><a class="button" href="/circulo/regras/nova">Nova regra</a></section>
<section class="panel"><div class="table-wrap"><table class="data-table"><thead><tr><th>Código</th><th>Nome</th><th>Origem</th><th>Entidade</th><th>Cálculo</th><th>Pontos</th><th>Percentual</th><th>Validade</th><th>Automático</th><th>Status</th><th>Ações</th></tr></thead><tbody>
<?php foreach ($regras as $rule): ?><tr>
    <td><?= $safe($rule['codigo']) ?></td><td><?= $safe($rule['nome']) ?></td><td><?= $safe($rule['origem']) ?></td><td><?= $safe($rule['entidade_tipo']) ?></td><td><?= $safe($rule['tipo_pontuacao']) ?></td><td><?= (int) $rule['pontos'] ?></td><td><?= $safe($rule['percentual_valor']) ?></td><td><?= $safe($rule['validade_dias']) ?></td><td><?= (int) $rule['automatico'] === 1 ? 'Sim' : 'Não' ?></td><td><span class="badge <?= (int) $rule['ativo'] === 1 ? 'badge--success' : 'badge--danger' ?>"><?= (int) $rule['ativo'] === 1 ? 'Ativa' : 'Inativa' ?></span></td>
    <td><div class="form-actions"><a class="button button--small button--muted" href="/circulo/regras/<?= (int) $rule['id'] ?>/editar">Editar</a><form method="post" action="/circulo/regras/<?= (int) $rule['id'] ?>/<?= (int) $rule['ativo'] === 1 ? 'desativar' : 'ativar' ?>"><?= Csrf::field() ?><button class="button button--small" type="submit"><?= (int) $rule['ativo'] === 1 ? 'Desativar' : 'Ativar' ?></button></form></div></td>
</tr><?php endforeach; ?>
<?php if (empty($regras)): ?><tr><td colspan="11" class="empty-state">Nenhuma regra encontrada.</td></tr><?php endif; ?>
</tbody></table></div></section>
