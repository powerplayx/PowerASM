<?php

declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

use App\Database;
use App\Models\Contract;

$user = require_login();
require_permission('reservations.create');

$id = (int) ($_GET['id'] ?? 0);
$contract = $id > 0 ? Contract::find($id) : null;
if ($contract === null) {
    not_found('That contract does not exist.');
}

$showBackground = (string) ($_GET['bg'] ?? '0') === '1';

if (is_post()) {
    csrf_verify();
    if ((string) ($_POST['action'] ?? '') === 'save_offset') {
        $offsetX = max(-50, min(50, round((float) ($_POST['offset_x_mm'] ?? 0), 2)));
        $offsetY = max(-50, min(50, round((float) ($_POST['offset_y_mm'] ?? 0), 2)));
        Database::update('users', [
            'print_offset_x_mm' => $offsetX,
            'print_offset_y_mm' => $offsetY,
            'updated_at' => now(),
        ], 'id = ?', [(int) $user['id']]);
        flash('success', 'Print offset saved.');
        redirect('contract-print.php?id=' . $id . ($showBackground ? '&bg=1' : ''));
    }
}

$offsetX = (float) ($user['print_offset_x_mm'] ?? 0);
$offsetY = (float) ($user['print_offset_y_mm'] ?? 0);

$background = (string) ($contract['background_path'] ?? '');
if ($background === '' || !is_file(Contract::backgroundDirectory() . '/' . basename($background))) {
    $background = Contract::DEFAULT_BACKGROUND;
}
if (!is_file(Contract::backgroundDirectory() . '/' . basename($background))) {
    $background = '';
}

\App\View::render('contracts/print', [
    'title' => 'Print contract',
    'contract' => $contract,
    'contractData' => Contract::data($contract),
    'contractLayout' => Contract::layout($contract),
    'background' => $background,
    'showBackground' => $showBackground,
    'offsetX' => $offsetX,
    'offsetY' => $offsetY,
    'user' => $user,
], 'layout-contract-print');
