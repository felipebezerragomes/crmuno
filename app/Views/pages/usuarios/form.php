<?php

use App\Core\Csrf;

$safe = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$fieldError = static fn (string $field): string => isset($errors[$field])
    ? '<div class="field-error">' . htmlspecialchars($errors[$field], ENT_QUOTES, 'UTF-8') . '</div>'
    : '';
$isEdit = !empty($usuario['id']);
$active = array_key_exists('ativo', $usuario) ? (int) $usuario['ativo'] : 1;
?>
<section class="page-header">
    <div>
        <h1><?= $safe($title) ?></h1>
        <p>Defina o papel e os vinculos comerciais do acesso.</p>
    </div>
    <a class="button button--muted" href="/usuarios">Voltar</a>
</section>

<section class="panel">
    <div class="panel__body">
        <?php if (!empty($errors['geral'])): ?>
            <div class="flash flash--error"><?= $safe($errors['geral']) ?></div>
        <?php endif; ?>

        <form method="post" action="<?= $safe($action) ?>" class="form-grid">
            <?= Csrf::field() ?>

            <div class="form-field">
                <label for="nome">Nome</label>
                <input id="nome" name="nome" value="<?= $safe($usuario['nome'] ?? '') ?>" required>
                <?= $fieldError('nome') ?>
            </div>

            <div class="form-field">
                <label for="email">E-mail</label>
                <input id="email" type="email" name="email" value="<?= $safe($usuario['email'] ?? '') ?>" required>
                <?= $fieldError('email') ?>
            </div>

            <div class="form-field">
                <label for="papel">Papel</label>
                <select id="papel" name="papel" required data-role-select>
                    <?php foreach (['admin' => 'Admin', 'vendedor' => 'Vendedor', 'especificador' => 'Especificador'] as $value => $label): ?>
                        <option value="<?= $safe($value) ?>" <?= ($usuario['papel'] ?? '') === $value ? 'selected' : '' ?>>
                            <?= $safe($label) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?= $fieldError('papel') ?>
            </div>

            <?php if (!$isEdit): ?>
                <div class="form-field">
                    <label for="senha">Senha</label>
                    <input id="senha" type="password" name="senha" minlength="8" required>
                    <?= $fieldError('senha') ?>
                </div>
            <?php endif; ?>

            <div class="form-field" data-vendedor-field>
                <label for="vendedor_id">Vendedor vinculado</label>
                <select id="vendedor_id" name="vendedor_id">
                    <option value="">Selecione</option>
                    <?php foreach ($vendedores as $vendedor): ?>
                        <option value="<?= (int) $vendedor['id'] ?>" <?= (int) ($usuario['vendedor_id'] ?? 0) === (int) $vendedor['id'] ? 'selected' : '' ?>>
                            <?= $safe($vendedor['nome']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?= $fieldError('vendedor_id') ?>
            </div>

            <div class="form-field" data-arquiteto-field>
                <label for="arquiteto_id">Especificador vinculado</label>
                <select id="arquiteto_id" name="arquiteto_id">
                    <option value="">Selecione</option>
                    <?php foreach ($arquitetos as $arquiteto): ?>
                        <option value="<?= (int) $arquiteto['id'] ?>" <?= (int) ($usuario['arquiteto_id'] ?? 0) === (int) $arquiteto['id'] ? 'selected' : '' ?>>
                            <?= $safe($arquiteto['nome']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?= $fieldError('arquiteto_id') ?>
            </div>

            <label class="checkbox-field">
                <input type="hidden" name="ativo" value="0">
                <input type="checkbox" name="ativo" value="1" <?= $active === 1 ? 'checked' : '' ?>>
                Ativo
            </label>

            <div class="form-actions">
                <button class="button" type="submit">Salvar</button>
                <a class="button button--muted" href="/usuarios">Cancelar</a>
            </div>
        </form>
    </div>
</section>

<script>
(() => {
    const role = document.querySelector('[data-role-select]');
    const vendedor = document.querySelector('[data-vendedor-field]');
    const arquiteto = document.querySelector('[data-arquiteto-field]');
    const sync = () => {
        vendedor.hidden = role.value !== 'vendedor';
        arquiteto.hidden = role.value !== 'especificador';
    };
    role.addEventListener('change', sync);
    sync();
})();
</script>
