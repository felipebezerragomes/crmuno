<?php

use App\Core\Csrf;

$safe = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$error = static fn (string $field): string => isset($errors[$field]) ? '<div class="field-error">' . htmlspecialchars($errors[$field], ENT_QUOTES, 'UTF-8') . '</div>' : '';
?>
<section class="page-header"><div><h1><?= $safe($title) ?></h1><p>Configure a faixa de pontos e beneficios.</p></div><a class="button button--muted" href="/circulo/categorias">Voltar</a></section>
<section class="panel"><div class="panel__body"><form method="post" action="<?= $safe($action) ?>" class="form-grid"><?= Csrf::field() ?>
    <div class="form-field"><label for="codigo">Codigo</label><input id="codigo" name="codigo" value="<?= $safe($categoria['codigo'] ?? '') ?>" required><?= $error('codigo') ?></div>
    <div class="form-field"><label for="nome">Nome</label><input id="nome" name="nome" value="<?= $safe($categoria['nome'] ?? '') ?>" required><?= $error('nome') ?></div>
    <div class="form-field"><label for="pontos_minimos">Pontos minimos</label><input id="pontos_minimos" type="number" min="0" name="pontos_minimos" value="<?= $safe($categoria['pontos_minimos'] ?? 0) ?>" required><?= $error('pontos_minimos') ?></div>
    <div class="form-field"><label for="pontos_maximos">Pontos maximos</label><input id="pontos_maximos" type="number" min="0" name="pontos_maximos" value="<?= $safe($categoria['pontos_maximos'] ?? '') ?>"><?= $error('pontos_maximos') ?></div>
    <div class="form-field"><label for="ordem">Ordem</label><input id="ordem" type="number" name="ordem" value="<?= $safe($categoria['ordem'] ?? 0) ?>" required><?= $error('ordem') ?></div>
    <div class="form-field form-field--wide"><label for="descricao">Descricao</label><textarea id="descricao" name="descricao"><?= $safe($categoria['descricao'] ?? '') ?></textarea></div>
    <div class="form-field form-field--wide"><label for="beneficios">Beneficios</label><textarea id="beneficios" name="beneficios"><?= $safe($categoria['beneficios'] ?? '') ?></textarea></div>
    <label class="checkbox-field"><input type="hidden" name="ativo" value="0"><input type="checkbox" name="ativo" value="1" <?= (int) ($categoria['ativo'] ?? 1) === 1 ? 'checked' : '' ?>>Ativa</label>
    <div class="form-actions"><button class="button" type="submit">Salvar</button><a class="button button--muted" href="/circulo/categorias">Cancelar</a></div>
</form></div></section>
