<?php

declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

use App\Models\Area;
use App\Models\Contract;
use App\Models\Reservation;

$user = require_login();
require_permission('dashboard.view');

$monthParam = trim((string) ($_GET['month'] ?? ''));
try {
    $monthStart = new DateTimeImmutable(
        preg_match('/^\d{4}-\d{2}$/', $monthParam) === 1 ? $monthParam . '-01' : date('Y-m-01')
    );
} catch (Exception) {
    $monthStart = new DateTimeImmutable(date('Y-m-01'));
}
$monthStart = $monthStart->setTime(0, 0);
$monthEnd = $monthStart->modify('+1 month');

// Six-week grid starting on Monday.
$gridStart = $monthStart->modify('-' . ((int) $monthStart->format('N') - 1) . ' days');
$gridEnd = $gridStart->modify('+42 days');

$ownerId = (int) ($_GET['owner_id'] ?? 0);
$viewAll = can('reservations.view_all');
$userId = (int) $user['id'];

$reservations = Reservation::forCalendar(
    $gridStart->format('Y-m-d H:i:s'),
    $gridEnd->format('Y-m-d H:i:s'),
    null,
    $userId,
    $viewAll
);

$days = [];
for ($i = 0; $i < 42; $i++) {
    $date = $gridStart->modify("+{$i} days");
    $days[$date->format('Y-m-d')] = ['date' => $date, 'events' => [], 'contracts' => []];
}

foreach ($reservations as $reservation) {
    $key = substr((string) $reservation['starts_at'], 0, 10);
    if (isset($days[$key])) {
        $days[$key]['events'][] = $reservation;
    }
}

// Contracts appear on their own date, with owner and area size. They need
// reservations.create to open, so only show them when the role can.
$showContracts = can('reservations.create');
$contracts = $showContracts
    ? Contract::forCalendar(
        $gridStart->format('Y-m-d'),
        $gridEnd->format('Y-m-d'),
        $ownerId > 0 ? $ownerId : null
    )
    : [];
$owners = $showContracts ? Contract::calendarOwners() : [];

foreach ($contracts as $contract) {
    $key = substr((string) $contract['contract_date'], 0, 10);
    if (isset($days[$key])) {
        $days[$key]['contracts'][] = $contract;
    }
}

$areas = Area::all();
$prevMonth = $monthStart->modify('-1 month')->format('Y-m');
$nextMonth = $monthStart->modify('+1 month')->format('Y-m');

\App\View::render('calendar', [
    'title' => 'Calendar',
    'active' => 'calendar',
    'user' => $user,
    'monthStart' => $monthStart,
    'days' => $days,
    'areas' => $areas,
    'owners' => $owners,
    'ownerId' => $ownerId,
    'prevMonth' => $prevMonth,
    'nextMonth' => $nextMonth,
    'totalEvents' => count($reservations),
    'totalContracts' => count($contracts),
    'showContracts' => $showContracts,
]);
