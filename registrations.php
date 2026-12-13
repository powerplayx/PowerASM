<?php

declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

use App\Models\CustomerRegistration;

$user = require_login();
require_permission('reservations.create');

$filters = [
    'q' => trim((string) ($_GET['q'] ?? '')),
    'type' => trim((string) ($_GET['type'] ?? '')),
    'auction_only' => (string) ($_GET['auction_only'] ?? '') === '1',
];
if ($filters['type'] !== '' && !isset(CustomerRegistration::TYPES[$filters['type']])) {
    $filters['type'] = '';
}

$page = max(1, (int) ($_GET['page'] ?? 1));
$result = CustomerRegistration::paginate($filters, $page, 20);

\App\View::render('registrations/index', [
    'title' => 'Customer records',
    'active' => 'registrations',
    'user' => $user,
    'filters' => $filters,
    'result' => $result,
]);
