<?php

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Permission;

$user = Auth::user();
$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/dashboard', PHP_URL_PATH) ?: '/dashboard';
$safe = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$isActive = static function (string $href) use ($currentPath): bool {
    if ($href === '/dashboard') {
        return $currentPath === '/dashboard';
    }

    return str_starts_with($currentPath, $href);
};

$menu = [
    ['label' => 'Dashboard', 'href' => '/dashboard', 'visible' => true],
    ['label' => 'Usuários', 'href' => '/usuarios', 'visible' => Permission::can('usuarios.view')],
    ['label' => 'Vendedores', 'href' => '/vendedores', 'visible' => Permission::can('vendedores.view')],
    ['label' => 'Especificadores', 'href' => '/arquitetos', 'visible' => Permission::can('arquitetos.view')],
    ['label' => 'Perfil', 'href' => '/perfil', 'visible' => Permission::can('perfil.view_own')],
];
?>
<aside class="sidebar">
    <div class="sidebar__brand">
        <div class="sidebar__title">CRM Munó</div>
        <div class="sidebar__subtitle">Comercial · Ateliê Industrial</div>
    </div>
    <nav class="sidebar__nav" aria-label="Navegação principal">
        <?php foreach ($menu as $item): ?>
            <?php if ($item['visible']): ?>
                <a class="sidebar__link <?= $isActive($item['href']) ? 'is-active' : '' ?>" href="<?= $safe($item['href']) ?>">
                    <?= $safe($item['label']) ?>
                </a>
            <?php endif; ?>
        <?php endforeach; ?>
    </nav>

    <?php if ($user): ?>
        <form class="sidebar__logout" method="post" action="/logout">
            <?= Csrf::field() ?>
            <button class="button button--muted" type="submit">Sair</button>
        </form>
    <?php endif; ?>
</aside>
<main class="main">
    <header class="topbar">
        <div>
            <div class="topbar__title"><?= $safe($title) ?></div>
            <?php if ($user): ?>
                <div class="topbar__meta"><?= $safe($user['nome']) ?> · <?= $safe($user['papel']) ?></div>
            <?php endif; ?>
        </div>
    </header>
    <div class="content">
        <?php if (!empty($flashMessages)): ?>
            <div class="flash-stack">
                <?php foreach ($flashMessages as $flash): ?>
                    <div class="flash flash--<?= $safe($flash['type']) ?>">
                        <?= $safe($flash['message']) ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
