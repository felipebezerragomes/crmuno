<?php

use App\Core\Csrf;

$safe = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$fieldError = static fn (string $field): string => isset($errors[$field])
    ? '<div class="field-error">' . htmlspecialchars($errors[$field], ENT_QUOTES, 'UTF-8') . '</div>'
    : '';
$active = array_key_exists('ativo', $etapa) ? (int) $etapa['ativo'] : 1;
$fixed = array_key_exists('fixa', $etapa) ? (int) $etapa['fixa'] : 0;
?>
<section class="page-header">
    <div>
        <h1><?= $safe($title) ?></h1>
        <p>Defina como a etapa aparece no quadro do funil.</p>
    </div>
    <a class="button button--muted" href="/funil/etapas">Voltar</a>
</section>

<section class="panel">
    <div class="panel__body">
        <form method="post" action="<?= $safe($action) ?>" class="form-grid">
            <?= Csrf::field() ?>

            <div class="form-field">
                <label for="nome">Nome</label>
                <input id="nome" name="nome" value="<?= $safe($etapa['nome'] ?? '') ?>" required>
                <?= $fieldError('nome') ?>
            </div>

            <div class="form-field">
                <label for="codigo">Codigo</label>
                <input id="codigo" name="codigo" value="<?= $safe($etapa['codigo'] ?? '') ?>" <?= $fixed === 1 ? 'readonly' : '' ?>>
                <?= $fieldError('codigo') ?>
            </div>

            <div class="form-field">
                <label for="ordem">Ordem</label>
                <input id="ordem" type="number" min="0" name="ordem" value="<?= $safe($etapa['ordem'] ?? 0) ?>">
            </div>

            <div class="form-field">
                <label for="cor">Cor</label>
                <input id="cor" type="color" name="cor" value="<?= $safe($etapa['cor'] ?? '#1c1b19') ?>">
                <?= $fieldError('cor') ?>
            </div>

            <div class="form-field form-field--wide">
                <label for="descricao">Descricao</label>
                <textarea id="descricao" name="descricao"><?= $safe($etapa['descricao'] ?? '') ?></textarea>
            </div>

            <?php if ($fixed === 0): ?>
                <label class="checkbox-field">
                    <input type="checkbox" name="fixa" value="1" <?= $fixed === 1 ? 'checked' : '' ?>>
                    Etapa fixa
                </label>

                <label class="checkbox-field">
                    <input type="hidden" name="ativo" value="0">
                    <input type="checkbox" name="ativo" value="1" <?= $active === 1 ? 'checked' : '' ?>>
                    Ativa
                </label>
            <?php else: ?>
                <input type="hidden" name="fixa" value="1">
                <input type="hidden" name="ativo" value="1">
            <?php endif; ?>

            <div class="form-actions">
                <button class="button" type="submit">Salvar</button>
                <a class="button button--muted" href="/funil/etapas">Cancelar</a>
            </div>
        </form>
    </div>
</section>
