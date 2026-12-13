<?php

declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

use App\Audit;
use App\Database;
use App\Models\Contract;
use App\Models\CustomerRegistration;
use App\Models\Floorplan;

$user = require_login();
require_permission('reservations.create');

$floorplan = Floorplan::current();
$shapes = $floorplan !== null ? Floorplan::shapes((int) $floorplan['id']) : [];
$assignedShapes = array_values(array_filter(
    $shapes,
    static fn (array $shape): bool => (int) ($shape['customer_registration_id'] ?? 0) > 0
));
$areaTypes = Contract::areaTypes();
$mapScale = $floorplan !== null ? (float) ($floorplan['px_per_meter'] ?? 0) : 0.0;
$shapeSqm = [];
foreach ($assignedShapes as $shape) {
    $shapeSqm[(int) $shape['id']] = Contract::shapeSquareMetres($shape, $mapScale);
}
$customers = CustomerRegistration::allForContractSelect();
$customerNames = [];
$customerAuctions = [];
foreach ($customers as $customer) {
    $customerId = (int) $customer['id'];
    $customerNames[$customerId] = trim((string) ($customer['company_name_en'] ?: $customer['company_name_th'] ?: $customer['reg_no']));
    $customerAuctions[$customerId] = trim((string) ($customer['auction_no'] ?? ''));
}

$owners = [];
foreach ($assignedShapes as $shape) {
    $ownerId = (int) ($shape['customer_registration_id'] ?? 0);
    if ($ownerId <= 0) {
        continue;
    }
    $owners[$ownerId] = [
        'id' => $ownerId,
        'name' => $customerNames[$ownerId] ?? trim((string) ($shape['renter_company_en'] ?: $shape['renter_company_th'] ?: 'Customer #' . $ownerId)),
        'auction' => $customerAuctions[$ownerId] ?? trim((string) ($shape['renter_auction_no'] ?? '')),
    ];
}
uasort($owners, static fn (array $a, array $b): int => strcasecmp($a['name'], $b['name']));

$requestedAreaId = (int) ($_GET['area_id'] ?? 0);
$initialOwnerId = 0;
$initialAreaIds = [];
foreach ($assignedShapes as $shape) {
    if ((int) $shape['id'] === $requestedAreaId) {
        $initialOwnerId = (int) $shape['customer_registration_id'];
        $initialAreaIds = [$requestedAreaId];
        break;
    }
}

$errors = [];
$form = [
    'contract_no' => Contract::nextNumber(),
    'contract_date' => date('Y-m-d'),
    'form_code' => '',
    'owner_customer_id' => $initialOwnerId,
    'area_shape_ids' => $initialAreaIds,
    'customer_registration_id' => $initialOwnerId,
    'date_style' => 'thai',
    'date_custom' => '',
    'area_type_code' => '',
    'discount_other' => 0.0,
    'booked' => false,
    'returning' => false,
    'extra_percent' => 0.0,
];
$estimate = null;
$estimateSqm = 0.0;

if (is_post()) {
    csrf_verify();
    $form['contract_no'] = trim((string) ($_POST['contract_no'] ?? ''));
    $form['contract_date'] = trim((string) ($_POST['contract_date'] ?? ''));
    $form['form_code'] = trim((string) ($_POST['form_code'] ?? ''));
    $form['owner_customer_id'] = (int) ($_POST['owner_customer_id'] ?? 0);
    $form['area_shape_ids'] = array_values(array_unique(array_filter(array_map('intval', (array) ($_POST['area_shape_ids'] ?? [])))));
    $form['customer_registration_id'] = (int) ($_POST['customer_registration_id'] ?? 0);
    $form['date_style'] = (string) ($_POST['date_style'] ?? 'thai');
    $form['date_custom'] = trim((string) ($_POST['date_custom'] ?? ''));
    $form['area_type_code'] = trim((string) ($_POST['area_type_code'] ?? ''));
    $form['discount_other'] = max(0.0, (float) str_replace(',', '', (string) ($_POST['discount_other'] ?? '0')));
    $form['booked'] = isset($_POST['booked']);
    $form['returning'] = isset($_POST['returning']);
    $form['extra_percent'] = max(0.0, min(100.0, (float) ($_POST['extra_percent'] ?? 0)));

    if ($form['contract_no'] === '') {
        $errors['contract_no'] = 'Enter a contract number.';
    } elseif ((int) Database::value('SELECT COUNT(*) FROM contracts WHERE contract_no = ?', [$form['contract_no']]) > 0) {
        $errors['contract_no'] = 'That contract number is already used.';
    }
    if ($form['contract_date'] === '' || !strtotime($form['contract_date'])) {
        $errors['contract_date'] = 'Choose a valid contract date.';
    }
    if (mb_strlen($form['form_code']) > 80) {
        $errors['form_code'] = 'The form code cannot be longer than 80 characters.';
    }
    if (!array_key_exists($form['date_style'], Contract::DATE_STYLES)) {
        $errors['date_style'] = 'Choose a contract date option.';
    }
    if ($form['date_style'] === 'custom' && $form['date_custom'] === '') {
        $errors['date_custom'] = 'Enter the custom date text.';
    }
    if (mb_strlen($form['date_custom']) > 120) {
        $errors['date_custom'] = 'The custom date cannot be longer than 120 characters.';
    }
    if (!isset($owners[$form['owner_customer_id']])) {
        $errors['owner_customer_id'] = 'Choose the owner whose areas are being contracted.';
    }

    $selectedShapes = [];
    foreach ($assignedShapes as $shape) {
        if (in_array((int) $shape['id'], $form['area_shape_ids'], true)
            && (int) $shape['customer_registration_id'] === $form['owner_customer_id']) {
            $selectedShapes[] = $shape;
        }
    }
    if ($selectedShapes === []) {
        $errors['area_shape_ids'] = 'Select at least one available area for this owner.';
    }

    $areaType = Contract::areaType($form['area_type_code']);
    if ($areaType === null) {
        $errors['area_type_code'] = 'Choose the area type used to calculate the price.';
    }

    $customer = CustomerRegistration::find($form['customer_registration_id']);
    if ($customer === null) {
        $errors['customer_registration_id'] = 'Choose the customer signing the contract.';
    }

    $owner = $owners[$form['owner_customer_id']] ?? null;
    $areaRows = [];
    $totalM2 = 0.0;
    $labels = [];
    if ($owner !== null) {
        foreach ($selectedShapes as $shape) {
            $m2 = $shapeSqm[(int) $shape['id']] ?? null;
            if ($m2 !== null) {
                $totalM2 += $m2;
            }
            $labels[] = (string) $shape['label'];
            $areaRows[] = [
                'shape_id' => (int) $shape['id'],
                'label' => (string) $shape['label'],
                'owner_name' => $owner['name'],
                'area_size' => $m2 !== null ? number_format($m2, 2, '.', '') : null,
            ];
        }
    }

    $estimateSqm = round($totalM2, 2);
    if ($areaType !== null) {
        $estimate = Contract::calculatePricing([
            'total_sqm' => $totalM2,
            'price_per_sqm' => (float) $areaType['price_per_sqm'],
            'full_percent' => (float) $areaType['full_percent'],
            'half_percent' => (float) $areaType['half_percent'],
            'free_percent' => (float) $areaType['free_percent'],
            'discount_other' => $form['discount_other'],
            'booked_percent' => $form['booked'] ? Contract::BOOKED_DISCOUNT : 0,
            'returning_percent' => $form['returning'] ? Contract::RETURNING_DISCOUNT : 0,
            'extra_percent' => $form['extra_percent'],
        ]);
    }
    if ($errors === [] && $totalM2 <= 0) {
        $errors['area_shape_ids'] = 'The selected areas have no measured size. Set Width/Height on the floor plan first.';
    }

    if ($errors === [] && $owner !== null && $estimate !== null) {
        $layout = Contract::layoutForUser((int) $user['id']);

        $customerName = trim((string) ($customer['company_name_en'] ?: $customer['company_name_th'] ?: $customer['reg_no']));
        $areaLabel = mb_substr(implode(', ', $labels), 0, 120);
        $areaSize = $totalM2 > 0 ? number_format($totalM2, 2, '.', '') : '';
        $data = Contract::normalizeData(array_merge([
            'contract_no' => $form['contract_no'],
            'contract_date' => Contract::formatDate($form['contract_date'], $form['date_style'], $form['date_custom']),
            'contract_person' => (string) (($customer['contact1_name'] ?? '') !== ''
                ? $customer['contact1_name']
                : ($customer['acc_contact_name'] ?? '')),
            'customer_name' => $customerName,
            'customer_address' => Contract::addressFor($customer),
            'customer_tax_id' => (string) ($customer['tax_id'] ?? ''),
            'customer_phone' => (string) ($customer['tel'] ?? ''),
            'customer_fax' => (string) ($customer['fax'] ?? ''),
            'customer_products' => Contract::productsFor($customer),
            'area_label' => $areaLabel,
            'area_size' => $areaSize,
        ], Contract::pricingData($estimate)));
        $background = Contract::DEFAULT_BACKGROUND;
        if (!is_file(Contract::backgroundDirectory() . '/' . $background)) {
            $background = null;
        }

        try {
            $id = Contract::create([
                'contract_no' => $form['contract_no'],
                'contract_date' => $form['contract_date'],
                'date_style' => $form['date_style'],
                'date_custom' => $form['date_custom'] !== '' ? $form['date_custom'] : null,
                'form_code' => $form['form_code'] !== '' ? $form['form_code'] : null,
                'area_shape_id' => (int) $selectedShapes[0]['id'],
                'owner_customer_id' => $form['owner_customer_id'],
                'customer_registration_id' => (int) $customer['id'],
                'owner_name' => $owner['name'],
                'customer_name' => $customerName,
                'area_label' => $areaLabel,
                'area_size' => $areaSize,
                'area_type_code' => $form['area_type_code'],
                'total_sqm' => $estimate['total_sqm'],
                'price_per_sqm' => $estimate['price_per_sqm'],
                'total_amount' => $estimate['total_amount'],
                'pricing' => $estimate + ['area_type_code' => $form['area_type_code']],
                'background_path' => $background,
                'data' => $data,
                'layout' => $layout,
                'areas' => $areaRows,
            ], (int) $user['id']);
            Contract::rememberLayout((int) $user['id'], $layout);
            Audit::log('contract.create', 'Created contract ' . $form['contract_no'], 'contract', $id);
            flash('success', 'Contract created for ' . count($areaRows) . ' ' . (count($areaRows) === 1 ? 'area' : 'areas') . '.');
            redirect('contract.php?id=' . $id);
        } catch (Throwable $e) {
            $errors['form'] = $e->getMessage();
        }
    }
}

\App\View::render('contracts/create', [
    'title' => 'Create contract',
    'active' => 'contracts',
    'user' => $user,
    'floorplan' => $floorplan,
    'assignedShapes' => $assignedShapes,
    'owners' => $owners,
    'customers' => $customers,
    'areaTypes' => $areaTypes,
    'shapeSqm' => $shapeSqm,
    'estimate' => $estimate,
    'estimateSqm' => $estimateSqm,
    'form' => $form,
    'errors' => $errors,
]);
