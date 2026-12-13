<?php

declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

use App\Audit;
use App\Database;

$user = require_login();
require_permission('settings.manage');

$errors = [];
$types = Database::fetchAll('SELECT * FROM area_types ORDER BY sort_order ASC, code ASC');

if (is_post()) {
    csrf_verify();

    $submitted = [];
    foreach ($types as $type) {
        $id = (int) $type['id'];
        $code = (string) $type['code'];
        $row = $_POST['types'][$id] ?? null;
        if (!is_array($row)) {
            continue;
        }

        $values = [
            'description' => mb_substr(trim((string) ($row['description'] ?? '')), 0, 200),
            'full_percent' => round((float) ($row['full_percent'] ?? 0), 2),
            'half_percent' => round((float) ($row['half_percent'] ?? 0), 2),
            'free_percent' => round((float) ($row['free_percent'] ?? 0), 2),
            'price_per_sqm' => round((float) ($row['price_per_sqm'] ?? 0), 2),
            'sort_order' => max(0, (int) ($row['sort_order'] ?? 0)),
            'is_active' => isset($row['is_active']) ? 1 : 0,
        ];

        if ($values['description'] === '') {
            $errors[] = $code . ': the description is required.';
        }
        foreach (['full_percent', 'half_percent', 'free_percent'] as $percentKey) {
            if ($values[$percentKey] < 0 || $values[$percentKey] > 100) {
                $errors[] = $code . ': percentages must be between 0 and 100.';
            }
        }
        $sum = $values['full_percent'] + $values['half_percent'] + $values['free_percent'];
        if (abs($sum - 100) > 0.01) {
            $errors[] = $code . ': the percentages must add up to 100% (currently ' . rtrim(rtrim(number_format($sum, 2, '.', ''), '0'), '.') . '%).';
        }
        if ($values['price_per_sqm'] < 0) {
            $errors[] = $code . ': the price per m² cannot be negative.';
        }

        $submitted[$id] = $values;
    }

    if ($submitted === []) {
        $errors[] = 'No area type rows were submitted.';
    }

    if ($errors === []) {
        foreach ($submitted as $id => $values) {
            $values['updated_at'] = now();
            Database::update('area_types', $values, 'id = ?', [$id]);
        }

        Audit::log('area_type.update', 'Updated the area type price formulas', 'area_types', 0);
        flash('success', 'Area type formulas saved.');
        redirect('area-types.php');
    }

    // Keep the rejected values on screen so they can be corrected.
    foreach ($types as &$type) {
        $id = (int) $type['id'];
        if (isset($submitted[$id])) {
            $type = array_merge($type, $submitted[$id]);
        }
    }
    unset($type);
}

\App\View::render('area-types', [
    'title' => 'Area types',
    'active' => 'area-types',
    'user' => $user,
    'types' => $types,
    'errors' => $errors,
]);
