<?php

use App\Core\Csrf;

$safe = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$field = static fn (string $key, mixed $default = ''): mixed => $arquiteto[$key] ?? $default;
$error = static fn (string $key): string => isset($errors[$key])
    ? '<div class="field-error">' . htmlspecialchars($errors[$key], ENT_QUOTES, 'UTF-8') . '</div>'
    : '';
$selected = static fn ($current, $value): string => (string) $current === (string) $value ? 'selected' : '';
$checked = (int) $field('ativo', 1) === 1 ? 'checked' : '';
?>
<section class="page-header">
    <h1><?= $safe($title) ?></h1>
    <p>Todo especificador precisa estar vinculado a um vendedor nesta etapa.</p>
</section>

<section class="panel">
    <div class="panel__body">
        <form method="post" action="<?= $safe($action) ?>">
            <?= Csrf::field() ?>
            <div class="form-grid">
                <div class="form-field">
                    <label for="nome">Nome</label>
                    <input id="nome" name="nome" value="<?= $safe($field('nome')) ?>" required>
                    <?= $error('nome') ?>
                </div>

                <div class="form-field">
                    <label for="vendedor_id">Vendedor</label>
                    <select id="vendedor_id" name="vendedor_id" required>
                        <option value="">Selecione</option>
                        <?php foreach ($vendedores as $vendedor): ?>
                            <option value="<?= (int) $vendedor['id'] ?>" <?= $selected($field('vendedor_id'), $vendedor['id']) ?>>
                                <?= $safe($vendedor['nome']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?= $error('vendedor_id') ?>
                </div>

                <div class="form-field">
                    <label for="email">E-mail</label>
                    <input id="email" type="email" name="email" value="<?= $safe($field('email')) ?>">
                    <?= $error('email') ?>
                </div>

                <div class="form-field">
                    <label for="telefone">Telefone</label>
                    <input id="telefone" name="telefone" value="<?= $safe($field('telefone')) ?>">
                    <?= $error('telefone') ?>
                </div>

                <div class="form-field">
                    <label for="escritorio">Escritório</label>
                    <input id="escritorio" name="escritorio" value="<?= $safe($field('escritorio')) ?>">
                    <?= $error('escritorio') ?>
                </div>

                <div class="form-field">
                    <label for="cidade">Cidade</label>
                    <input id="cidade" name="cidade" value="<?= $safe($field('cidade')) ?>">
                    <?= $error('cidade') ?>
                </div>

                <div class="form-field">
                    <label for="uf">UF</label>
                    <input id="uf" name="uf" maxlength="2" value="<?= $safe($field('uf')) ?>">
                    <?= $error('uf') ?>
                </div>

                <div class="form-field">
                    <label class="checkbox-field">
                        <input type="hidden" name="ativo" value="0">
                        <input type="checkbox" name="ativo" value="1" <?= $checked ?>>
                        <span>Especificador ativo</span>
                    </label>
                </div>
            </div>

            <div class="form-actions">
                <button class="button" type="submit">Salvar</button>
                <a class="button button--muted" href="/arquitetos">Cancelar</a>
            </div>
        </form>
    </div>
</section>
