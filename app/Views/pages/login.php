<div class="login-wrap">
    <section class="login-panel" aria-labelledby="login-title">
        <div class="login-panel__header">
            <h1 id="login-title">CRM Munó</h1>
            <p>Acesse o ambiente inicial do CRM.</p>
        </div>

        <form class="login-form" method="post" action="/login" data-disable-on-submit>
            <?= \App\Core\Csrf::field() ?>

            <?php if (!empty($error)): ?>
                <div class="alert" role="alert">
                    <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>

            <div class="field">
                <label for="email">E-mail</label>
                <input
                    id="email"
                    type="email"
                    name="email"
                    value="<?= htmlspecialchars($oldEmail ?? '', ENT_QUOTES, 'UTF-8') ?>"
                    autocomplete="email"
                    required
                >
            </div>

            <div class="field">
                <label for="senha">Senha</label>
                <input id="senha" type="password" name="senha" autocomplete="current-password" required>
            </div>

            <button class="button" type="submit" data-loading-text="Entrando...">Entrar</button>
            <p class="login-help">Usuário local inicial: admin@crmuno.local / password</p>
        </form>
    </section>
</div>
