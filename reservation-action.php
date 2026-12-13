<?php

declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

use App\Models\Reservation;

$user = require_login();

if (!is_post()) {
    redirect('dashboard.php');
}

csrf_verify();

$id = (int) ($_POST['id'] ?? 0);
$action = (string) ($_POST['action'] ?? '');
$note = trim((string) ($_POST['note'] ?? ''));

$reservation = Reservation::find($id);
if ($reservation === null) {
    flash('error', 'That reservation no longer exists.');
    redirect('dashboard.php');
}
if (!Reservation::canView($reservation)) {
    forbidden();
}

try {
    if ($action === 'delete') {
        if (!Reservation::canDelete($reservation)) {
            forbidden();
        }
        Reservation::delete($id, $user);
        flash('success', 'Reservation deleted.');
        redirect('dashboard.php');
    }

    $result = Reservation::transition($id, $action, $user, $note);
    flash('success', $result['message']);
} catch (DomainException $e) {
    flash('error', $e->getMessage());
}

back('dashboard.php');
