<?php

declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

use App\Models\BrandLogo;

$key = trim((string) ($_GET['b'] ?? ''));
$brand = BrandLogo::byKey($key);

if ($brand === null) {
    http_response_code(404);
    exit;
}

$brands = BrandLogo::raw();
$file = BrandLogo::filePath($brands[$key]['file']);

if (!is_file($file)) {
    http_response_code(404);
    exit;
}

header('Content-Type: image/png');
header('Content-Length: ' . (string) filesize($file));
header('Cache-Control: public, max-age=86400');
header('X-Content-Type-Options: nosniff');
readfile($file);
