<?php

if (PHP_SAPI !== 'cli') {
    $remoteAddress = $_SERVER['REMOTE_ADDR'] ?? '';
    if (!in_array($remoteAddress, ['127.0.0.1', '::1'], true)) {
        http_response_code(403);
        exit('This database check is available only from the local machine.');
    }

    header('Content-Type: text/plain; charset=utf-8');
}

require_once __DIR__ . '/../config/database.php';

try {
    $statement = $pdo->query(
        'SELECT DATABASE() AS database_name, VERSION() AS server_version'
    );
    $result = $statement->fetch();

    if (!$result || $result['database_name'] !== $dbname) {
        throw new RuntimeException('Unexpected database selected.');
    }

    echo "Database connection successful." . PHP_EOL;
    echo 'Database: ' . $result['database_name'] . PHP_EOL;
    echo 'MySQL/MariaDB version: ' . $result['server_version'] . PHP_EOL;
} catch (PDOException | RuntimeException $e) {
    error_log('Database check failed: ' . $e->getMessage());
    http_response_code(500);
    echo "Database connection test failed. Check config/database.php and ensure MySQL is running." . PHP_EOL;
}
