<?php

use App\Core\Csrf;

$safe = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$fieldError = static fn (string $field): string => isset($errors[$field])
    ? '<div class="field-error">' . htmlspecialchars($errors[$field], ENT_QUOTES, 'UTF-8') . '</div>'
    : '';
$active = array_key_exists('ativo', $arquiteto) ? (int) $arquiteto['ativo'] : 1;
?>
<section class="page-header">
    <div>
        <h1><?= $safe($title) ?></h1>
        <p>Vincule o especificador ao vendedor e, quando houver, ao escritorio.</p>
    </div>
    <a class="button button--muted" href="/arquitetos">Voltar</a>
</section>

<section class="panel">
    <div class="panel__body">
        <form method="post" action="<?= $safe($action) ?>" class="form-grid">
            <?= Csrf::field() ?>

            <?php if ($isAdmin): ?>
                <div class="form-field">
                    <label for="vendedor_id">Vendedor</label>
                    <select id="vendedor_id" name="vendedor_id" data-vendedor-select>
                        <option value="">Selecione</option>
                        <?php foreach ($vendedores as $vendedor): ?>
                            <option value="<?= (int) $vendedor['id'] ?>" <?= (int) ($arquiteto['vendedor_id'] ?? 0) === (int) $vendedor['id'] ? 'selected' : '' ?>>
                                <?= $safe($vendedor['nome']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?= $fieldError('vendedor_id') ?>
                </div>
            <?php endif; ?>

            <div class="form-field">
                <label for="escritorio_id">Escritório</label>
                <select id="escritorio_id" name="escritorio_id" data-escritorio-select>
                    <option value="">Sem escritorio estruturado</option>
                    <?php foreach ($escritorios as $escritorio): ?>
                        <option
                            value="<?= (int) $escritorio['id'] ?>"
                            data-vendedor-id="<?= (int) $escritorio['vendedor_id'] ?>"
                            <?= (int) ($arquiteto['escritorio_id'] ?? 0) === (int) $escritorio['id'] ? 'selected' : '' ?>
                        >
                            <?= $safe($escritorio['nome']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?= $fieldError('escritorio_id') ?>
            </div>

            <div class="form-field">
                <label for="nome">Nome</label>
                <input id="nome" name="nome" value="<?= $safe($arquiteto['nome'] ?? '') ?>" required>
                <?= $fieldError('nome') ?>
            </div>

            <div class="form-field">
                <label for="email">E-mail</label>
                <input id="email" type="email" name="email" value="<?= $safe($arquiteto['email'] ?? '') ?>">
                <?= $fieldError('email') ?>
            </div>

            <div class="form-field">
                <label for="telefone">Telefone</label>
                <input id="telefone" name="telefone" value="<?= $safe($arquiteto['telefone'] ?? '') ?>">
            </div>

            <div class="form-field">
                <label for="escritorio">Escritório legado</label>
                <input id="escritorio" name="escritorio" value="<?= $safe($arquiteto['escritorio'] ?? '') ?>">
            </div>

            <div class="form-field">
                <label for="cidade">Cidade</label>
                <input id="cidade" name="cidade" value="<?= $safe($arquiteto['cidade'] ?? '') ?>">
            </div>

            <div class="form-field">
                <label for="uf">UF</label>
                <input id="uf" name="uf" maxlength="2" value="<?= $safe($arquiteto['uf'] ?? '') ?>">
                <?= $fieldError('uf') ?>
            </div>

            <label class="checkbox-field">
                <input type="hidden" name="ativo" value="0">
                <input type="checkbox" name="ativo" value="1" <?= $active === 1 ? 'checked' : '' ?>>
                Ativo
            </label>

            <div class="form-actions">
                <button class="button" type="submit">Salvar</button>
                <a class="button button--muted" href="/arquitetos">Cancelar</a>
            </div>
        </form>
    </div>
</section>

<script>
(() => {
    const vendedor = document.querySelector('[data-vendedor-select]');
    const escritorios = document.querySelectorAll('[data-escritorio-select] option[data-vendedor-id]');
    if (!vendedor) return;
    const sync = () => {
        escritorios.forEach((option) => {
            option.hidden = vendedor.value !== '' && option.dataset.vendedorId !== vendedor.value;
        });
    };
    vendedor.addEventListener('change', sync);
    sync();
})();
</script>
