<?php

use App\Core\Csrf;

$safe = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$error = static fn (string $field): string => isset($errors[$field]) ? '<div class="field-error">' . htmlspecialchars($errors[$field], ENT_QUOTES, 'UTF-8') . '</div>' : '';
$dateTime = static fn ($value): string => $value ? date('Y-m-d\TH:i', strtotime((string) $value)) : date('Y-m-d\TH:i');
?>
<section class="page-header"><div><h1>Novo lancamento</h1><p>Credito, debito ou ajuste administrativo.</p></div><a class="button button--muted" href="/circulo/lancamentos">Voltar</a></section>
<section class="panel"><div class="panel__body"><form method="post" action="<?= $safe($action) ?>" class="form-grid">
    <?= Csrf::field() ?>
    <div class="form-field"><label for="entidade_tipo">Tipo de participante</label><select id="entidade_tipo" name="entidade_tipo" required><option value="">Selecione</option><option value="arquiteto" <?= ($lancamento['entidade_tipo'] ?? '') === 'arquiteto' ? 'selected' : '' ?>>Especificador</option><option value="escritorio" <?= ($lancamento['entidade_tipo'] ?? '') === 'escritorio' ? 'selected' : '' ?>>Escritorio</option></select><?= $error('entidade_tipo') ?></div>
    <div class="form-field"><label for="entidade_id">Participante</label><select id="entidade_id" name="entidade_id" required><option value="">Selecione</option><optgroup label="Especificadores"><?php foreach ($arquitetos as $item): ?><option value="<?= (int) $item['id'] ?>" <?= (int) ($lancamento['entidade_id'] ?? 0) === (int) $item['id'] && ($lancamento['entidade_tipo'] ?? '') === 'arquiteto' ? 'selected' : '' ?>><?= $safe($item['nome']) ?></option><?php endforeach; ?></optgroup><optgroup label="Escritorios"><?php foreach ($escritorios as $item): ?><option value="<?= (int) $item['id'] ?>" <?= (int) ($lancamento['entidade_id'] ?? 0) === (int) $item['id'] && ($lancamento['entidade_tipo'] ?? '') === 'escritorio' ? 'selected' : '' ?>><?= $safe($item['nome']) ?></option><?php endforeach; ?></optgroup></select><?= $error('entidade_id') ?></div>
    <div class="form-field"><label for="regra_id">Regra opcional</label><select id="regra_id" name="regra_id"><option value="">Sem regra</option><?php foreach ($regras as $rule): ?><option value="<?= (int) $rule['id'] ?>" <?= (int) ($lancamento['regra_id'] ?? 0) === (int) $rule['id'] ? 'selected' : '' ?>><?= $safe($rule['nome']) ?></option><?php endforeach; ?></select><?= $error('regra_id') ?></div>
    <div class="form-field"><label for="tipo">Tipo</label><select id="tipo" name="tipo" required><?php foreach (['credito', 'debito', 'ajuste'] as $type): ?><option value="<?= $type ?>" <?= ($lancamento['tipo'] ?? 'credito') === $type ? 'selected' : '' ?>><?= $type ?></option><?php endforeach; ?></select><?= $error('tipo') ?></div>
    <div class="form-field"><label for="pontos">Pontos</label><input id="pontos" type="number" name="pontos" value="<?= $safe($lancamento['pontos'] ?? '') ?>" required><?= $error('pontos') ?></div>
    <div class="form-field"><label for="data_lancamento">Data</label><input id="data_lancamento" type="datetime-local" name="data_lancamento" value="<?= $safe($dateTime($lancamento['data_lancamento'] ?? null)) ?>" required><?= $error('data_lancamento') ?></div>
    <div class="form-field"><label for="vence_em">Vencimento</label><input id="vence_em" type="date" name="vence_em" value="<?= $safe($lancamento['vence_em'] ?? '') ?>"><?= $error('vence_em') ?></div>
    <div class="form-field form-field--wide"><label for="descricao">Descricao</label><input id="descricao" name="descricao" value="<?= $safe($lancamento['descricao'] ?? '') ?>" required><?= $error('descricao') ?></div>
    <div class="form-field form-field--wide"><label for="observacoes">Observacoes</label><textarea id="observacoes" name="observacoes"><?= $safe($lancamento['observacoes'] ?? '') ?></textarea></div>
    <div class="form-actions"><button class="button" type="submit">Salvar</button><a class="button button--muted" href="/circulo/lancamentos">Cancelar</a></div>
</form></div></section>
