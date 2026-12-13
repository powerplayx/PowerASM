<?php

declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

use App\Models\CustomerRegistration;

$user = require_login();
require_permission('reservations.create');

$id = (int) ($_GET['id'] ?? 0);
$registration = CustomerRegistration::find($id);

if ($registration === null || (string) ($registration['logo_path'] ?? '') === '') {
    not_found('That logo does not exist.');
}

$filename = basename((string) $registration['logo_path']);
$path = STORAGE_PATH . '/customer-logos/' . $filename;

if (!is_file($path)) {
    not_found('That logo does not exist.');
}

$info = getimagesize($path);
if ($info === false) {
    not_found('That logo does not exist.');
}

$mime = (string) ($info['mime'] ?? 'application/octet-stream');
header('Content-Type: ' . $mime);
header('Content-Length: ' . (string) filesize($path));
header('Cache-Control: private, max-age=86400');
readfile($path);
exit;
