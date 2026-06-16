<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Permission;
use App\Core\Response;

class DashboardController
{
    public function index(): void
    {
        Auth::requireLogin();

        Response::view('pages/dashboard', [
            'title' => 'Dashboard',
            'user' => Auth::user(),
            'permissions' => Permission::forCurrentUser(),
            'diagnostics' => [
                'php_version' => PHP_VERSION,
                'pdo_mysql' => extension_loaded('pdo_mysql'),
                'database' => Database::check(),
                'session' => session_status() === PHP_SESSION_ACTIVE,
            ],
        ]);
    }
}
