<?php

declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

use App\Models\Floorplan;

require_login();
require_permission('areas.view');

$plan = Floorplan::current();

if ($plan === null || (string) $plan['image_path'] === '') {
    not_found('No floor plan has been uploaded yet.');
}

$directory = realpath(STORAGE_PATH . '/floorplans');
$file = realpath(STORAGE_PATH . '/floorplans/' . basename((string) $plan['image_path']));

if ($directory === false || $file === false
    || !str_starts_with($file, $directory . DIRECTORY_SEPARATOR)
    || !is_file($file)) {
    not_found('The floor plan image is missing.');
}

$mime = match (strtolower(pathinfo($file, PATHINFO_EXTENSION))) {
    'jpg', 'jpeg' => 'image/jpeg',
    'png' => 'image/png',
    'webp' => 'image/webp',
    default => null,
};

if ($mime === null) {
    not_found('Unsupported floor plan image.');
}

header('Content-Type: ' . $mime);
header('Content-Length: ' . (string) filesize($file));
header('Content-Disposition: inline; filename="floorplan.' . strtolower(pathinfo($file, PATHINFO_EXTENSION)) . '"');
header('Cache-Control: private, max-age=300');
header('X-Content-Type-Options: nosniff');

readfile($file);
