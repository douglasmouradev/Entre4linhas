<?php

declare(strict_types=1);

use App\Core\Env;

spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    $baseDir = __DIR__ . '/../app/';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $relativeClass = substr($class, strlen($prefix));
    $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

Env::load(__DIR__ . '/../.env');

$dsn = sprintf(
    'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
    Env::get('DB_HOST', '127.0.0.1'),
    Env::get('DB_PORT', '3306'),
    Env::get('DB_DATABASE', 'entre4linhas')
);

$pdo = new PDO(
    $dsn,
    Env::get('DB_USERNAME', 'root'),
    Env::get('DB_PASSWORD', ''),
    [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]
);

$pdo->exec(
    'CREATE TABLE IF NOT EXISTS schema_migrations (
        id INT PRIMARY KEY AUTO_INCREMENT,
        filename VARCHAR(255) NOT NULL UNIQUE,
        executed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
);

$executed = $pdo->query('SELECT filename FROM schema_migrations')->fetchAll();
$executedMap = array_flip(array_column($executed, 'filename'));

$migrationDir = __DIR__ . '/../database/migrations';
$files = glob($migrationDir . '/*.sql');
sort($files);

foreach ($files as $file) {
    $filename = basename($file);
    if (isset($executedMap[$filename])) {
        continue;
    }

    echo "Running {$filename}..." . PHP_EOL;
    $sql = file_get_contents($file);
    if ($sql === false) {
        throw new RuntimeException("Could not read migration: {$filename}");
    }

    $pdo->beginTransaction();
    try {
        $pdo->exec($sql);
        $stmt = $pdo->prepare('INSERT INTO schema_migrations (filename) VALUES (:filename)');
        $stmt->execute(['filename' => $filename]);
        $pdo->commit();
        echo "Done {$filename}" . PHP_EOL;
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

echo 'Migrations up to date.' . PHP_EOL;
