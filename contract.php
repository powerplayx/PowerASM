<?php

declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

use App\Audit;
use App\Database;
use App\Models\Contract;
use App\Models\Floorplan;

$user = require_login();
require_permission('reservations.create');

$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) {
    redirect('contracts.php');
}

$contract = Contract::find($id);
if ($contract === null) {
    not_found('That contract does not exist.');
}

$errors = [];
$canManageBackground = can('settings.manage');

if (is_post()) {
    csrf_verify();
    $action = (string) ($_POST['action'] ?? 'save');

    if ($action === 'cancel_contract') {
        if (!can('contracts.cancel')) {
            http_response_code(403);
            exit('You do not have permission to cancel contracts.');
        }
        if ((string) $contract['status'] === 'cancelled') {
            flash('error', 'This contract is already cancelled.');
            redirect('contract.php?id=' . $id);
        }

        Contract::cancel($id, (int) $user['id']);
        Audit::log('contract.cancel', 'Cancelled contract ' . (string) $contract['contract_no'], 'contract', $id);
        flash('success', 'Contract cancelled.');
        redirect('contract.php?id=' . $id);
    }

    if ((string) $contract['status'] === 'cancelled') {
        flash('error', 'A cancelled contract cannot be edited.');
        redirect('contract.php?id=' . $id);
    }

    $contractNo = trim((string) ($_POST['contract_no'] ?? ''));
    $contractDate = trim((string) ($_POST['contract_date'] ?? ''));
    $formCode = trim((string) ($_POST['form_code'] ?? ''));
    $dateStyle = (string) ($_POST['date_style'] ?? ($contract['date_style'] ?? 'thai'));
    $dateCustom = trim((string) ($_POST['date_custom'] ?? ($contract['date_custom'] ?? '')));
    $status = (string) ($_POST['status'] ?? 'draft');
    $data = Contract::normalizeData($_POST['data'] ?? []);
    $layout = Contract::normalizeLayout(json_decode((string) ($_POST['layout_json'] ?? ''), true));
    $areaTypeCode = trim((string) ($_POST['area_type_code'] ?? ''));
    $pricingInput = [
        'discount_other' => max(0.0, (float) str_replace(',', '', (string) ($_POST['discount_other'] ?? '0'))),
        'booked_percent' => isset($_POST['booked']) ? Contract::BOOKED_DISCOUNT : 0,
        'returning_percent' => isset($_POST['returning']) ? Contract::RETURNING_DISCOUNT : 0,
        'extra_percent' => max(0.0, min(100.0, (float) ($_POST['extra_percent'] ?? 0))),
    ];
    $pricing = null;

    $data['contract_no'] = $contractNo;
    $data['contract_date'] = $contractDate !== ''
        ? Contract::formatDate($contractDate, $dateStyle, $dateCustom)
        : '';

    if ($contractNo === '') {
        $errors['contract_no'] = 'Enter a contract number.';
    } elseif ((int) Database::value(
        'SELECT COUNT(*) FROM contracts WHERE contract_no = ? AND id <> ?',
        [$contractNo, $id]
    ) > 0) {
        $errors['contract_no'] = 'That contract number is already used.';
    }
    if ($contractDate === '' || !strtotime($contractDate)) {
        $errors['contract_date'] = 'Choose a valid contract date.';
    }
    if (mb_strlen($formCode) > 80) {
        $errors['form_code'] = 'The form code cannot be longer than 80 characters.';
    }
    if (!array_key_exists($dateStyle, Contract::DATE_STYLES)) {
        $errors['date_style'] = 'Choose a contract date option.';
    }
    if ($dateStyle === 'custom' && $dateCustom === '') {
        $errors['date_custom'] = 'Enter the custom date text.';
    }
    if (mb_strlen($dateCustom) > 120) {
        $errors['date_custom'] = 'The custom date cannot be longer than 120 characters.';
    }
    if (!in_array($status, ['draft', 'final'], true)) {
        $status = 'draft';
    }

    // Choosing an area type recalculates every amount from the SRS formula.
    if ($areaTypeCode !== '') {
        $areaType = Contract::areaType($areaTypeCode);
        if ($areaType === null) {
            $errors['area_type_code'] = 'That area type no longer exists.';
        } else {
            // Re-measure each linked area from the floor plan so the total
            // matches the sizes shown in the area chips (1 decimal each).
            $plan = Floorplan::current();
            $scale = $plan !== null ? (float) ($plan['px_per_meter'] ?? 0) : 0.0;
            $totalSqm = 0.0;
            foreach (Contract::areas($id) as $areaRow) {
                $size = (float) ($areaRow['area_size'] ?? 0);
                $shapeId = (int) ($areaRow['shape_id'] ?? 0);
                if ($shapeId > 0) {
                    $shape = Floorplan::shape($shapeId);
                    if ($shape !== null) {
                        $measured = Contract::shapeSquareMetres($shape, $scale);
                        if ($measured !== null) {
                            $size = $measured;
                            Database::update(
                                'contract_areas',
                                ['area_size' => number_format($size, 2, '.', '')],
                                'id = ?',
                                [(int) $areaRow['id']]
                            );
                        }
                    }
                }
                $totalSqm += $size;
            }
            if ($totalSqm <= 0) {
                $totalSqm = (float) str_replace(',', '', (string) ($data['area_size'] ?? '0'));
            }
            $pricing = Contract::calculatePricing([
                'total_sqm' => $totalSqm,
                'price_per_sqm' => (float) $areaType['price_per_sqm'],
                'full_percent' => (float) $areaType['full_percent'],
                'half_percent' => (float) $areaType['half_percent'],
                'free_percent' => (float) $areaType['free_percent'],
            ] + $pricingInput);
            $data = array_merge($data, Contract::pricingData($pricing));
            $data['area_size'] = $totalSqm > 0 ? number_format($totalSqm, 2, '.', '') : '';
        }
    }

    $backgroundPath = $contract['background_path'] !== null ? (string) $contract['background_path'] : null;
    $upload = $_FILES['background'] ?? null;
    if (is_array($upload) && (int) ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        if (!$canManageBackground) {
            $errors['background'] = 'Only an administrator can replace the contract background.';
        } elseif ((int) $upload['error'] !== UPLOAD_ERR_OK) {
            $errors['background'] = 'The background image could not be uploaded.';
        } elseif ((int) $upload['size'] > 8 * 1024 * 1024) {
            $errors['background'] = 'The background image must be 8 MB or smaller.';
        } else {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = (string) $finfo->file((string) $upload['tmp_name']);
            $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
            if (!isset($extensions[$mime])) {
                $errors['background'] = 'Use a JPG, PNG or WebP background.';
            } else {
                $directory = Contract::backgroundDirectory();
                if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
                    $errors['background'] = 'The contract background folder is not writable.';
                } else {
                    $filename = 'contract-' . date('Ymd-His') . '-' . bin2hex(random_bytes(3)) . '.' . $extensions[$mime];
                    if (move_uploaded_file((string) $upload['tmp_name'], $directory . '/' . $filename)) {
                        $backgroundPath = $filename;
                    } else {
                        $errors['background'] = 'The background image could not be saved.';
                    }
                }
            }
        }
    }

    $total = str_replace(',', '', trim((string) ($data['total_amount'] ?? '')));

    if ($errors === []) {
        $changes = [
            'contract_no' => $contractNo,
            'contract_date' => $contractDate,
            'date_style' => $dateStyle,
            'date_custom' => $dateCustom !== '' ? $dateCustom : null,
            'form_code' => $formCode !== '' ? $formCode : null,
            'customer_name' => $data['customer_name'],
            'area_label' => $data['area_label'],
            'area_size' => $data['area_size'],
            'total_amount' => is_numeric($total) ? (float) $total : null,
            'status' => $status,
            'background_path' => $backgroundPath,
            'layout_json' => json_encode($layout, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'data_json' => json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ];
        if ($pricing !== null) {
            $changes['area_type_code'] = $areaTypeCode;
            $changes['total_sqm'] = $pricing['total_sqm'];
            $changes['price_per_sqm'] = $pricing['price_per_sqm'];
            $changes['total_amount'] = $pricing['total_amount'];
            $changes['pricing_json'] = json_encode(
                $pricing + ['area_type_code' => $areaTypeCode],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
        } else {
            // "Manual amounts" keeps whatever the user typed and drops the
            // generated type/quote, so reopening the editor shows manual mode.
            $changes['area_type_code'] = null;
            $changes['total_sqm'] = null;
            $changes['price_per_sqm'] = null;
            $changes['pricing_json'] = null;
        }
        Contract::update($id, $changes);
        Contract::rememberLayout((int) $user['id'], $layout);

        Audit::log('contract.update', 'Updated contract ' . $contractNo, 'contract', $id);
        flash('success', 'Contract saved. Field positions are ready for printing.');
        redirect('contract.php?id=' . $id);
    }

    $contract = array_merge($contract, [
        'contract_no' => $contractNo,
        'contract_date' => $contractDate,
        'date_style' => $dateStyle,
        'date_custom' => $dateCustom !== '' ? $dateCustom : null,
        'form_code' => $formCode !== '' ? $formCode : null,
        'status' => $status,
        'background_path' => $backgroundPath,
        'area_type_code' => $areaTypeCode,
        'pricing_json' => $pricing !== null
            ? json_encode($pricing + ['area_type_code' => $areaTypeCode], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
            : ($contract['pricing_json'] ?? null),
        'data_json' => json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        'layout_json' => json_encode($layout, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
    ]);
}

$data = Contract::data($contract);
$layout = Contract::layout($contract);
$background = (string) ($contract['background_path'] ?? '');
if ($background === '' || !is_file(Contract::backgroundDirectory() . '/' . basename($background))) {
    $background = Contract::DEFAULT_BACKGROUND;
}
if (!is_file(Contract::backgroundDirectory() . '/' . basename($background))) {
    $background = '';
}

\App\View::render('contracts/edit', [
    'title' => 'Contract',
    'active' => 'contracts',
    'user' => $user,
    'contract' => $contract,
    'contractData' => $data,
    'contractLayout' => $layout,
    'areas' => Contract::areas($id),
    'areaTypes' => Contract::areaTypes(),
    'contractPricing' => Contract::pricing($contract),
    'background' => $background,
    'errors' => $errors,
    'canCancel' => can('contracts.cancel'),
    'canManageBackground' => $canManageBackground,
    'isCancelled' => (string) $contract['status'] === 'cancelled',
]);
