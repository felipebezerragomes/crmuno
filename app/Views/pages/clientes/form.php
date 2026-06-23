<?php

use App\Core\Csrf;

$safe = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$fieldError = static fn (string $field): string => isset($errors[$field])
    ? '<div class="field-error">' . htmlspecialchars($errors[$field], ENT_QUOTES, 'UTF-8') . '</div>'
    : '';
$active = array_key_exists('ativo', $cliente) ? (int) $cliente['ativo'] : 1;
?>
<section class="page-header">
    <div>
        <h1><?= $safe($title) ?></h1>
        <p>Cadastre o cliente dentro da carteira comercial correta.</p>
    </div>
    <a class="button button--muted" href="/clientes">Voltar</a>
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
                            <option value="<?= (int) $vendedor['id'] ?>" <?= (int) ($cliente['vendedor_id'] ?? 0) === (int) $vendedor['id'] ? 'selected' : '' ?>>
                                <?= $safe($vendedor['nome']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?= $fieldError('vendedor_id') ?>
                </div>
            <?php endif; ?>

            <div class="form-field">
                <label for="arquiteto_id">Especificador</label>
                <select id="arquiteto_id" name="arquiteto_id" data-arquiteto-select>
                    <option value="">Sem especificador</option>
                    <?php foreach ($arquitetos as $arquiteto): ?>
                        <option
                            value="<?= (int) $arquiteto['id'] ?>"
                            data-vendedor-id="<?= (int) $arquiteto['vendedor_id'] ?>"
                            <?= (int) ($cliente['arquiteto_id'] ?? 0) === (int) $arquiteto['id'] ? 'selected' : '' ?>
                        >
                            <?= $safe($arquiteto['nome']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?= $fieldError('arquiteto_id') ?>
            </div>

            <div class="form-field">
                <label for="nome">Nome</label>
                <input id="nome" name="nome" value="<?= $safe($cliente['nome'] ?? '') ?>" required>
                <?= $fieldError('nome') ?>
            </div>

            <div class="form-field">
                <label for="documento">Documento</label>
                <input id="documento" name="documento" value="<?= $safe($cliente['documento'] ?? '') ?>">
            </div>

            <div class="form-field">
                <label for="telefone">Telefone</label>
                <input id="telefone" name="telefone" value="<?= $safe($cliente['telefone'] ?? '') ?>">
            </div>

            <div class="form-field">
                <label for="email">E-mail</label>
                <input id="email" type="email" name="email" value="<?= $safe($cliente['email'] ?? '') ?>">
                <?= $fieldError('email') ?>
            </div>

            <div class="form-field">
                <label for="instagram">Instagram</label>
                <input id="instagram" name="instagram" value="<?= $safe($cliente['instagram'] ?? '') ?>">
            </div>

            <div class="form-field">
                <label for="origem">Origem</label>
                <input id="origem" name="origem" value="<?= $safe($cliente['origem'] ?? '') ?>">
            </div>

            <div class="form-field">
                <label for="cidade">Cidade</label>
                <input id="cidade" name="cidade" value="<?= $safe($cliente['cidade'] ?? '') ?>">
            </div>

            <div class="form-field">
                <label for="uf">UF</label>
                <input id="uf" name="uf" maxlength="2" value="<?= $safe($cliente['uf'] ?? '') ?>">
                <?= $fieldError('uf') ?>
            </div>

            <div class="form-field form-field--wide">
                <label for="endereco">Endereco</label>
                <input id="endereco" name="endereco" value="<?= $safe($cliente['endereco'] ?? '') ?>">
            </div>

            <div class="form-field form-field--wide">
                <label for="observacoes">Observações</label>
                <textarea id="observacoes" name="observacoes"><?= $safe($cliente['observacoes'] ?? '') ?></textarea>
            </div>

            <label class="checkbox-field">
                <input type="hidden" name="ativo" value="0">
                <input type="checkbox" name="ativo" value="1" <?= $active === 1 ? 'checked' : '' ?>>
                Ativo
            </label>

            <div class="form-actions">
                <button class="button" type="submit">Salvar</button>
                <a class="button button--muted" href="/clientes">Cancelar</a>
            </div>
        </form>
    </div>
</section>

<script>
(() => {
    const vendedor = document.querySelector('[data-vendedor-select]');
    const arquitetos = document.querySelectorAll('[data-arquiteto-select] option[data-vendedor-id]');
    if (!vendedor) return;
    const sync = () => {
        arquitetos.forEach((option) => {
            option.hidden = vendedor.value !== '' && option.dataset.vendedorId !== vendedor.value;
        });
    };
    vendedor.addEventListener('change', sync);
    sync();
})();
</script>
