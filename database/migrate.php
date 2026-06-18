<?php

declare(strict_types=1);

use App\Core\Database;

define('BASE_PATH', dirname(__DIR__));

spl_autoload_register(function (string $class): void {
    $prefix = 'App\\';

    if (strncmp($prefix, $class, strlen($prefix)) !== 0) {
        return;
    }

    $relativeClass = substr($class, strlen($prefix));
    $file = BASE_PATH . '/app/' . str_replace('\\', '/', $relativeClass) . '.php';

    if (is_file($file)) {
        require $file;
    }
});

$appConfig = require BASE_PATH . '/config/app.php';
date_default_timezone_set($appConfig['timezone']);

$pdo = Database::connection();
$pdo->exec(
    'CREATE TABLE IF NOT EXISTS migrations (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        migration VARCHAR(255) NOT NULL,
        executed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY migrations_migration_unique (migration)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
);

$executed = $pdo->query('SELECT migration FROM migrations')->fetchAll(PDO::FETCH_COLUMN);
$executed = array_flip($executed ?: []);
$files = glob(BASE_PATH . '/database/migrations/*.sql') ?: [];
sort($files, SORT_STRING);

echo "CRM Munó migration runner\n";
echo "Banco: " . (require BASE_PATH . '/config/database.php')['database'] . "\n\n";

foreach ($files as $file) {
    $migration = basename($file);

    if (isset($executed[$migration])) {
        echo "[skip] {$migration}\n";
        continue;
    }

    echo "[run ] {$migration}\n";
    runSqlFile($pdo, $file);

    $statement = $pdo->prepare('INSERT INTO migrations (migration) VALUES (:migration)');
    $statement->execute(['migration' => $migration]);
    echo "[ ok ] {$migration}\n";
}

echo "\nConcluido.\n";

function runSqlFile(PDO $pdo, string $file): void
{
    $lines = file($file, FILE_IGNORE_NEW_LINES);

    if ($lines === false) {
        throw new RuntimeException('Nao foi possivel ler a migration: ' . $file);
    }

    $delimiter = ';';
    $buffer = '';

    foreach ($lines as $line) {
        $trimmed = trim($line);

        if ($trimmed === '' || str_starts_with($trimmed, '--')) {
            continue;
        }

        if (stripos($trimmed, 'DELIMITER ') === 0) {
            $delimiter = trim(substr($trimmed, 10));
            continue;
        }

        $buffer .= $line . "\n";

        if (!str_ends_with(rtrim($buffer), $delimiter)) {
            continue;
        }

        $statement = substr(rtrim($buffer), 0, -strlen($delimiter));
        $statement = trim($statement);
        $buffer = '';

        if ($statement !== '') {
            $pdo->exec($statement);
        }
    }

    $remaining = trim($buffer);

    if ($remaining !== '') {
        $pdo->exec($remaining);
    }
}
