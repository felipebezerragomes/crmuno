<div class="login-shell">
    <aside class="login-rail" aria-label="Identidade Munó">
        <div class="login-rail__mark">
            <img src="/assets/img/muno-mark.png" alt="Munó">
        </div>
        <div class="login-rail__brand">CRM Munó<small>Comercial · Ateliê Industrial</small></div>
        <div class="login-rail__foot">CRM Munó em PHP 8.2.<br>Banco conectado por PDO.</div>
    </aside>

    <main class="login-main">
        <header class="login-topbar">
            <div>
                <h1>Acesso ao CRM</h1>
                <p>Entre para continuar no ambiente comercial Munó.</p>
            </div>
        </header>

        <div class="login-stage">
            <section class="login-panel" aria-labelledby="login-title">
                <div class="login-panel__header">
                    <h3 id="login-title">Entrar</h3>
                    <p>Use seu e-mail e senha para acessar o CRM.</p>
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
                    <?php if (($app['env'] ?? 'local') === 'local'): ?>
                        <p class="login-help">Usuário local inicial: admin@crmuno.local / password</p>
                    <?php endif; ?>
                </form>
            </section>
        </div>
    </main>
</div>
