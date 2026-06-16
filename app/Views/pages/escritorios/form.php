<?php

use App\Core\Csrf;

$safe = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$fieldError = static fn (string $field): string => isset($errors[$field])
    ? '<div class="field-error">' . htmlspecialchars($errors[$field], ENT_QUOTES, 'UTF-8') . '</div>'
    : '';
$active = array_key_exists('ativo', $escritorio) ? (int) $escritorio['ativo'] : 1;
?>
<section class="page-header">
    <div>
        <h1><?= $safe($title) ?></h1>
        <p>Cadastre o escritorio e seu vendedor responsavel.</p>
    </div>
    <a class="button button--muted" href="/escritorios">Voltar</a>
</section>

<section class="panel">
    <div class="panel__body">
        <form method="post" action="<?= $safe($action) ?>" class="form-grid">
            <?= Csrf::field() ?>

            <?php if ($isAdmin): ?>
                <div class="form-field">
                    <label for="vendedor_id">Vendedor</label>
                    <select id="vendedor_id" name="vendedor_id" required>
                        <option value="">Selecione</option>
                        <?php foreach ($vendedores as $vendedor): ?>
                            <option value="<?= (int) $vendedor['id'] ?>" <?= (int) ($escritorio['vendedor_id'] ?? 0) === (int) $vendedor['id'] ? 'selected' : '' ?>>
                                <?= $safe($vendedor['nome']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?= $fieldError('vendedor_id') ?>
                </div>
            <?php endif; ?>

            <div class="form-field">
                <label for="nome">Nome</label>
                <input id="nome" name="nome" value="<?= $safe($escritorio['nome'] ?? '') ?>" required>
                <?= $fieldError('nome') ?>
            </div>

            <div class="form-field">
                <label for="telefone">Telefone</label>
                <input id="telefone" name="telefone" value="<?= $safe($escritorio['telefone'] ?? '') ?>">
            </div>

            <div class="form-field">
                <label for="email">E-mail</label>
                <input id="email" type="email" name="email" value="<?= $safe($escritorio['email'] ?? '') ?>">
                <?= $fieldError('email') ?>
            </div>

            <div class="form-field">
                <label for="instagram">Instagram</label>
                <input id="instagram" name="instagram" value="<?= $safe($escritorio['instagram'] ?? '') ?>">
            </div>

            <div class="form-field">
                <label for="site">Site</label>
                <input id="site" name="site" value="<?= $safe($escritorio['site'] ?? '') ?>">
            </div>

            <div class="form-field">
                <label for="cidade">Cidade</label>
                <input id="cidade" name="cidade" value="<?= $safe($escritorio['cidade'] ?? '') ?>">
            </div>

            <div class="form-field">
                <label for="uf">UF</label>
                <input id="uf" name="uf" maxlength="2" value="<?= $safe($escritorio['uf'] ?? '') ?>">
                <?= $fieldError('uf') ?>
            </div>

            <div class="form-field form-field--wide">
                <label for="endereco">Endereco</label>
                <input id="endereco" name="endereco" value="<?= $safe($escritorio['endereco'] ?? '') ?>">
            </div>

            <div class="form-field form-field--wide">
                <label for="observacoes">Observacoes</label>
                <textarea id="observacoes" name="observacoes"><?= $safe($escritorio['observacoes'] ?? '') ?></textarea>
            </div>

            <label class="checkbox-field">
                <input type="hidden" name="ativo" value="0">
                <input type="checkbox" name="ativo" value="1" <?= $active === 1 ? 'checked' : '' ?>>
                Ativo
            </label>

            <div class="form-actions">
                <button class="button" type="submit">Salvar</button>
                <a class="button button--muted" href="/escritorios">Cancelar</a>
            </div>
        </form>
    </div>
</section>
