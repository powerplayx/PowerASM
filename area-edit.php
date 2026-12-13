<?php

declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

use App\Audit;
use App\Models\Area;
use App\Validator;

$user = require_login();
require_permission('areas.manage');

$id = (int) ($_GET['id'] ?? 0);
$isEdit = $id > 0;
$area = null;

if ($isEdit) {
    $area = Area::find($id);
    if ($area === null) {
        not_found('That area does not exist.');
    }
}

if ($isEdit && $area !== null) {
    $form = [
        'name' => (string) $area['name'],
        'code' => (string) $area['code'],
        'location' => (string) ($area['location'] ?? ''),
        'description' => (string) ($area['description'] ?? ''),
        'capacity' => (int) $area['capacity'],
        'opens_at' => substr((string) $area['opens_at'], 0, 5),
        'closes_at' => substr((string) $area['closes_at'], 0, 5),
        'color' => (string) $area['color'],
        'is_active' => (int) $area['is_active'] === 1,
    ];
} else {
    $form = [
        'name' => '',
        'code' => '',
        'location' => '',
        'description' => '',
        'capacity' => 10,
        'opens_at' => '08:00',
        'closes_at' => '20:00',
        'color' => '#0d9488',
        'is_active' => true,
    ];
}

$errors = [];

if (is_post()) {
    csrf_verify();

    $form = [
        'name' => trim((string) ($_POST['name'] ?? '')),
        'code' => strtoupper(trim((string) ($_POST['code'] ?? ''))),
        'location' => trim((string) ($_POST['location'] ?? '')),
        'description' => trim((string) ($_POST['description'] ?? '')),
        'capacity' => (int) ($_POST['capacity'] ?? 0),
        'opens_at' => trim((string) ($_POST['opens_at'] ?? '')),
        'closes_at' => trim((string) ($_POST['closes_at'] ?? '')),
        'color' => trim((string) ($_POST['color'] ?? '')),
        'is_active' => !empty($_POST['is_active']),
    ];

    $validator = Validator::make($form, [
        'name' => 'required|maxlen:120',
        'code' => 'required|regex:/^[A-Z0-9-]{2,24}$/',
        'location' => 'maxlen:190',
        'description' => 'maxlen:500',
        'capacity' => 'required|integer|min:1|max:5000',
        'opens_at' => 'required|time',
        'closes_at' => 'required|time',
        'color' => 'required|regex:/^#[0-9A-Fa-f]{6}$/',
    ], [
        'name' => 'Name',
        'code' => 'Code',
        'location' => 'Location',
        'description' => 'Description',
        'capacity' => 'Capacity',
        'opens_at' => 'Opening time',
        'closes_at' => 'Closing time',
        'color' => 'Colour',
    ]);

    $errors = $validator->errors();

    if ($errors === [] && $form['closes_at'] <= $form['opens_at']) {
        $errors['closes_at'] = 'Closing time must be after opening time.';
    }

    if ($errors === [] && Area::codeTaken($form['code'], $isEdit ? $id : null)) {
        $errors['code'] = 'That area code is already in use.';
    }

    if ($errors === []) {
        $data = [
            'name' => $form['name'],
            'code' => $form['code'],
            'location' => $form['location'],
            'description' => $form['description'],
            'capacity' => $form['capacity'],
            'opens_at' => $form['opens_at'],
            'closes_at' => $form['closes_at'],
            'color' => strtolower($form['color']),
            'is_active' => $form['is_active'],
        ];

        if ($isEdit) {
            Area::update($id, $data);
            Audit::log(
                'area.update',
                'Updated area ' . $data['name'] . ' (' . $data['code'] . ')',
                'area',
                $id
            );
            flash('success', 'Area updated.');
        } else {
            $newId = Area::create($data);
            Audit::log(
                'area.create',
                'Created area ' . $data['name'] . ' (' . $data['code'] . ')',
                'area',
                $newId
            );
            flash('success', 'Area created.');
        }

        redirect('areas.php');
    }
}

\App\View::render('areas/form', [
    'title' => $isEdit ? 'Edit area' : 'New area',
    'active' => 'areas',
    'user' => $user,
    'isEdit' => $isEdit,
    'area' => $area,
    'form' => $form,
    'errors' => $errors,
]);
