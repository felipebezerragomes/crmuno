<?php

declare(strict_types=1);

return [
    'admin' => [
        'usuarios.view',
        'usuarios.create',
        'usuarios.update',
        'usuarios.deactivate',
        'usuarios.password',
        'vendedores.view',
        'vendedores.create',
        'vendedores.update',
        'vendedores.deactivate',
        'arquitetos.view',
        'arquitetos.create',
        'arquitetos.update',
        'arquitetos.deactivate',
        'dashboard.view_all',
        'perfil.view_own',
    ],
    'vendedor' => [
        'dashboard.view_own',
        'perfil.view_own',
    ],
    'especificador' => [
        'dashboard.view_self',
        'perfil.view_own',
    ],
];
