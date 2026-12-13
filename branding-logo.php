<?php

declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

use App\Models\Branding;

$branding = Branding::current();
$logo = $branding['logo_path'];

if ($logo === null || $logo === '') {
    http_response_code(404);
    exit;
}

$file = Branding::logoDirectory() . '/' . basename($logo);
if (!is_file($file)) {
    http_response_code(404);
    exit;
}

$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime = (string) $finfo->file($file);
$allowed = [
    'image/jpeg' => 'image/jpeg',
    'image/png' => 'image/png',
    'image/webp' => 'image/webp',
];

if (!isset($allowed[$mime])) {
    http_response_code(404);
    exit;
}

header('Content-Type: ' . $allowed[$mime]);
header('Content-Length: ' . (string) filesize($file));
header('Cache-Control: public, max-age=3600');
header('X-Content-Type-Options: nosniff');
readfile($file);
