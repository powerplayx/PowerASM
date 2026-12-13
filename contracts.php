<?php

declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

use App\Models\Contract;

$user = require_login();
require_permission('reservations.create');

\App\View::render('contracts/index', [
    'title' => 'Contracts',
    'active' => 'contracts',
    'user' => $user,
    'contracts' => Contract::all(),
]);
