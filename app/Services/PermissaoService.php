<?php

declare(strict_types=1);

namespace App\Services;

class PermissaoService
{
    public function listByRole(string $role): array
    {
        $permissions = require BASE_PATH . '/config/permissions.php';

        return $permissions[$role] ?? [];
    }
}
