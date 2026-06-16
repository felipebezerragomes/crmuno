<?php

use App\Core\Csrf;

$safe = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
?>
<section class="page-header">
    <div>
        <h1>Alterar senha</h1>
        <p><?= $safe($usuario['nome'] ?? '') ?></p>
    </div>
    <a class="button button--muted" href="/usuarios">Voltar</a>
</section>

<section class="panel">
    <div class="panel__body">
        <form method="post" action="/usuarios/<?= (int) ($usuario['id'] ?? 0) ?>/senha" class="form-grid">
            <?= Csrf::field() ?>
            <div class="form-field">
                <label for="senha">Nova senha</label>
                <input id="senha" type="password" name="senha" minlength="8" required>
                <?php if (!empty($errors['senha'])): ?>
                    <div class="field-error"><?= $safe($errors['senha']) ?></div>
                <?php endif; ?>
            </div>
            <div class="form-actions">
                <button class="button" type="submit">Alterar senha</button>
                <a class="button button--muted" href="/usuarios">Cancelar</a>
            </div>
        </form>
    </div>
</section>
