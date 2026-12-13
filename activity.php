<?php

declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

use App\Database;

$user = require_login();
require_permission('activity.view');

$filters = [
    'q' => trim((string) ($_GET['q'] ?? '')),
    'category' => (string) ($_GET['category'] ?? ''),
    'from' => trim((string) ($_GET['from'] ?? '')),
    'to' => trim((string) ($_GET['to'] ?? '')),
];

$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 25;

$where = ['1 = 1'];
$params = [];

if ($filters['q'] !== '') {
    $like = '%' . addcslashes($filters['q'], '\\%_') . '%';
    $where[] = '(l.description LIKE ? OR l.action LIKE ? OR u.full_name LIKE ?)';
    array_push($params, $like, $like, $like);
}

if (in_array($filters['category'], ['auth', 'reservation', 'area', 'user', 'floorplan'], true)) {
    $where[] = 'l.action LIKE ?';
    $params[] = $filters['category'] . '.%';
}

if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $filters['from']) === 1) {
    $where[] = 'DATE(l.created_at) >= ?';
    $params[] = $filters['from'];
}

if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $filters['to']) === 1) {
    $where[] = 'DATE(l.created_at) <= ?';
    $params[] = $filters['to'];
}

$clause = ' WHERE ' . implode(' AND ', $where);
$from = ' FROM activity_log l LEFT JOIN users u ON u.id = l.user_id ';

$total = (int) Database::value('SELECT COUNT(*)' . $from . $clause, $params);
$pages = max(1, (int) ceil($total / $perPage));
$page = min(max(1, $page), $pages);
$offset = ($page - 1) * $perPage;

$rows = Database::fetchAll(
    'SELECT l.*, u.full_name AS user_name, u.username AS user_username, r.slug AS role_slug'
    . $from
    . ' LEFT JOIN roles r ON r.id = u.role_id'
    . $clause
    . ' ORDER BY l.created_at DESC, l.id DESC'
    . ' LIMIT ' . (int) $perPage . ' OFFSET ' . (int) $offset,
    $params
);

$hasFilters = $filters['q'] !== '' || $filters['category'] !== '' || $filters['from'] !== '' || $filters['to'] !== '';

\App\View::render('activity', [
    'title' => 'Activity log',
    'active' => 'activity',
    'user' => $user,
    'filters' => $filters,
    'rows' => $rows,
    'total' => $total,
    'page' => $page,
    'pages' => $pages,
    'perPage' => $perPage,
    'hasFilters' => $hasFilters,
]);
