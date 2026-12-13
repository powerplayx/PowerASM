<?php

declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

use App\Audit;
use App\Models\Contract;

$user = require_login();
require_permission('reservations.create');

$id = (int) ($_GET['id'] ?? 0);
$contract = $id > 0 ? Contract::find($id) : null;
if ($contract === null) {
    not_found('That contract does not exist.');
}

$isCancelled = (string) $contract['status'] === 'cancelled';
$viewMode = (string) ($_GET['view'] ?? '') === '1';

if (is_post()) {
    csrf_verify();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'save_layout' && !$viewMode) {
        if (!can('settings.manage')) {
            http_response_code(403);
            exit('Only an administrator can change the global contract positions.');
        }
        if ($isCancelled) {
            flash('error', 'A cancelled contract cannot be edited.');
            redirect('contract-preview.php?id=' . $id);
        }

        $layout = Contract::normalizeLayout(json_decode((string) ($_POST['layout_json'] ?? ''), true));
        Contract::saveGlobalLayout($layout);
        Contract::update($id, [
            'layout_json' => json_encode($layout, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ]);
        Audit::log('contract.layout', 'Updated the global contract field positions', 'contract', $id);
        flash('success', 'Global contract positions saved for every user.');
        redirect('contract-preview.php?id=' . $id);
    }
}

$background = (string) ($contract['background_path'] ?? '');
if ($background === '' || !is_file(Contract::backgroundDirectory() . '/' . basename($background))) {
    $background = Contract::DEFAULT_BACKGROUND;
}
if (!is_file(Contract::backgroundDirectory() . '/' . basename($background))) {
    $background = '';
}

\App\View::render('contracts/preview', [
    'title' => $viewMode ? 'Contract preview' : 'A4 preview',
    'viewMode' => $viewMode,
    'contract' => $contract,
    'contractData' => Contract::data($contract),
    'contractLayout' => Contract::layout($contract),
    'background' => $background,
    'isCancelled' => $isCancelled,
    'canManage' => can('settings.manage'),
    'user' => $user,
], 'layout-contract-preview');
