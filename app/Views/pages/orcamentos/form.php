<?php

use App\Core\Csrf;

$safe = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$fieldError = static fn (string $field): string => isset($errors[$field])
    ? '<div class="field-error">' . htmlspecialchars($errors[$field], ENT_QUOTES, 'UTF-8') . '</div>'
    : '';
$active = array_key_exists('ativo', $orcamento) ? (int) $orcamento['ativo'] : 1;
$selectedVendedor = (int) ($orcamento['vendedor_id'] ?? 0);
?>
<section class="page-header">
    <div>
        <h1><?= $safe($title) ?></h1>
        <p>Monte a proposta comercial e vincule ao contexto da carteira.</p>
    </div>
    <a class="button button--muted" href="/orcamentos">Voltar</a>
</section>

<section class="panel">
    <div class="panel__body">
        <form method="post" action="<?= $safe($action) ?>" class="form-grid">
            <?= Csrf::field() ?>

            <?php if ($isAdmin): ?>
                <div class="form-field">
                    <label for="vendedor_id">Vendedor</label>
                    <select id="vendedor_id" name="vendedor_id" required data-vendedor-select>
                        <option value="">Selecione</option>
                        <?php foreach ($vendedores as $vendedor): ?>
                            <option value="<?= (int) $vendedor['id'] ?>" <?= $selectedVendedor === (int) $vendedor['id'] ? 'selected' : '' ?>>
                                <?= $safe($vendedor['nome']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?= $fieldError('vendedor_id') ?>
                </div>
            <?php endif; ?>

            <div class="form-field">
                <label for="negociacao_id">Negociacao</label>
                <select id="negociacao_id" name="negociacao_id" data-scope-select>
                    <option value="">Sem negociacao</option>
                    <?php foreach ($negociacoes as $negociacao): ?>
                        <option
                            value="<?= (int) $negociacao['id'] ?>"
                            data-vendedor-id="<?= (int) $negociacao['vendedor_id'] ?>"
                            <?= (int) ($orcamento['negociacao_id'] ?? 0) === (int) $negociacao['id'] ? 'selected' : '' ?>
                        >
                            <?= $safe($negociacao['titulo']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?= $fieldError('negociacao_id') ?>
            </div>

            <div class="form-field">
                <label for="cliente_id">Cliente</label>
                <select id="cliente_id" name="cliente_id" required data-scope-select>
                    <option value="">Selecione</option>
                    <?php foreach ($clientes as $cliente): ?>
                        <option
                            value="<?= (int) $cliente['id'] ?>"
                            data-vendedor-id="<?= (int) $cliente['vendedor_id'] ?>"
                            <?= (int) ($orcamento['cliente_id'] ?? 0) === (int) $cliente['id'] ? 'selected' : '' ?>
                        >
                            <?= $safe($cliente['nome']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?= $fieldError('cliente_id') ?>
            </div>

            <div class="form-field">
                <label for="arquiteto_id">Especificador</label>
                <select id="arquiteto_id" name="arquiteto_id" data-scope-select>
                    <option value="">Sem especificador</option>
                    <?php foreach ($arquitetos as $arquiteto): ?>
                        <option
                            value="<?= (int) $arquiteto['id'] ?>"
                            data-vendedor-id="<?= (int) $arquiteto['vendedor_id'] ?>"
                            <?= (int) ($orcamento['arquiteto_id'] ?? 0) === (int) $arquiteto['id'] ? 'selected' : '' ?>
                        >
                            <?= $safe($arquiteto['nome']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?= $fieldError('arquiteto_id') ?>
            </div>

            <div class="form-field">
                <label for="escritorio_id">Escritorio</label>
                <select id="escritorio_id" name="escritorio_id" data-scope-select>
                    <option value="">Sem escritorio</option>
                    <?php foreach ($escritorios as $escritorio): ?>
                        <option
                            value="<?= (int) $escritorio['id'] ?>"
                            data-vendedor-id="<?= (int) $escritorio['vendedor_id'] ?>"
                            <?= (int) ($orcamento['escritorio_id'] ?? 0) === (int) $escritorio['id'] ? 'selected' : '' ?>
                        >
                            <?= $safe($escritorio['nome']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?= $fieldError('escritorio_id') ?>
            </div>

            <div class="form-field">
                <label for="data_orcamento">Data do orcamento</label>
                <input id="data_orcamento" type="date" name="data_orcamento" value="<?= $safe($orcamento['data_orcamento'] ?? date('Y-m-d')) ?>" required>
                <?= $fieldError('data_orcamento') ?>
            </div>

            <div class="form-field">
                <label for="valido_ate">Valido ate</label>
                <input id="valido_ate" type="date" name="valido_ate" value="<?= $safe($orcamento['valido_ate'] ?? '') ?>">
                <?= $fieldError('valido_ate') ?>
            </div>

            <div class="form-field form-field--wide">
                <label for="titulo">Titulo</label>
                <input id="titulo" name="titulo" value="<?= $safe($orcamento['titulo'] ?? '') ?>" placeholder="Ex.: Proposta cozinha gourmet">
                <?= $fieldError('titulo') ?>
            </div>

            <div class="form-field">
                <label for="frete_tipo">Frete</label>
                <select id="frete_tipo" name="frete_tipo">
                    <?php foreach (['nenhum' => 'Nenhum', 'cif' => 'CIF', 'fob' => 'FOB', 'valor' => 'Valor informado'] as $value => $label): ?>
                        <option value="<?= $safe($value) ?>" <?= ($orcamento['frete_tipo'] ?? 'nenhum') === $value ? 'selected' : '' ?>><?= $safe($label) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= $fieldError('frete_tipo') ?>
            </div>

            <div class="form-field">
                <label for="frete_valor">Valor do frete</label>
                <input id="frete_valor" name="frete_valor" inputmode="decimal" value="<?= $safe($orcamento['frete_valor'] ?? '0.00') ?>">
                <?= $fieldError('frete_valor') ?>
            </div>

            <div class="form-field">
                <label for="desconto_tipo">Desconto</label>
                <select id="desconto_tipo" name="desconto_tipo">
                    <?php foreach (['nenhum' => 'Nenhum', 'percentual' => 'Percentual', 'valor' => 'Valor fixo'] as $value => $label): ?>
                        <option value="<?= $safe($value) ?>" <?= ($orcamento['desconto_tipo'] ?? 'nenhum') === $value ? 'selected' : '' ?>><?= $safe($label) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= $fieldError('desconto_tipo') ?>
            </div>

            <div class="form-field">
                <label for="desconto_valor">Valor do desconto</label>
                <input id="desconto_valor" name="desconto_valor" inputmode="decimal" value="<?= $safe($orcamento['desconto_valor'] ?? '0.00') ?>">
                <?= $fieldError('desconto_valor') ?>
            </div>

            <div class="form-field form-field--wide">
                <label for="condicoes_pagamento">Condicoes de pagamento</label>
                <textarea id="condicoes_pagamento" name="condicoes_pagamento"><?= $safe($orcamento['condicoes_pagamento'] ?? '') ?></textarea>
            </div>

            <div class="form-field">
                <label for="prazo_entrega">Prazo de entrega</label>
                <input id="prazo_entrega" name="prazo_entrega" value="<?= $safe($orcamento['prazo_entrega'] ?? '') ?>">
            </div>

            <div class="form-field form-field--wide">
                <label for="observacoes">Observacoes</label>
                <textarea id="observacoes" name="observacoes"><?= $safe($orcamento['observacoes'] ?? '') ?></textarea>
            </div>

            <label class="checkbox-field">
                <input type="hidden" name="ativo" value="0">
                <input type="checkbox" name="ativo" value="1" <?= $active === 1 ? 'checked' : '' ?>>
                Ativo
            </label>

            <div class="form-actions">
                <button class="button" type="submit">Salvar</button>
                <a class="button button--muted" href="/orcamentos">Cancelar</a>
            </div>
        </form>
    </div>
</section>

<script>
(() => {
    const vendedor = document.querySelector('[data-vendedor-select]');
    const selects = document.querySelectorAll('[data-scope-select]');
    if (!vendedor) return;

    const sync = () => {
        selects.forEach((select) => {
            const selected = select.options[select.selectedIndex];
            select.querySelectorAll('option[data-vendedor-id]').forEach((option) => {
                option.hidden = vendedor.value !== '' && option.dataset.vendedorId !== vendedor.value;
            });
            if (selected && selected.hidden) {
                select.value = '';
            }
        });
    };

    vendedor.addEventListener('change', sync);
    sync();
})();
</script>
