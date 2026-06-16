<?php

$safe = static fn ($value): string => htmlspecialchars((string) ($value ?? '-'), ENT_QUOTES, 'UTF-8');
?>
<section class="page-header">
    <div>
        <h1>Perfil</h1>
        <p>Dados basicos do acesso atual.</p>
    </div>
</section>

<section class="panel">
    <div class="panel__body">
        <div class="info-grid">
            <div class="info-item">
                <div class="info-item__label">Nome</div>
                <div class="info-item__value"><?= $safe($usuario['nome'] ?? null) ?></div>
            </div>
            <div class="info-item">
                <div class="info-item__label">E-mail</div>
                <div class="info-item__value"><?= $safe($usuario['email'] ?? null) ?></div>
            </div>
            <div class="info-item">
                <div class="info-item__label">Papel</div>
                <div class="info-item__value"><?= $safe($usuario['papel'] ?? null) ?></div>
            </div>
            <div class="info-item">
                <div class="info-item__label">Ultimo login</div>
                <div class="info-item__value"><?= $safe($usuario['ultimo_login_em'] ?? null) ?></div>
            </div>
            <div class="info-item">
                <div class="info-item__label">Vendedor</div>
                <div class="info-item__value"><?= $safe($usuario['vendedor_nome'] ?? null) ?></div>
            </div>
            <div class="info-item">
                <div class="info-item__label">Especificador</div>
                <div class="info-item__value"><?= $safe($usuario['arquiteto_nome'] ?? null) ?></div>
            </div>
        </div>
    </div>
</section>
