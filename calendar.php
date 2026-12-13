<?php

declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

use App\Models\Area;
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

$areaId = (int) ($_GET['area_id'] ?? 0);
$viewAll = can('reservations.view_all');
$userId = (int) $user['id'];

$reservations = Reservation::forCalendar(
    $gridStart->format('Y-m-d H:i:s'),
    $gridEnd->format('Y-m-d H:i:s'),
    $areaId > 0 ? $areaId : null,
    $userId,
    $viewAll
);

$days = [];
for ($i = 0; $i < 42; $i++) {
    $date = $gridStart->modify("+{$i} days");
    $days[$date->format('Y-m-d')] = ['date' => $date, 'events' => []];
}

foreach ($reservations as $reservation) {
    $key = substr((string) $reservation['starts_at'], 0, 10);
    if (isset($days[$key])) {
        $days[$key]['events'][] = $reservation;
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
    'areaId' => $areaId,
    'prevMonth' => $prevMonth,
    'nextMonth' => $nextMonth,
    'totalEvents' => count($reservations),
]);
