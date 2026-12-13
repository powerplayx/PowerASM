<?php

declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

use App\Models\Reservation;

$user = require_login();

$id = (int) ($_GET['id'] ?? 0);
$reservation = Reservation::find($id);

if ($reservation === null) {
    not_found('That reservation does not exist.');
}
if (!Reservation::canView($reservation)) {
    forbidden();
}

$timeline = [];
$timeline[] = [
    'icon' => 'plus',
    'tone' => 'teal',
    'title' => 'Requested',
    'time' => (string) $reservation['created_at'],
    'text' => $reservation['requester_name'] . ' created this reservation.',
];

if ($reservation['approved_at'] !== null) {
    if ((string) $reservation['status'] === 'rejected') {
        $timeline[] = [
            'icon' => 'x-circle',
            'tone' => 'danger',
            'title' => 'Rejected',
            'time' => (string) $reservation['approved_at'],
            'text' => ($reservation['approver_name'] ?? 'A manager') . ' rejected the request.'
                . ($reservation['decision_note'] !== null && $reservation['decision_note'] !== ''
                    ? ' Reason: ' . $reservation['decision_note']
                    : ''),
        ];
    } else {
        $timeline[] = [
            'icon' => 'check-circle',
            'tone' => 'info',
            'title' => 'Approved',
            'time' => (string) $reservation['approved_at'],
            'text' => ($reservation['approver_name'] ?? 'A manager') . ' approved the booking.'
                . ($reservation['decision_note'] !== null && $reservation['decision_note'] !== ''
                    ? ' Note: ' . $reservation['decision_note']
                    : ''),
        ];
    }
}

if ($reservation['checked_in_at'] !== null) {
    $timeline[] = [
        'icon' => 'user',
        'tone' => 'active',
        'title' => 'Checked in',
        'time' => (string) $reservation['checked_in_at'],
        'text' => ($reservation['checked_in_by_name'] ?? 'Front desk') . ' checked the guest in.',
    ];
}

if ($reservation['completed_at'] !== null) {
    $timeline[] = [
        'icon' => 'check',
        'tone' => 'success',
        'title' => 'Completed',
        'time' => (string) $reservation['completed_at'],
        'text' => 'The reservation was completed.',
    ];
}

if ($reservation['cancelled_at'] !== null) {
    $timeline[] = [
        'icon' => 'x-circle',
        'tone' => 'muted',
        'title' => 'Cancelled',
        'time' => (string) $reservation['cancelled_at'],
        'text' => ($reservation['cancelled_by_name'] ?? 'A user') . ' cancelled the reservation.'
            . ($reservation['cancel_note'] !== null && $reservation['cancel_note'] !== ''
                ? ' Reason: ' . $reservation['cancel_note']
                : ''),
    ];
}

if ((string) $reservation['status'] === 'pending') {
    $timeline[] = [
        'icon' => 'clock',
        'tone' => 'warning',
        'title' => 'Awaiting approval',
        'time' => null,
        'text' => 'A manager or administrator still needs to review this request.',
    ];
}

$canEdit = Reservation::canEdit($reservation);
$canCancel = Reservation::canCancel($reservation);
$canCheckIn = Reservation::canCheckIn($reservation);
$canComplete = Reservation::canComplete($reservation);
$canDelete = Reservation::canDelete($reservation);
$canDecide = (string) $reservation['status'] === 'pending' && can('reservations.approve');

\App\View::render('reservations/show', [
    'title' => $reservation['title'],
    'active' => 'reservations',
    'user' => $user,
    'reservation' => $reservation,
    'timeline' => $timeline,
    'canEdit' => $canEdit,
    'canCancel' => $canCancel,
    'canCheckIn' => $canCheckIn,
    'canComplete' => $canComplete,
    'canDelete' => $canDelete,
    'canDecide' => $canDecide,
]);
