<?php

declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

use App\Models\Zipcode;

require_login();
require_permission('reservations.create');

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: private, no-store');

$query = trim((string) ($_GET['q'] ?? ''));
$query = mb_substr($query, 0, 80);

if ($query === '') {
    echo json_encode(['ok' => true, 'results' => []], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $results = Zipcode::search($query, 12);
} catch (Throwable $e) {
    error_log('[ASM] Zipcode search failed: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'results' => [], 'error' => 'Address data is unavailable.'], JSON_UNESCAPED_UNICODE);
    exit;
}

echo json_encode(['ok' => true, 'results' => $results], JSON_UNESCAPED_UNICODE);
