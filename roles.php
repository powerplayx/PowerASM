<?php

declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

use App\Models\Role;

$user = require_login();
require_permission('roles.view');

$roles = Role::all();
$permissionsByRole = Role::permissionsByRole();

\App\View::render('roles', [
    'title' => 'Roles & permissions',
    'active' => 'roles',
    'user' => $user,
    'roles' => $roles,
    'permissionsByRole' => $permissionsByRole,
]);
