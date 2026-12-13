<?php

declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

use App\Models\Area;
use App\Models\Reservation;

$user = require_login();
require_permission('dashboard.view');

Reservation::autoComplete();

$userId = (int) $user['id'];
$viewAll = can('reservations.view_all');
$stats = Reservation::stats($userId, $viewAll);

$todayList = Reservation::forDay(today(), $userId, $viewAll);
$pending = can('reservations.approve') ? Reservation::pendingApprovals(4) : [];
$upcoming = Reservation::upcomingForUser($userId, 5);
$weekSeries = Reservation::dailyCounts(7, $userId, $viewAll);
$maxDay = max(1, ...array_column($weekSeries, 'count'));
$weekTotal = array_sum(array_column($weekSeries, 'count'));
$confirmedToday = count(array_filter(
    $todayList,
    static fn (array $row): bool => in_array((string) $row['status'], ['approved', 'checked_in', 'completed'], true)
));

$allAreas = Area::all();
$areas = array_slice($allAreas, 0, 4);
$activeAreaCount = count(array_filter($allAreas, static fn (array $a): bool => (int) $a['is_active'] === 1));

$hour = (int) date('G');
$greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
$nameParts = preg_split('/\s+/u', trim((string) $user['full_name'])) ?: [];
$firstName = $nameParts[0] ?? (string) $user['full_name'];

\App\View::render('dashboard', [
    'title' => 'Dashboard',
    'active' => 'dashboard',
    'user' => $user,
    'greeting' => $greeting,
    'firstName' => $firstName,
    'stats' => $stats,
    'todayList' => $todayList,
    'confirmedToday' => $confirmedToday,
    'pending' => $pending,
    'upcoming' => $upcoming,
    'weekSeries' => $weekSeries,
    'maxDay' => $maxDay,
    'weekTotal' => $weekTotal,
    'areas' => $areas,
    'activeAreaCount' => $activeAreaCount,
]);
