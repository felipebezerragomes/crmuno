<?php

declare(strict_types=1);

namespace App\Core;

class Permission
{
    public static function can(string $permission, ?array $user = null): bool
    {
        $user = $user ?? Auth::user();

        if (!$user || empty($user['papel'])) {
            return false;
        }

        $permissions = require BASE_PATH . '/config/permissions.php';
        $rolePermissions = $permissions[$user['papel']] ?? [];

        return in_array($permission, $rolePermissions, true);
    }

    public static function forCurrentUser(): array
    {
        $user = Auth::user();

        if (!$user) {
            return [];
        }

        $permissions = require BASE_PATH . '/config/permissions.php';

        return $permissions[$user['papel']] ?? [];
    }

    public static function requirePermission(string $permission): void
    {
        Auth::requireLogin();

        if (!self::can($permission)) {
            Flash::error('Acesso negado.');
            Response::redirect('/dashboard');
        }
    }

    public static function requireAny(array $permissions): void
    {
        Auth::requireLogin();

        foreach ($permissions as $permission) {
            if (self::can($permission)) {
                return;
            }
        }

        Flash::error('Acesso negado.');
        Response::redirect('/dashboard');
    }
}
