<?php

declare(strict_types=1);

/**
 * Replace customer_registrations with the legacy registration desk records
 * from local_mtxsrs.tb_customer (reg_status != 'X').
 *
 * The few areas/contracts/auctions that reference an existing registration are
 * remapped to the matching legacy customer (by the cid embedded in the old
 * reg_no, with the company name as a safety check) before the old rows are
 * deleted, so ownership never breaks.
 *
 * Usage:
 *   php scripts/import-customers-db.php --dry-run
 *   php scripts/import-customers-db.php --replace
 */

require __DIR__ . '/../app/bootstrap.php';

use App\Database;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$config = require BASE_PATH . '/config/config.php';
$dbConfig = $config['db'] ?? [];

$dryRun = in_array('--dry-run', $argv, true);
$replace = in_array('--replace', $argv, true);
if (!$dryRun && !$replace) {
    fwrite(STDERR, "Refusing to change data: pass --dry-run to preview or --replace to import.\n");
    exit(1);
}

try {
    $legacy = new PDO(
        sprintf(
            'mysql:host=%s;port=%d;dbname=local_mtxsrs;charset=%s',
            (string) ($dbConfig['host'] ?? '127.0.0.1'),
            (int) ($dbConfig['port'] ?? 3306),
            (string) ($dbConfig['charset'] ?? 'utf8mb4')
        ),
        (string) ($dbConfig['user'] ?? ''),
        (string) ($dbConfig['pass'] ?? ''),
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $exception) {
    fwrite(STDERR, 'Cannot read local_mtxsrs.tb_customer: ' . $exception->getMessage() . "\n");
    exit(1);
}

$adminId = (int) (Database::value(
    "SELECT u.id FROM users u INNER JOIN roles r ON r.id = u.role_id WHERE r.slug = 'administrator' ORDER BY u.id LIMIT 1"
) ?? 1);

$typeByGroup = [
    'ACC' => 'accessories',
    'MTC' => 'motorcycle',
    'CAR' => 'car',
    'VEC' => 'vehicle',
    'VEH' => 'vehicle',
    'CDP' => 'car_display',
    'CON' => 'contractor',
    'OTH' => 'other',
];

$clip = static function (mixed $value, int $limit): ?string {
    if ($value === null) {
        return null;
    }
    $text = trim((string) $value);
    if ($text === '' || $text === 'None') {
        return null;
    }

    return mb_substr($text, 0, $limit);
};

$digits = static function (mixed $value): ?string {
    $text = preg_replace('/\D+/', '', (string) ($value ?? '')) ?? '';

    return $text === '' ? null : $text;
};

$dateValue = static function (mixed $value, string $fallback): string {
    $text = trim((string) ($value ?? ''));
    if ($text === '' || preg_match('/^0000-00-00/', $text) === 1) {
        return $fallback;
    }

    $date = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $text);
    $errors = DateTimeImmutable::getLastErrors();
    if (!$date instanceof DateTimeImmutable
        || (is_array($errors) && (($errors['warning_count'] ?? 0) > 0 || ($errors['error_count'] ?? 0) > 0))
        || (int) $date->format('Y') < 1900
        || (int) $date->format('Y') > 2100) {
        return $fallback;
    }

    return $date->format('Y-m-d H:i:s');
};

$now = now();
$rows = $legacy->query("SELECT * FROM tb_customer WHERE reg_status <> 'X' ORDER BY cid")->fetchAll();
$build = [];
$skippedNoRegNo = 0;
$seenRegNo = [];
$seenAuction = [];

foreach ($rows as $row) {
    $regNo = trim((string) ($row['reg_no'] ?? ''));
    if ($regNo === '') {
        $skippedNoRegNo++;
        continue;
    }
    $regNo = mb_substr($regNo, 0, 32);
    $regKey = mb_strtolower($regNo);
    if (isset($seenRegNo[$regKey])) {
        $skippedNoRegNo++;
        continue;
    }
    $seenRegNo[$regKey] = true;

    $auctionNo = $clip($row['auction_code'] ?? null, 64) ?? '';
    $auctionKey = mb_strtolower(trim($auctionNo));
    if ($auctionKey !== '' && isset($seenAuction[$auctionKey])) {
        $auctionNo = '';
    } elseif ($auctionKey !== '') {
        $seenAuction[$auctionKey] = true;
    }

    preg_match('/^(\d{2})-([A-Za-z0-9]{3})/', $regNo, $match);
    $groupCode = isset($match[2]) ? strtoupper((string) $match[2]) : 'OTH';
    $type = $typeByGroup[$groupCode] ?? 'other';

    $selected = [];
    preg_match_all('/\d{1,2}/', (string) ($row['product_category_selected'] ?? ''), $selectedMatches);
    foreach ($selectedMatches[0] ?? [] as $category) {
        $category = (int) $category;
        if ($category >= 1 && $category <= 33) {
            $selected[$category] = true;
        }
    }

    $details = [];
    $detailParts = explode('|', (string) ($row['product_detail'] ?? ''));
    foreach ($detailParts as $index => $detail) {
        $category = $index + 1;
        $detail = trim($detail);
        if ($category >= 1 && $category <= 33 && $detail !== '') {
            $details[$category] = mb_substr($detail, 0, 255);
            $selected[$category] = true;
        }
    }

    $categories = array_map('intval', array_keys($selected));
    sort($categories);

    $productOther = $details[33] ?? null;
    $typeOther = null;
    if ($type === 'other') {
        $typeOther = $clip($row['shortname'] ?? null, 160)
            ?? $clip($row['remark_info'] ?? null, 160)
            ?? 'Legacy customer';
    }

    $companyTh = $clip($row['reg_company_name_th'] ?? null, 190);
    $companyEn = $clip($row['reg_company_name_en'] ?? null, 190);
    if ($companyTh === null && $companyEn === null) {
        $companyEn = 'Legacy customer ' . $regNo;
    }

    $salesNotes = array_values(array_filter([
        trim((string) ($row['remark_info'] ?? '')),
        trim((string) ($row['remark_contract'] ?? '')),
    ], static fn (string $value): bool => $value !== ''));
    $salesNotes = $salesNotes === [] ? null : mb_substr(implode(' | ', $salesNotes), 0, 500);

    $created = $dateValue($row['reg_date'] ?? null, $now);
    $updated = $dateValue($row['reg_update'] ?? null, $created);

    $build[] = [
        'id' => (int) $row['cid'],
        'reg_no' => $regNo,
        'auction_no' => $auctionNo,
        'customer_type' => $type,
        'customer_group_code' => mb_substr($groupCode, 0, 3),
        'customer_type_other' => $typeOther,
        'company_name_th' => $companyTh,
        'company_name_en' => $companyEn,
        'logo_path' => null,
        'address_no' => $clip($row['reg_addr_no'] ?? null, 80),
        'address_building' => $clip(trim((string) ($row['reg_addr_building'] ?? '') . ' ' . (string) ($row['reg_addr_building1'] ?? '')), 120),
        'address_floor' => null,
        'address_village' => $clip($row['reg_addr_mooban2'] ?? null, 120),
        'address_moo' => $clip($row['reg_addr_moo'] ?? null, 20),
        'address_soi' => $clip($row['reg_addr_soi'] ?? null, 120),
        'address_road' => $clip($row['reg_addr_road'] ?? null, 120),
        'address_sub_district' => $clip($row['reg_addr_sub_district'] ?? null, 120),
        'address_district' => $clip($row['reg_addr_district'] ?? null, 120),
        'address_province' => $clip($row['reg_addr_province'] ?? null, 120),
        'address_country' => $clip($row['reg_addr_country'] ?? null, 120),
        'address_postal_code' => $clip($row['reg_addr_zip'] ?? null, 20),
        'tel' => $clip($row['reg_tel'] ?? null, 40),
        'fax' => $clip($row['reg_fax'] ?? null, 40),
        'email' => $clip($row['reg_email'] ?? null, 190),
        'website' => $clip($row['reg_website'] ?? null, 190),
        'contact1_name' => $clip($row['reg_contact_person1'] ?? null, 120),
        'contact1_position' => $clip($row['reg_person1_position'] ?? null, 120),
        'contact2_name' => $clip($row['reg_contact_person2'] ?? null, 120),
        'contact2_position' => $clip($row['reg_person2_position'] ?? null, 120),
        'tax_id' => $digits($row['reg_company_tax_id'] ?? null),
        'customer_no' => $clip($row['customer_no'] ?? null, 40),
        'acc_company_name_th' => $clip($row['acc_company_name_th'] ?? null, 190),
        'acc_company_name_en' => $clip($row['acc_company_name_en'] ?? null, 190),
        'acc_address_no' => $clip($row['acc_addr_no'] ?? null, 80),
        'acc_address_building' => $clip(trim((string) ($row['acc_addr_building'] ?? '') . ' ' . (string) ($row['acc_addr_building1'] ?? '')), 120),
        'acc_address_floor' => null,
        'acc_address_village' => $clip($row['acc_addr_mooban2'] ?? null, 120),
        'acc_address_moo' => $clip($row['acc_addr_moo'] ?? null, 20),
        'acc_address_soi' => $clip($row['acc_addr_soi'] ?? null, 120),
        'acc_address_road' => $clip($row['acc_addr_road'] ?? null, 120),
        'acc_address_sub_district' => $clip($row['acc_addr_sub_district'] ?? null, 120),
        'acc_address_district' => $clip($row['acc_addr_district'] ?? null, 120),
        'acc_address_province' => $clip($row['acc_addr_province'] ?? null, 120),
        'acc_address_country' => $clip($row['acc_addr_country'] ?? null, 120),
        'acc_address_postal_code' => $clip($row['acc_addr_zip'] ?? null, 20),
        'acc_tax_id' => null,
        'acc_customer_no' => null,
        'acc_contact_name' => $clip($row['acc_contact_person'] ?? null, 120),
        'acc_contact_position' => $clip($row['acc_contact_person_pos'] ?? null, 120),
        'product_categories' => json_encode($categories, JSON_UNESCAPED_UNICODE),
        'product_details' => $details === [] ? null : json_encode($details, JSON_UNESCAPED_UNICODE),
        'product_other' => $productOther,
        'salesperson' => $clip($row['officer_sale'] ?? null, 120) ?? $clip($row['officer_register'] ?? null, 120),
        'sales_contact' => null,
        'sales_notes' => $salesNotes,
        'source' => 'legacy',
        'created_by' => $adminId,
        'created_at' => $created,
        'updated_at' => $updated,
    ];
}

if ($build === []) {
    fwrite(STDERR, "No active legacy registrations were found.\n");
    exit(1);
}

fwrite(STDOUT, sprintf(
    "Legacy rows: %d active, %d importable, %d skipped (no/duplicate reg_no).\n",
    count($rows),
    count($build),
    $skippedNoRegNo
));

if ($dryRun) {
    fwrite(STDOUT, "Dry run: nothing was written.\n");
    exit(0);
}

// ---------------------------------------------------------------------------
// References that must survive the replacement.
// ---------------------------------------------------------------------------
$refQuery = static function (string $sql): array {
    return Database::fetchAll($sql);
};

$referenced = $refQuery(
    "SELECT DISTINCT customer_registration_id AS id FROM floorplan_shapes WHERE customer_registration_id > 0
     UNION SELECT DISTINCT customer_registration_id FROM contracts WHERE customer_registration_id > 0
     UNION SELECT DISTINCT owner_customer_id FROM contracts WHERE owner_customer_id > 0
     UNION SELECT DISTINCT customer_registration_id FROM auction_entries WHERE customer_registration_id > 0
     UNION SELECT DISTINCT owner_customer_id FROM auction_areas WHERE owner_customer_id > 0"
);

$normalise = static function (?string $value): string {
    return preg_replace('/[^a-z0-9]+/', '', mb_strtolower((string) $value)) ?? '';
};

$mapping = [];
$byCid = [];
foreach ($build as $candidate) {
    $byCid[(int) $candidate['id']] = $candidate;
}

foreach ($referenced as $ref) {
    $oldId = (int) $ref['id'];
    $current = Database::fetch('SELECT id, reg_no, company_name_en, company_name_th, tax_id FROM customer_registrations WHERE id = ?', [$oldId]);
    if ($current === null) {
        continue;
    }

    $candidates = [];
    if (preg_match('/(\d+)\s*$/', (string) $current['reg_no'], $digitsMatch) === 1) {
        $candidates[] = (int) ltrim((string) $digitsMatch[1], '0');
    }
    $tax = trim((string) ($current['tax_id'] ?? ''));
    if ($tax !== '') {
        foreach ($build as $candidate) {
            if (trim((string) ($candidate['tax_id'] ?? '')) === $tax) {
                $candidates[] = (int) $candidate['id'];
            }
        }
    }
    $wantedName = $normalise((string) (($current['company_name_en'] ?? '') !== '' ? $current['company_name_en'] : ($current['company_name_th'] ?? '')));
    if ($wantedName !== '') {
        foreach ($build as $candidate) {
            $name = $normalise((string) (($candidate['company_name_en'] ?? '') !== '' ? $candidate['company_name_en'] : ($candidate['company_name_th'] ?? '')));
            if ($name === $wantedName) {
                $candidates[] = (int) $candidate['id'];
            }
        }
    }

    $matched = null;
    foreach (array_unique($candidates) as $cid) {
        if (isset($byCid[$cid])) {
            $matched = $cid;
            break;
        }
    }
    if ($matched === null) {
        fwrite(STDERR, sprintf(
            "Aborting: referenced customer #%d (%s) has no active legacy match.\n",
            $oldId,
            (string) $current['reg_no']
        ));
        exit(1);
    }
    $mapping[$oldId] = $matched;
}

// Snapshot exactly which rows point at which old id.
$shapeRefs = $refQuery('SELECT id, customer_registration_id AS old_id FROM floorplan_shapes WHERE customer_registration_id > 0');
$contractRefs = $refQuery('SELECT id, customer_registration_id, owner_customer_id FROM contracts WHERE customer_registration_id > 0 OR owner_customer_id > 0');
$entryRefs = $refQuery('SELECT id, customer_registration_id AS old_id FROM auction_entries WHERE customer_registration_id > 0');
$areaRefs = $refQuery('SELECT id, owner_customer_id AS old_id FROM auction_areas WHERE owner_customer_id > 0');

$backup = 'customer_registrations_backup_' . date('Ymd_His');
Database::run('CREATE TABLE `' . $backup . '` AS SELECT * FROM customer_registrations');
fwrite(STDOUT, 'Backup table: ' . $backup . "\n");

Database::transaction(static function () use (
    $build,
    $mapping,
    $shapeRefs,
    $contractRefs,
    $entryRefs,
    $areaRefs
): void {
    Database::run('UPDATE floorplan_shapes SET customer_registration_id = NULL WHERE customer_registration_id > 0');
    Database::run('UPDATE contracts SET customer_registration_id = NULL WHERE customer_registration_id > 0');
    Database::run('UPDATE contracts SET owner_customer_id = NULL WHERE owner_customer_id > 0');
    Database::run('UPDATE auction_entries SET customer_registration_id = NULL WHERE customer_registration_id > 0');
    Database::run('UPDATE auction_areas SET owner_customer_id = NULL WHERE owner_customer_id > 0');

    Database::run('DELETE FROM customer_registrations');

    $inserted = 0;
    foreach ($build as $row) {
        Database::insert('customer_registrations', $row);
        $inserted++;
    }

    foreach ($shapeRefs as $ref) {
        $old = (int) $ref['old_id'];
        if (isset($mapping[$old])) {
            Database::update('floorplan_shapes', ['customer_registration_id' => $mapping[$old]], 'id = ?', [(int) $ref['id']]);
        }
    }
    foreach ($contractRefs as $ref) {
        $changes = [];
        if ((int) $ref['customer_registration_id'] > 0 && isset($mapping[(int) $ref['customer_registration_id']])) {
            $changes['customer_registration_id'] = $mapping[(int) $ref['customer_registration_id']];
        }
        if ((int) $ref['owner_customer_id'] > 0 && isset($mapping[(int) $ref['owner_customer_id']])) {
            $changes['owner_customer_id'] = $mapping[(int) $ref['owner_customer_id']];
        }
        if ($changes !== []) {
            Database::update('contracts', $changes, 'id = ?', [(int) $ref['id']]);
        }
    }
    foreach ($entryRefs as $ref) {
        $old = (int) $ref['old_id'];
        if (isset($mapping[$old])) {
            Database::update('auction_entries', ['customer_registration_id' => $mapping[$old]], 'id = ?', [(int) $ref['id']]);
        }
    }
    foreach ($areaRefs as $ref) {
        $old = (int) $ref['old_id'];
        if (isset($mapping[$old])) {
            Database::update('auction_areas', ['owner_customer_id' => $mapping[$old]], 'id = ?', [(int) $ref['id']]);
        }
    }
});

$count = (int) Database::value('SELECT COUNT(*) FROM customer_registrations');
fwrite(STDOUT, sprintf(
    "Import complete: %d registrations replaced (legacy active: %d, skipped: %d).\n",
    $count,
    count($rows),
    $skippedNoRegNo
));
fwrite(STDOUT, 'Backup kept as `' . $backup . "`.\n");
