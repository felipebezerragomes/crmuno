<?php

use App\Core\Auth;

$user = Auth::user();
?>
<aside class="sidebar">
    <div class="sidebar__brand">
        <div class="sidebar__title">CRM Munó</div>
        <div class="sidebar__subtitle">Base inicial do CRM</div>
    </div>
    <nav class="sidebar__nav" aria-label="Navegação principal">
        <a class="sidebar__link is-active" href="/dashboard">Dashboard</a>
        <?php if ($user && $user['papel'] === 'admin'): ?>
            <a class="sidebar__link" href="#" aria-disabled="true">Usuários</a>
        <?php endif; ?>
    </nav>
</aside>
<main class="main">
    <header class="topbar">
        <div class="topbar__title"><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></div>
        <?php if ($user): ?>
            <form class="logout-form" method="post" action="/logout">
                <?= \App\Core\Csrf::field() ?>
                <button class="button button--muted" type="submit">Sair</button>
            </form>
        <?php endif; ?>
    </header>
    <div class="content">
