<?php

use App\Core\Csrf;

$safe = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$fieldError = static fn (string $field): string => isset($errors[$field])
    ? '<div class="field-error">' . htmlspecialchars($errors[$field], ENT_QUOTES, 'UTF-8') . '</div>'
    : '';
$active = array_key_exists('ativo', $produto) ? (int) $produto['ativo'] : 1;
?>
<section class="page-header">
    <div>
        <h1><?= $safe($title) ?></h1>
        <p>Produto ou servico que pode entrar em orcamentos.</p>
    </div>
    <a class="button button--muted" href="/produtos">Voltar</a>
</section>

<section class="panel">
    <div class="panel__body">
        <form method="post" action="<?= $safe($action) ?>" class="form-grid">
            <?= Csrf::field() ?>

            <div class="form-field">
                <label for="sku">SKU</label>
                <input id="sku" name="sku" value="<?= $safe($produto['sku'] ?? '') ?>">
                <?= $fieldError('sku') ?>
            </div>

            <div class="form-field">
                <label for="nome">Nome</label>
                <input id="nome" name="nome" value="<?= $safe($produto['nome'] ?? '') ?>" required>
                <?= $fieldError('nome') ?>
            </div>

            <div class="form-field">
                <label for="categoria">Categoria</label>
                <input id="categoria" name="categoria" value="<?= $safe($produto['categoria'] ?? '') ?>">
            </div>

            <div class="form-field">
                <label for="unidade">Unidade</label>
                <input id="unidade" name="unidade" value="<?= $safe($produto['unidade'] ?? 'un') ?>" required>
                <?= $fieldError('unidade') ?>
            </div>

            <div class="form-field">
                <label for="preco_unitario">Preco unitario</label>
                <input id="preco_unitario" name="preco_unitario" inputmode="decimal" value="<?= $safe($produto['preco_unitario'] ?? '0.00') ?>" required>
                <?= $fieldError('preco_unitario') ?>
            </div>

            <div class="form-field">
                <label for="pecas_por_m2">Pecas por m2</label>
                <input id="pecas_por_m2" name="pecas_por_m2" inputmode="decimal" value="<?= $safe($produto['pecas_por_m2'] ?? '') ?>">
                <?= $fieldError('pecas_por_m2') ?>
            </div>

            <div class="form-field form-field--wide">
                <label for="descricao">Descricao</label>
                <textarea id="descricao" name="descricao"><?= $safe($produto['descricao'] ?? '') ?></textarea>
            </div>

            <label class="checkbox-field">
                <input type="hidden" name="ativo" value="0">
                <input type="checkbox" name="ativo" value="1" <?= $active === 1 ? 'checked' : '' ?>>
                Ativo
            </label>

            <div class="form-actions">
                <button class="button" type="submit">Salvar</button>
                <a class="button button--muted" href="/produtos">Cancelar</a>
            </div>
        </form>
    </div>
</section>
