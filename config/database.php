<?php
declare(strict_types=1);

$databaseConfig = [];
foreach (['DB_HOST', 'DB_PORT', 'DB_NAME', 'DB_USER', 'DB_PASS'] as $name) {
    $value = getenv($name);
    if ($value === false || $value === '') {
        error_log('Missing required database environment variable: ' . $name);
        http_response_code(500);
        exit('Application configuration is incomplete.');
    }
    $databaseConfig[$name] = $value;
}

$dsn = sprintf(
    'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
    $databaseConfig['DB_HOST'],
    $databaseConfig['DB_PORT'],
    $databaseConfig['DB_NAME']
);

try {
    $pdo = new PDO($dsn, $databaseConfig['DB_USER'], $databaseConfig['DB_PASS'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec("SET time_zone = '+00:00'");
} catch (PDOException $exception) {
    error_log('Database connection failed: ' . $exception->getMessage());
    http_response_code(500);
    exit('The application database is unavailable.');
}
