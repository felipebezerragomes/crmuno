<?php

use App\Core\Csrf;

$safe = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$error = static fn (string $key): string => isset($errors[$key])
    ? '<div class="field-error">' . htmlspecialchars($errors[$key], ENT_QUOTES, 'UTF-8') . '</div>'
    : '';
?>
<section class="page-header">
    <h1>Trocar senha</h1>
    <p><?= $safe($usuario['nome']) ?> · <?= $safe($usuario['email']) ?></p>
</section>

<section class="panel">
    <div class="panel__body">
        <form method="post" action="/usuarios/<?= (int) $usuario['id'] ?>/senha">
            <?= Csrf::field() ?>
            <div class="form-grid">
                <div class="form-field">
                    <label for="senha">Nova senha</label>
                    <input id="senha" type="password" name="senha" autocomplete="new-password" required>
                    <?= $error('senha') ?>
                </div>

                <div class="form-field">
                    <label for="senha_confirmacao">Confirmar senha</label>
                    <input id="senha_confirmacao" type="password" name="senha_confirmacao" autocomplete="new-password" required>
                    <?= $error('senha_confirmacao') ?>
                </div>
            </div>

            <div class="form-actions">
                <button class="button" type="submit">Alterar senha</button>
                <a class="button button--muted" href="/usuarios">Cancelar</a>
            </div>
        </form>
    </div>
</section>
