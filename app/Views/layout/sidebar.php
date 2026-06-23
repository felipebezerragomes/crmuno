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

$menu = [
    ['/dashboard', 'Dashboard', true],
    ['/usuarios', 'Usuarios', Permission::can('usuarios.view')],
    ['/vendedores', 'Vendedores', Permission::can('vendedores.view')],
    ['/escritorios', 'Escritorios', Permission::can('escritorios.view_all') || Permission::can('escritorios.view_own')],
    ['/arquitetos', 'Especificadores', Permission::can('arquitetos.view_all') || Permission::can('arquitetos.view_own')],
    ['/clientes', 'Clientes', Permission::can('clientes.view_all') || Permission::can('clientes.view_own')],
    ['/funil', 'Funil', Permission::can('funil.view_all') || Permission::can('funil.view_own')],
    ['/negociacoes', 'Negociacoes', Permission::can('negociacoes.view_all') || Permission::can('negociacoes.view_own')],
    ['/atividades', 'Atividades', Permission::can('atividades.view_all') || Permission::can('atividades.view_own')],
    ['/tentativas-reuniao', 'Tentativas de Reuniao', Permission::can('tentativas.view_all') || Permission::can('tentativas.view_own')],
    ['/reunioes', 'Reunioes', Permission::can('reunioes.view_all') || Permission::can('reunioes.view_own')],
    ['/orcamentos', 'Orcamentos', Permission::can('orcamentos.view_all') || Permission::can('orcamentos.view_own')],
    ['/produtos', 'Produtos', Permission::can('produtos.view_all') || Permission::can('produtos.view_active')],
    ['/eventos', 'Eventos', Permission::can('eventos.view_all') || Permission::can('eventos.view_own')],
    ['/circulo', 'Circulo Muno', Permission::can('circulo.dashboard.view_all') || Permission::can('circulo.dashboard.view_own')],
    ['/importacoes', 'Importacoes', Permission::can('importacoes.view_all') || Permission::can('importacoes.view_own')],
    ['/historico-comercial', 'Historico Comercial', Permission::can('historico.view_all') || Permission::can('historico.view_own')],
    ['/perfil', 'Perfil', Permission::can('perfil.view_own')],
];
?>
<aside class="sidebar">
    <div class="sidebar__brand">
        <div class="sidebar__title">CRM Munó</div>
        <div class="sidebar__subtitle">Carteira comercial</div>
    </div>
    <nav class="sidebar__nav" aria-label="Navegacao principal">
        <?php foreach ($menu as [$href, $label, $allowed]): ?>
            <?php if ($allowed): ?>
                <a class="sidebar__link<?= $isActive($href) ?>" href="<?= $safe($href) ?>"><?= $safe($label) ?></a>
            <?php endif; ?>
        <?php endforeach; ?>
    </nav>
    <?php if ($user): ?>
        <form class="sidebar__logout" method="post" action="/logout">
            <?= \App\Core\Csrf::field() ?>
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
            <div class="flash-stack" role="status" aria-live="polite">
                <?php foreach ($flashMessages as $flash): ?>
                    <div class="flash flash--<?= $safe($flash['type'] ?? 'info') ?>">
                        <?= $safe($flash['message'] ?? '') ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
