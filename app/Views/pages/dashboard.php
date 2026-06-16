<?php

$safe = static fn ($value): string => htmlspecialchars((string) ($value ?? '-'), ENT_QUOTES, 'UTF-8');
?>
<section class="page-header">
    <h1>Dashboard inicial</h1>
    <p>Base autenticada para evoluir os módulos do CRM Munó.</p>
</section>

<section class="panel">
    <div class="panel__header">
        <h2 class="panel__title">Usuário logado</h2>
    </div>
    <div class="panel__body">
        <div class="info-grid">
            <div class="info-item">
                <div class="info-item__label">Nome</div>
                <div class="info-item__value"><?= $safe($user['nome'] ?? null) ?></div>
            </div>
            <div class="info-item">
                <div class="info-item__label">Papel</div>
                <div class="info-item__value"><?= $safe($user['papel'] ?? null) ?></div>
            </div>
            <div class="info-item">
                <div class="info-item__label">Vendedor ID</div>
                <div class="info-item__value"><?= $safe($user['vendedor_id'] ?? null) ?></div>
            </div>
            <div class="info-item">
                <div class="info-item__label">Arquiteto ID</div>
                <div class="info-item__value"><?= $safe($user['arquiteto_id'] ?? null) ?></div>
            </div>
        </div>
    </div>
</section>

<section class="panel">
    <div class="panel__header">
        <h2 class="panel__title">Status da fundação</h2>
    </div>
    <div class="panel__body">
        <div class="notice">
            O CRM está na fase inicial: ambiente, banco, login, sessão e permissões estão preparados para os próximos módulos.
        </div>
    </div>
</section>

<section class="panel">
    <div class="panel__header">
        <h2 class="panel__title">Diagnóstico local</h2>
    </div>
    <div class="panel__body">
        <ul class="status-list">
            <li>
                <span>PHP <?= $safe($diagnostics['php_version'] ?? null) ?></span>
                <span class="badge badge--success">Ativo</span>
            </li>
            <li>
                <span>Extensão PDO MySQL</span>
                <span class="badge <?= !empty($diagnostics['pdo_mysql']) ? 'badge--success' : 'badge--danger' ?>">
                    <?= !empty($diagnostics['pdo_mysql']) ? 'Ativa' : 'Inativa' ?>
                </span>
            </li>
            <li>
                <span>Conexão com banco</span>
                <span class="badge <?= !empty($diagnostics['database']) ? 'badge--success' : 'badge--danger' ?>">
                    <?= !empty($diagnostics['database']) ? 'Conectado' : 'Falhou' ?>
                </span>
            </li>
            <li>
                <span>Sessão PHP</span>
                <span class="badge <?= !empty($diagnostics['session']) ? 'badge--success' : 'badge--danger' ?>">
                    <?= !empty($diagnostics['session']) ? 'Ativa' : 'Inativa' ?>
                </span>
            </li>
        </ul>
    </div>
</section>

<section class="panel">
    <div class="panel__header">
        <h2 class="panel__title">Permissões carregadas</h2>
    </div>
    <div class="panel__body">
        <ul class="status-list">
            <?php foreach ($permissions as $permission): ?>
                <li>
                    <span><?= $safe($permission) ?></span>
                    <span class="badge badge--success">Permitido</span>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
</section>
