<?php

use App\Core\Auth;
use App\Core\Permission;

$user = Auth::user();
$safe = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$isActive = static function (string $href) use ($currentPath): string {
    if ($href === '/dashboard') {
        return $currentPath === '/dashboard' ? ' is-active' : '';
    }

    return str_starts_with($currentPath, $href) ? ' is-active' : '';
};

$icon = static function (string $name): string {
    $icons = [
        'dashboard' => '<path d="M3 13h8V3H3v10Zm10 8h8V11h-8v10ZM3 21h8v-6H3v6Zm10-12h8V3h-8v6Z"/>',
        'chart' => '<path d="M3 3v18h18"/><path d="M7 16v-5"/><path d="M12 16V7"/><path d="M17 16v-3"/>',
        'users' => '<path d="M16 21v-2a4 4 0 0 0-4-4H7a4 4 0 0 0-4 4v2"/><circle cx="9.5" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
        'briefcase' => '<path d="M10 6V5a2 2 0 0 1 2-2h0a2 2 0 0 1 2 2v1"/><rect x="3" y="6" width="18" height="14" rx="2"/><path d="M3 12h18"/><path d="M12 12v2"/>',
        'home' => '<path d="m3 10 9-7 9 7"/><path d="M5 10v10h14V10"/><path d="M9 20v-6h6v6"/>',
        'pen' => '<path d="M12 20h9"/><path d="m16.5 3.5 4 4L8 20H4v-4L16.5 3.5Z"/>',
        'contact' => '<path d="M16 2v4"/><path d="M8 2v4"/><rect x="3" y="4" width="18" height="18" rx="2"/><circle cx="12" cy="11" r="3"/><path d="M7 20a5 5 0 0 1 10 0"/>',
        'kanban' => '<path d="M6 5v14"/><path d="M12 5v14"/><path d="M18 5v14"/><rect x="3" y="5" width="6" height="9" rx="1"/><rect x="9" y="5" width="6" height="14" rx="1"/><rect x="15" y="5" width="6" height="7" rx="1"/>',
        'deal' => '<path d="M20 7 9 18l-5-5"/><path d="M14 7h6v6"/>',
        'check' => '<path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>',
        'phone' => '<path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6A19.79 19.79 0 0 1 2.12 4.18 2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.12.9.31 1.77.57 2.61a2 2 0 0 1-.45 2.11L8 9.67a16 16 0 0 0 6.33 6.33l1.23-1.23a2 2 0 0 1 2.11-.45c.84.26 1.71.45 2.61.57A2 2 0 0 1 22 16.92Z"/>',
        'calendar' => '<path d="M8 2v4"/><path d="M16 2v4"/><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M3 10h18"/>',
        'file' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"/><path d="M14 2v6h6"/><path d="M8 13h8"/><path d="M8 17h5"/>',
        'box' => '<path d="m21 8-9-5-9 5 9 5 9-5Z"/><path d="M3 8v8l9 5 9-5V8"/><path d="M12 13v8"/>',
        'spark' => '<path d="M12 2 9.6 8.2 3 10l6.6 1.8L12 18l2.4-6.2L21 10l-6.6-1.8L12 2Z"/><path d="M19 16v5"/><path d="M21.5 18.5h-5"/>',
        'upload' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m17 8-5-5-5 5"/><path d="M12 3v12"/>',
        'history' => '<path d="M3 12a9 9 0 1 0 3-6.7"/><path d="M3 3v6h6"/><path d="M12 7v5l3 2"/>',
        'profile' => '<circle cx="12" cy="8" r="4"/><path d="M4 22a8 8 0 0 1 16 0"/>',
        'logout' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/>',
    ];

    $paths = $icons[$name] ?? $icons['dashboard'];

    return '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">' . $paths . '</svg>';
};

$menu = [
    ['/dashboard', 'Dashboard', 'dashboard', true],
    ['/relatorios', 'Relatorios', 'chart', Permission::can('relatorios.view_all') || Permission::can('relatorios.view_own')],
    ['/usuarios', 'Usuários', 'users', Permission::can('usuarios.view')],
    ['/vendedores', 'Vendedores', 'briefcase', Permission::can('vendedores.view')],
    ['/escritorios', 'Escritórios', 'home', Permission::can('escritorios.view_all') || Permission::can('escritorios.view_own')],
    ['/arquitetos', 'Especificadores', 'pen', Permission::can('arquitetos.view_all') || Permission::can('arquitetos.view_own')],
    ['/clientes', 'Clientes', 'contact', Permission::can('clientes.view_all') || Permission::can('clientes.view_own')],
    ['/funil', 'Funil', 'kanban', Permission::can('funil.view_all') || Permission::can('funil.view_own')],
    ['/negociacoes', 'Negociações', 'deal', Permission::can('negociacoes.view_all') || Permission::can('negociacoes.view_own')],
    ['/atividades', 'Atividades', 'check', Permission::can('atividades.view_all') || Permission::can('atividades.view_own')],
    ['/tentativas-reuniao', 'Tentativas de Reunião', 'phone', Permission::can('tentativas.view_all') || Permission::can('tentativas.view_own')],
    ['/reunioes', 'Reuniões', 'calendar', Permission::can('reunioes.view_all') || Permission::can('reunioes.view_own')],
    ['/orcamentos', 'Orçamentos', 'file', Permission::can('orcamentos.view_all') || Permission::can('orcamentos.view_own')],
    ['/produtos', 'Produtos', 'box', Permission::can('produtos.view_all') || Permission::can('produtos.view_active')],
    ['/eventos', 'Eventos', 'spark', Permission::can('eventos.view_all') || Permission::can('eventos.view_own')],
    ['/circulo', 'Círculo Munó', 'spark', Permission::can('circulo.dashboard.view_all') || Permission::can('circulo.dashboard.view_own')],
    ['/importacoes', 'Importações', 'upload', Permission::can('importacoes.view_all') || Permission::can('importacoes.view_own')],
    ['/historico-comercial', 'Histórico Comercial', 'history', Permission::can('historico.view_all') || Permission::can('historico.view_own')],
    ['/perfil', 'Perfil', 'profile', Permission::can('perfil.view_own')],
];
?>
<aside class="sidebar">
    <div class="sidebar__brand">
        <img class="sidebar__mark" src="/assets/img/muno-mark.png" alt="">
        <div>
            <div class="sidebar__title">CRM Munó</div>
            <div class="sidebar__subtitle">Carteira comercial</div>
        </div>
    </div>
    <nav class="sidebar__nav" aria-label="Navegação principal">
        <?php foreach ($menu as [$href, $label, $iconName, $allowed]): ?>
            <?php if ($allowed): ?>
                <a class="sidebar__link<?= $isActive($href) ?>" href="<?= $safe($href) ?>">
                    <span class="sidebar__icon"><?= $icon($iconName) ?></span>
                    <span class="sidebar__label"><?= $safe($label) ?></span>
                </a>
            <?php endif; ?>
        <?php endforeach; ?>
    </nav>
    <?php if ($user): ?>
        <form class="sidebar__logout" method="post" action="/logout">
            <?= \App\Core\Csrf::field() ?>
            <button class="button button--muted" type="submit">
                <span class="sidebar__icon"><?= $icon('logout') ?></span>
                <span>Sair</span>
            </button>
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
            <div class="flash-stack" role="status" aria-live="polite">
                <?php foreach ($flashMessages as $flash): ?>
                    <div class="flash flash--<?= $safe($flash['type'] ?? 'info') ?>">
                        <?= $safe($flash['message'] ?? '') ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
