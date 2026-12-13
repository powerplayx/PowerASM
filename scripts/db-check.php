<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Database;

$config = (array) config('db', []);
$pdo = Database::pdo();

echo "Database connection OK\n";
echo 'Host: ' . (string) ($config['host'] ?? '') . ':' . (int) ($config['port'] ?? 0) . "\n";
echo 'Database: ' . (string) ($config['name'] ?? '') . "\n";
echo 'User: ' . (string) ($config['user'] ?? '') . "\n";
echo 'Server: ' . (string) Database::value('SELECT VERSION()') . "\n";
echo 'Tables: ' . (int) Database::value(
    'SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE()'
) . "\n";
