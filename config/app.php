<?php

declare(strict_types=1);

$env = static function (string $key, mixed $default = null): mixed {
    $value = getenv($key);

    return $value === false ? $default : $value;
};

return [
    'name' => $env('APP_NAME', 'CRM Munó'),
    'env' => $env('APP_ENV', 'local'),
    'debug' => filter_var($env('APP_DEBUG', true), FILTER_VALIDATE_BOOLEAN),
    'timezone' => $env('APP_TIMEZONE', 'America/Sao_Paulo'),
    'base_url' => rtrim((string) $env('APP_URL', 'http://localhost:8080'), '/'),
    'import_csv_max_bytes' => (int) $env('IMPORT_CSV_MAX_BYTES', 2097152),
];
