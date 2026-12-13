<?php

declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

use App\Audit;
use App\Models\Area;

$user = require_login();
require_permission('areas.manage');

if (!is_post()) {
    redirect('areas.php');
}

csrf_verify();

$id = (int) ($_POST['id'] ?? 0);
$action = (string) ($_POST['action'] ?? '');

$area = Area::find($id);
if ($area === null) {
    flash('error', 'That area does not exist.');
    redirect('areas.php');
}

if ($action === 'toggle') {
    $next = (int) $area['is_active'] !== 1;
    Area::setActive($id, $next);

    Audit::log(
        'area.' . ($next ? 'activate' : 'deactivate'),
        ($next ? 'Activated' : 'Deactivated') . ' area ' . $area['name'] . ' (' . $area['code'] . ')',
        'area',
        $id
    );

    flash('success', 'Area ' . ($next ? 'activated' : 'deactivated') . '.');
}

back('areas.php');
