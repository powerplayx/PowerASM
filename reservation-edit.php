<?php

declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

use App\Models\Area;
use App\Models\Reservation;
use App\Validator;

$user = require_login();

$id = (int) ($_GET['id'] ?? 0);
$isEdit = $id > 0;
$reservation = null;

if ($isEdit) {
    $reservation = Reservation::find($id);
    if ($reservation === null) {
        not_found('That reservation does not exist.');
    }
    if (!Reservation::canView($reservation)) {
        forbidden();
    }
    if (!Reservation::canEdit($reservation)) {
        forbidden('This reservation can no longer be edited. Only pending or approved future bookings can be changed.');
    }
} else {
    require_permission('reservations.create');
}

$areas = array_values(array_filter(
    Area::all(),
    static fn (array $area): bool => (int) $area['is_active'] === 1
));
$areaIds = array_map(static fn (array $area): int => (int) $area['id'], $areas);

if ($areas === []) {
    flash('warning', 'There are no active areas to book yet. Add an area first.');
    redirect(can('areas.manage') ? 'area-edit.php' : 'dashboard.php');
}

if ($isEdit) {
    $form = [
        'area_id' => (int) $reservation['area_id'],
        'title' => (string) $reservation['title'],
        'purpose' => (string) ($reservation['purpose'] ?? ''),
        'attendees' => (int) $reservation['attendees'],
        'date' => substr((string) $reservation['starts_at'], 0, 10),
        'start_time' => substr((string) $reservation['starts_at'], 11, 5),
        'end_time' => substr((string) $reservation['ends_at'], 11, 5),
        'notes' => (string) ($reservation['notes'] ?? ''),
    ];
} else {
    $requestedDate = trim((string) ($_GET['date'] ?? ''));
    $date = preg_match('/^\d{4}-\d{2}-\d{2}$/', $requestedDate) === 1 ? $requestedDate : today();

    $slotStart = time();
    $slotStart += (30 - ((int) date('i', $slotStart) % 30)) * 60;
    $slotEnd = $slotStart + 3600;

    $isToday = $date === today();

    $requestedArea = (int) ($_GET['area_id'] ?? 0);
    $areaId = in_array($requestedArea, $areaIds, true) ? $requestedArea : (int) $areas[0]['id'];

    $form = [
        'area_id' => $areaId,
        'title' => '',
        'purpose' => '',
        'attendees' => 1,
        'date' => $date,
        'start_time' => $isToday ? date('H:i', $slotStart) : '09:00',
        'end_time' => $isToday ? date('H:i', $slotEnd) : '10:00',
        'notes' => '',
    ];
}

$errors = [];

if (is_post()) {
    csrf_verify();

    $form = [
        'area_id' => (int) ($_POST['area_id'] ?? 0),
        'title' => trim((string) ($_POST['title'] ?? '')),
        'purpose' => trim((string) ($_POST['purpose'] ?? '')),
        'attendees' => (int) ($_POST['attendees'] ?? 0),
        'date' => trim((string) ($_POST['date'] ?? '')),
        'start_time' => trim((string) ($_POST['start_time'] ?? '')),
        'end_time' => trim((string) ($_POST['end_time'] ?? '')),
        'notes' => trim((string) ($_POST['notes'] ?? '')),
    ];

    $validator = Validator::make($form, [
        'area_id' => 'required|integer',
        'title' => 'required|maxlen:160',
        'purpose' => 'maxlen:255',
        'attendees' => 'required|integer|min:1|max:500',
        'date' => 'required|date',
        'start_time' => 'required|time',
        'end_time' => 'required|time',
        'notes' => 'maxlen:2000',
    ], [
        'area_id' => 'Area',
        'title' => 'Title',
        'purpose' => 'Purpose',
        'attendees' => 'Attendees',
        'date' => 'Date',
        'start_time' => 'Start time',
        'end_time' => 'End time',
        'notes' => 'Notes',
    ]);

    $errors = $validator->errors();

    if ($errors === [] && !in_array((int) $form['area_id'], $areaIds, true)) {
        $errors['area_id'] = 'Choose an active area.';
    }

    if ($errors === []) {
        $startsAt = $form['date'] . ' ' . $form['start_time'] . ':00';
        $endsAt = $form['date'] . ' ' . $form['end_time'] . ':00';

        $data = [
            'area_id' => (int) $form['area_id'],
            'title' => $form['title'],
            'purpose' => $form['purpose'] !== '' ? $form['purpose'] : null,
            'attendees' => (int) $form['attendees'],
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'notes' => $form['notes'] !== '' ? $form['notes'] : null,
        ];

        try {
            if ($isEdit) {
                $result = Reservation::update($id, $data, $user);
                flash(
                    'success',
                    $result['reopened']
                        ? 'Reservation updated and sent back for approval.'
                        : 'Reservation updated.'
                );
                redirect('reservation-view.php?id=' . $id);
            }

            $newId = Reservation::create($data, $user);
            $created = Reservation::find($newId);
            $autoApproved = $created !== null && (string) $created['status'] === 'approved';

            flash(
                'success',
                $autoApproved
                    ? 'Reservation confirmed.'
                    : 'Reservation submitted — a manager will review it shortly.'
            );
            redirect('reservation-view.php?id=' . $newId);
        } catch (DomainException $e) {
            $errors['form'] = $e->getMessage();
        }
    }
}

\App\View::render('reservations/form', [
    'title' => $isEdit ? 'Edit reservation' : 'New reservation',
    'active' => 'reservations',
    'user' => $user,
    'isEdit' => $isEdit,
    'reservation' => $reservation,
    'areas' => $areas,
    'form' => $form,
    'errors' => $errors,
]);
