<?php

declare(strict_types=1);

return [
    'admin' => [
        'usuarios.view',
        'usuarios.create',
        'usuarios.update',
        'usuarios.delete',
        'dashboard.view_all',
        'crm.view_all',
        'config.manage',
    ],
    'vendedor' => [
        'dashboard.view_own',
        'crm.view_own',
        'clientes.view_own',
        'arquitetos.view_own',
        'negociacoes.view_own',
    ],
    'especificador' => [
        'portal.view',
        'perfil.view_own',
        'circulo.view_self',
        'eventos.view_invited',
    ],
];
