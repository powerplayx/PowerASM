<?php

declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

use App\Models\Contract;

$user = require_login();
require_permission('reservations.create');

$id = (int) ($_GET['id'] ?? 0);
$contract = $id > 0 ? Contract::find($id) : null;
if ($contract === null) {
    not_found('That contract does not exist.');
}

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
    'showBackground' => (string) ($_GET['bg'] ?? '0') === '1',
    'user' => $user,
], 'layout-contract-print');
