<?php

use App\Core\Csrf;

$safe = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$fieldError = static fn (string $field): string => isset($errors[$field])
    ? '<div class="field-error">' . htmlspecialchars($errors[$field], ENT_QUOTES, 'UTF-8') . '</div>'
    : '';
?>
<section class="page-header">
    <div>
        <h1><?= $safe($title) ?></h1>
        <p>Altere o item enquanto o orçamento ainda está em rascunho.</p>
    </div>
    <a class="button button--muted" href="/orcamentos/<?= (int) $orcamentoId ?>">Voltar</a>
</section>

<section class="panel">
    <div class="panel__body">
        <form method="post" action="<?= $safe($action) ?>" class="form-grid" data-item-form>
            <?= Csrf::field() ?>

            <div class="form-field">
                <label for="produto_id">Produto</label>
                <select id="produto_id" name="produto_id" data-product-select>
                    <option value="">Item manual</option>
                    <?php foreach ($produtos as $produto): ?>
                        <option
                            value="<?= (int) $produto['id'] ?>"
                            data-nome="<?= $safe($produto['nome']) ?>"
                            data-unidade="<?= $safe($produto['unidade']) ?>"
                            data-preco="<?= $safe($produto['preco_unitario']) ?>"
                            <?= (int) ($item['produto_id'] ?? 0) === (int) $produto['id'] ? 'selected' : '' ?>
                        >
                            <?= $safe(($produto['sku'] ? $produto['sku'] . ' - ' : '') . $produto['nome']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?= $fieldError('produto_id') ?>
            </div>

            <div class="form-field">
                <label for="produto_nome">Nome do item</label>
                <input id="produto_nome" name="produto_nome" value="<?= $safe($item['produto_nome'] ?? '') ?>" required data-product-name>
                <?= $fieldError('produto_nome') ?>
            </div>

            <div class="form-field">
                <label for="unidade">Unidade</label>
                <input id="unidade" name="unidade" value="<?= $safe($item['unidade'] ?? 'un') ?>" required data-product-unit>
                <?= $fieldError('unidade') ?>
            </div>

            <div class="form-field">
                <label for="quantidade">Quantidade</label>
                <input id="quantidade" name="quantidade" inputmode="decimal" value="<?= $safe($item['quantidade'] ?? '1') ?>" required>
                <?= $fieldError('quantidade') ?>
            </div>

            <div class="form-field">
                <label for="m2">M2</label>
                <input id="m2" name="m2" inputmode="decimal" value="<?= $safe($item['m2'] ?? '') ?>">
                <?= $fieldError('m2') ?>
            </div>

            <div class="form-field">
                <label for="valor_unitario">Valor unitario</label>
                <input id="valor_unitario" name="valor_unitario" inputmode="decimal" value="<?= $safe($item['valor_unitario'] ?? '0.00') ?>" required data-product-price>
                <?= $fieldError('valor_unitario') ?>
            </div>

            <div class="form-field">
                <label for="desconto_tipo">Desconto</label>
                <select id="desconto_tipo" name="desconto_tipo">
                    <?php foreach (['nenhum' => 'Nenhum', 'percentual' => 'Percentual', 'valor' => 'Valor fixo'] as $value => $label): ?>
                        <option value="<?= $safe($value) ?>" <?= ($item['desconto_tipo'] ?? 'nenhum') === $value ? 'selected' : '' ?>><?= $safe($label) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= $fieldError('desconto_tipo') ?>
            </div>

            <div class="form-field">
                <label for="desconto_valor">Valor do desconto</label>
                <input id="desconto_valor" name="desconto_valor" inputmode="decimal" value="<?= $safe($item['desconto_valor'] ?? '0') ?>">
                <?= $fieldError('desconto_valor') ?>
            </div>

            <div class="form-field">
                <label for="ordem">Ordem</label>
                <input id="ordem" type="number" min="0" name="ordem" value="<?= $safe($item['ordem'] ?? 0) ?>">
            </div>

            <div class="form-field form-field--wide">
                <label for="descricao">Descrição</label>
                <textarea id="descricao" name="descricao"><?= $safe($item['descricao'] ?? '') ?></textarea>
            </div>

            <div class="form-actions">
                <button class="button" type="submit">Salvar item</button>
                <a class="button button--muted" href="/orcamentos/<?= (int) $orcamentoId ?>">Cancelar</a>
            </div>
        </form>
    </div>
</section>

<script>
(() => {
    const select = document.querySelector('[data-product-select]');
    if (!select) return;

    const name = document.querySelector('[data-product-name]');
    const unit = document.querySelector('[data-product-unit]');
    const price = document.querySelector('[data-product-price]');

    select.addEventListener('change', () => {
        const option = select.options[select.selectedIndex];
        if (!option || !option.value) return;
        if (name) name.value = option.dataset.nome || '';
        if (unit) unit.value = option.dataset.unidade || 'un';
        if (price) price.value = option.dataset.preco || '0.00';
    });
})();
</script>
