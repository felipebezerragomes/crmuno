<?php

declare(strict_types=1);

$env = static function (string $key, mixed $default = null): mixed {
    $value = getenv($key);

    return $value === false ? $default : $value;
};

return [
    'host' => $env('DB_HOST', 'db'),
    'port' => (int) $env('DB_PORT', 3306),
    'database' => $env('DB_DATABASE', 'crmuno'),
    'username' => $env('DB_USERNAME', 'crmuno'),
    'password' => $env('DB_PASSWORD', 'crmuno'),
    'charset' => $env('DB_CHARSET', 'utf8mb4'),
    'options' => [
        \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
        \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
        \PDO::ATTR_EMULATE_PREPARES => false,
    ],
];
