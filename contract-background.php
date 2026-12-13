<?php

declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

use App\Models\Contract;

require_login();
require_permission('reservations.create');

$id = (int) ($_GET['id'] ?? 0);
$contract = Contract::find($id);
if ($contract === null) {
    http_response_code(404);
    exit;
}

$name = basename((string) ($contract['background_path'] ?? ''));
if ($name === '') {
    $name = Contract::DEFAULT_BACKGROUND;
}
$file = Contract::backgroundDirectory() . '/' . $name;
if (!is_file($file)) {
    http_response_code(404);
    exit;
}

$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime = (string) $finfo->file($file);
if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
    http_response_code(404);
    exit;
}

header('Content-Type: ' . $mime);
header('Content-Length: ' . (string) filesize($file));
header('Cache-Control: private, max-age=300');
header('X-Content-Type-Options: nosniff');
readfile($file);
