<?php

declare(strict_types=1);

/**
 * Import Thai zipcode data from storage/tb_zipcode-1.json into the zipcodes
 * table. Safe to run repeatedly: existing location codes are refreshed.
 *
 *   php scripts/import-zipcodes.php
 */

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Models\Zipcode;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$file = BASE_PATH . '/storage/tb_zipcode-1.json';
if (!is_file($file)) {
    fwrite(STDERR, "Missing zipcode file: storage/tb_zipcode-1.json\n");
    exit(1);
}

try {
    $result = Zipcode::importFromJson($file);
} catch (Throwable $e) {
    fwrite(STDERR, 'Zipcode import failed: ' . $e->getMessage() . "\n");
    exit(1);
}

fwrite(
    STDOUT,
    'Zipcode import complete: '
    . $result['valid'] . ' valid, '
    . $result['inserted'] . ' inserted, '
    . $result['updated'] . ' updated, '
    . $result['unchanged'] . " unchanged.\n"
);
