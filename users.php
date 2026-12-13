<?php

declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

use App\Models\Role;
use App\Models\User;

$user = require_login();
require_permission('users.view');

$filters = [
    'q' => trim((string) ($_GET['q'] ?? '')),
    'role_id' => (int) ($_GET['role_id'] ?? 0),
    'status' => (string) ($_GET['status'] ?? ''),
];

$page = max(1, (int) ($_GET['page'] ?? 1));
$result = User::paginate($filters, $page, 12);
$roles = Role::all();
$hasFilters = $filters['q'] !== '' || $filters['role_id'] > 0 || $filters['status'] !== '';

\App\View::render('users/index', [
    'title' => 'Users',
    'active' => 'users',
    'user' => $user,
    'filters' => $filters,
    'result' => $result,
    'roles' => $roles,
    'hasFilters' => $hasFilters,
]);
