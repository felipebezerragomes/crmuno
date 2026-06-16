<?php

use App\Core\Csrf;

$safe = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$fieldError = static fn (string $field): string => isset($errors[$field])
    ? '<div class="field-error">' . htmlspecialchars($errors[$field], ENT_QUOTES, 'UTF-8') . '</div>'
    : '';
$active = array_key_exists('ativo', $vendedor) ? (int) $vendedor['ativo'] : 1;
?>
<section class="page-header">
    <div>
        <h1><?= $safe($title) ?></h1>
        <p>Informe os dados basicos do vendedor.</p>
    </div>
    <a class="button button--muted" href="/vendedores">Voltar</a>
</section>

<section class="panel">
    <div class="panel__body">
        <form method="post" action="<?= $safe($action) ?>" class="form-grid">
            <?= Csrf::field() ?>
            <div class="form-field">
                <label for="nome">Nome</label>
                <input id="nome" name="nome" value="<?= $safe($vendedor['nome'] ?? '') ?>" required>
                <?= $fieldError('nome') ?>
            </div>
            <div class="form-field">
                <label for="email">E-mail</label>
                <input id="email" type="email" name="email" value="<?= $safe($vendedor['email'] ?? '') ?>">
                <?= $fieldError('email') ?>
            </div>
            <div class="form-field">
                <label for="telefone">Telefone</label>
                <input id="telefone" name="telefone" value="<?= $safe($vendedor['telefone'] ?? '') ?>">
            </div>
            <label class="checkbox-field">
                <input type="hidden" name="ativo" value="0">
                <input type="checkbox" name="ativo" value="1" <?= $active === 1 ? 'checked' : '' ?>>
                Ativo
            </label>
            <div class="form-actions">
                <button class="button" type="submit">Salvar</button>
                <a class="button button--muted" href="/vendedores">Cancelar</a>
            </div>
        </form>
    </div>
</section>
