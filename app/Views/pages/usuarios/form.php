<?php

use App\Core\Csrf;

$safe = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$field = static fn (string $key, mixed $default = ''): mixed => $usuario[$key] ?? $default;
$error = static fn (string $key): string => isset($errors[$key])
    ? '<div class="field-error">' . htmlspecialchars($errors[$key], ENT_QUOTES, 'UTF-8') . '</div>'
    : '';
$selected = static fn ($current, $value): string => (string) $current === (string) $value ? 'selected' : '';
$checked = (int) $field('ativo', 1) === 1 ? 'checked' : '';
?>
<section class="page-header">
    <h1><?= $safe($title) ?></h1>
    <p>Defina o papel e o vínculo correto do acesso.</p>
</section>

<section class="panel">
    <div class="panel__body">
        <?php if (!empty($errors['geral'])): ?>
            <div class="flash flash--error"><?= $safe($errors['geral']) ?></div>
        <?php endif; ?>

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
                    <input id="email" type="email" name="email" value="<?= $safe($field('email')) ?>" required>
                    <?= $error('email') ?>
                </div>

                <div class="form-field">
                    <label for="papel">Papel</label>
                    <select id="papel" name="papel" required>
                        <option value="">Selecione</option>
                        <option value="admin" <?= $selected($field('papel'), 'admin') ?>>Admin</option>
                        <option value="vendedor" <?= $selected($field('papel'), 'vendedor') ?>>Vendedor</option>
                        <option value="especificador" <?= $selected($field('papel'), 'especificador') ?>>Especificador</option>
                    </select>
                    <?= $error('papel') ?>
                </div>

                <div class="form-field">
                    <label for="vendedor_id">Vendedor vinculado</label>
                    <select id="vendedor_id" name="vendedor_id">
                        <option value="">Sem vínculo</option>
                        <?php foreach ($vendedores as $vendedor): ?>
                            <option value="<?= (int) $vendedor['id'] ?>" <?= $selected($field('vendedor_id'), $vendedor['id']) ?>>
                                <?= $safe($vendedor['nome']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?= $error('vendedor_id') ?>
                </div>

                <div class="form-field">
                    <label for="arquiteto_id">Especificador vinculado</label>
                    <select id="arquiteto_id" name="arquiteto_id">
                        <option value="">Sem vínculo</option>
                        <?php foreach ($arquitetos as $arquiteto): ?>
                            <option value="<?= (int) $arquiteto['id'] ?>" <?= $selected($field('arquiteto_id'), $arquiteto['id']) ?>>
                                <?= $safe($arquiteto['nome']) ?><?= !empty($arquiteto['vendedor_nome']) ? ' · ' . $safe($arquiteto['vendedor_nome']) : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?= $error('arquiteto_id') ?>
                </div>

                <?php if (!$editing): ?>
                    <div class="form-field">
                        <label for="senha">Senha inicial</label>
                        <input id="senha" type="password" name="senha" autocomplete="new-password" required>
                        <?= $error('senha') ?>
                    </div>
                <?php endif; ?>

                <div class="form-field form-field--full">
                    <label class="checkbox-field">
                        <input type="hidden" name="ativo" value="0">
                        <input type="checkbox" name="ativo" value="1" <?= $checked ?>>
                        <span>Usuário ativo</span>
                    </label>
                    <?= $error('ativo') ?>
                </div>
            </div>

            <div class="form-actions">
                <button class="button" type="submit">Salvar</button>
                <a class="button button--muted" href="/usuarios">Cancelar</a>
            </div>
        </form>
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var papel = document.getElementById('papel');
    var vendedor = document.getElementById('vendedor_id');
    var arquiteto = document.getElementById('arquiteto_id');

    function syncLinks() {
        if (!papel || !vendedor || !arquiteto) {
            return;
        }

        vendedor.closest('.form-field').style.display = papel.value === 'vendedor' ? 'grid' : 'none';
        arquiteto.closest('.form-field').style.display = papel.value === 'especificador' ? 'grid' : 'none';
    }

    if (papel) {
        papel.addEventListener('change', syncLinks);
        syncLinks();
    }
});
</script>
