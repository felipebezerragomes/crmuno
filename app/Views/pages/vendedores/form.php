<?php

use App\Core\Csrf;

$safe = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$field = static fn (string $key, mixed $default = ''): mixed => $vendedor[$key] ?? $default;
$error = static fn (string $key): string => isset($errors[$key])
    ? '<div class="field-error">' . htmlspecialchars($errors[$key], ENT_QUOTES, 'UTF-8') . '</div>'
    : '';
$checked = (int) $field('ativo', 1) === 1 ? 'checked' : '';
?>
<section class="page-header">
    <h1><?= $safe($title) ?></h1>
    <p>Vendedores são usados como base para carteiras e vínculos de usuários.</p>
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
                    <label class="checkbox-field">
                        <input type="hidden" name="ativo" value="0">
                        <input type="checkbox" name="ativo" value="1" <?= $checked ?>>
                        <span>Vendedor ativo</span>
                    </label>
                </div>
            </div>

            <div class="form-actions">
                <button class="button" type="submit">Salvar</button>
                <a class="button button--muted" href="/vendedores">Cancelar</a>
            </div>
        </form>
    </div>
</section>
