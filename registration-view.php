<?php

declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

use App\Models\CustomerRegistration;

$user = require_login();
require_permission('reservations.create');

$id = (int) ($_GET['id'] ?? 0);
$registration = CustomerRegistration::find($id);

if ($registration === null) {
    not_found('That customer registration does not exist.');
}

\App\View::render('registrations/show', [
    'title' => 'Customer record',
    'active' => 'registrations',
    'user' => $user,
    'registration' => $registration,
]);
