<?php
declare(strict_types=1);

date_default_timezone_set('Europe/Moscow');
$config = is_file(__DIR__.'/../local.php') ? require __DIR__.'/../local.php' : [];
function setting(string $key, string $fallback = ''): string {
    global $config;
    return getenv($key) ?: ($config[$key] ?? $fallback);
}

function db(): PDO {
    static $connection;
    if (!$connection) {
        $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            setting('DB_HOST','127.0.0.1'), setting('DB_PORT','3306'), setting('DB_NAME','port'));
        $connection = new PDO($dsn, setting('DB_USER','port'), setting('DB_PASS'), [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        $connection->exec("SET time_zone = '+03:00'");
    }
    return $connection;
}

function query(string $sql, array $params = []): PDOStatement {
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}
