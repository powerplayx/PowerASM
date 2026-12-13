<?php

declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

use App\Models\Area;
use App\Models\Reservation;

$user = require_login();
require_permission('reservations.view_all');

Reservation::autoComplete();

$filters = [
    'q' => trim((string) ($_GET['q'] ?? '')),
    'status' => (string) ($_GET['status'] ?? ''),
    'area_id' => (int) ($_GET['area_id'] ?? 0),
    'date' => trim((string) ($_GET['date'] ?? '')),
    'from' => trim((string) ($_GET['from'] ?? '')),
    'to' => trim((string) ($_GET['to'] ?? '')),
    'mine' => !empty($_GET['mine']) ? 1 : 0,
];

$page = max(1, (int) ($_GET['page'] ?? 1));
$viewAll = can('reservations.view_all');
$userId = (int) $user['id'];

$result = Reservation::paginate($filters, $page, 12, $userId, $viewAll);
$statusCounts = Reservation::statusCounts($userId, $viewAll);
$areas = Area::options(false);

$activeFilters = array_filter([
    'q' => $filters['q'],
    'area_id' => $filters['area_id'] > 0 ? (string) $filters['area_id'] : '',
    'date' => $filters['date'],
    'from' => $filters['from'],
    'to' => $filters['to'],
    'mine' => $filters['mine'] ? '1' : '',
], static fn (string $value): bool => $value !== '');

$tabLink = static function (string $status) use ($activeFilters): string {
    $query = $activeFilters;
    if ($status !== '') {
        $query['status'] = $status;
    }

    return url('reservations.php') . ($query !== [] ? '?' . http_build_query($query) : '');
};

$hasFilters = $activeFilters !== [] || ($filters['status'] !== '' && $filters['status'] !== 'all');

\App\View::render('reservations/index', [
    'title' => 'Reservations',
    'active' => 'reservations',
    'user' => $user,
    'filters' => $filters,
    'result' => $result,
    'statusCounts' => $statusCounts,
    'areas' => $areas,
    'activeFilters' => $activeFilters,
    'tabLink' => $tabLink,
    'hasFilters' => $hasFilters,
]);
