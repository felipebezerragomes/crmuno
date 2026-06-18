<?php

use App\Core\Csrf;

$safe = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$fieldError = static fn (string $field): string => isset($errors[$field])
    ? '<div class="field-error">' . htmlspecialchars($errors[$field], ENT_QUOTES, 'UTF-8') . '</div>'
    : '';
$active = array_key_exists('ativo', $negociacao) ? (int) $negociacao['ativo'] : 1;
$selectedVendedor = (int) ($negociacao['vendedor_id'] ?? 0);
?>
<section class="page-header">
    <div>
        <h1><?= $safe($title) ?></h1>
        <p>Cadastre a oportunidade com cliente, etapa e previsao comercial.</p>
    </div>
    <a class="button button--muted" href="/negociacoes">Voltar</a>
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
                <label for="cliente_id">Cliente</label>
                <select id="cliente_id" name="cliente_id" required data-scope-select>
                    <option value="">Selecione</option>
                    <?php foreach ($clientes as $cliente): ?>
                        <option
                            value="<?= (int) $cliente['id'] ?>"
                            data-vendedor-id="<?= (int) $cliente['vendedor_id'] ?>"
                            <?= (int) ($negociacao['cliente_id'] ?? 0) === (int) $cliente['id'] ? 'selected' : '' ?>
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
                            <?= (int) ($negociacao['arquiteto_id'] ?? 0) === (int) $arquiteto['id'] ? 'selected' : '' ?>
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
                            <?= (int) ($negociacao['escritorio_id'] ?? 0) === (int) $escritorio['id'] ? 'selected' : '' ?>
                        >
                            <?= $safe($escritorio['nome']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?= $fieldError('escritorio_id') ?>
            </div>

            <div class="form-field">
                <label for="etapa_id">Etapa</label>
                <select id="etapa_id" name="etapa_id" required>
                    <option value="">Selecione</option>
                    <?php foreach ($etapas as $etapa): ?>
                        <option value="<?= (int) $etapa['id'] ?>" <?= (int) ($negociacao['etapa_id'] ?? 0) === (int) $etapa['id'] ? 'selected' : '' ?>>
                            <?= $safe($etapa['nome']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?= $fieldError('etapa_id') ?>
            </div>

            <div class="form-field">
                <label for="titulo">Titulo</label>
                <input id="titulo" name="titulo" value="<?= $safe($negociacao['titulo'] ?? '') ?>" placeholder="Ex.: Projeto sala de jantar">
                <?= $fieldError('titulo') ?>
            </div>

            <div class="form-field">
                <label for="valor_estimado">Valor estimado</label>
                <input id="valor_estimado" name="valor_estimado" inputmode="decimal" value="<?= $safe($negociacao['valor_estimado'] ?? '') ?>">
                <?= $fieldError('valor_estimado') ?>
            </div>

            <div class="form-field">
                <label for="probabilidade">Probabilidade (%)</label>
                <input id="probabilidade" type="number" min="0" max="100" name="probabilidade" value="<?= $safe($negociacao['probabilidade'] ?? 0) ?>">
                <?= $fieldError('probabilidade') ?>
            </div>

            <div class="form-field">
                <label for="temperatura">Temperatura</label>
                <select id="temperatura" name="temperatura">
                    <?php foreach (['fria' => 'Fria', 'morna' => 'Morna', 'quente' => 'Quente'] as $value => $label): ?>
                        <option value="<?= $safe($value) ?>" <?= ($negociacao['temperatura'] ?? 'morna') === $value ? 'selected' : '' ?>>
                            <?= $safe($label) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?= $fieldError('temperatura') ?>
            </div>

            <div class="form-field">
                <label for="origem">Origem</label>
                <input id="origem" name="origem" value="<?= $safe($negociacao['origem'] ?? '') ?>">
            </div>

            <div class="form-field">
                <label for="data_abertura">Data de abertura</label>
                <input id="data_abertura" type="date" name="data_abertura" value="<?= $safe($negociacao['data_abertura'] ?? date('Y-m-d')) ?>" required>
                <?= $fieldError('data_abertura') ?>
            </div>

            <div class="form-field">
                <label for="data_previsao_fechamento">Previsao de fechamento</label>
                <input id="data_previsao_fechamento" type="date" name="data_previsao_fechamento" value="<?= $safe($negociacao['data_previsao_fechamento'] ?? '') ?>">
                <?= $fieldError('data_previsao_fechamento') ?>
            </div>

            <div class="form-field form-field--wide">
                <label for="descricao">Descricao</label>
                <textarea id="descricao" name="descricao"><?= $safe($negociacao['descricao'] ?? '') ?></textarea>
            </div>

            <label class="checkbox-field">
                <input type="hidden" name="ativo" value="0">
                <input type="checkbox" name="ativo" value="1" <?= $active === 1 ? 'checked' : '' ?>>
                Ativa
            </label>

            <div class="form-actions">
                <button class="button" type="submit">Salvar</button>
                <a class="button button--muted" href="/negociacoes">Cancelar</a>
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
