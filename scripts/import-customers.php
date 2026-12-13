<?php

declare(strict_types=1);

/**
 * Import the legacy registration desk data (storage/customer.json) into
 * customer_registrations.
 *
 * Usage:
 *   php scripts/import-customers.php [--dry-run] [--limit=100]
 *
 * The import is idempotent: existing registration numbers are skipped.
 */

require __DIR__ . '/../app/bootstrap.php';

use App\Database;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$file = BASE_PATH . '/storage/customer.json';
if (!is_file($file)) {
    fwrite(STDERR, "Missing legacy file: storage/customer.json\n");
    exit(1);
}

$raw = file_get_contents($file);
$rows = json_decode((string) $raw, true);
if (!is_array($rows)) {
    fwrite(STDERR, "Could not parse storage/customer.json\n");
    exit(1);
}

$dryRun = in_array('--dry-run', $argv, true);
$limit = null;
foreach (array_slice($argv, 1) as $argument) {
    if (str_starts_with($argument, '--limit=')) {
        $limit = max(1, (int) substr($argument, 8));
    }
}
if ($limit !== null) {
    $rows = array_slice($rows, 0, $limit);
}

$adminId = (int) (Database::value(
    "SELECT u.id FROM users u INNER JOIN roles r ON r.id = u.role_id WHERE r.slug = 'administrator' ORDER BY u.id LIMIT 1"
) ?? 1);

if ($adminId <= 0) {
    fwrite(STDERR, "No administrator account found for created_by.\n");
    exit(1);
}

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

$inserted = 0;
$skipped = 0;
$invalid = 0;

Database::transaction(static function () use (
    $rows,
    $dryRun,
    $adminId,
    $typeByGroup,
    $clip,
    $digits,
    $dateValue,
    &$inserted,
    &$skipped,
    &$invalid
): void {
    $now = now();

    foreach ($rows as $row) {
        if (!is_array($row)) {
            $invalid++;
            continue;
        }

        $regNo = trim((string) ($row['reg_no_new'] ?? ''));
        if ($regNo === '') {
            $regNo = trim((string) ($row['reg_no'] ?? ''));
        }
        $regNo = mb_substr($regNo, 0, 32);
        if ($regNo === '') {
            $invalid++;
            continue;
        }

        $existing = Database::value('SELECT id FROM customer_registrations WHERE reg_no = ? LIMIT 1', [$regNo]);
        if ($existing !== null) {
            $skipped++;
            continue;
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

        $data = [
            'reg_no' => $regNo,
            'auction_no' => $clip($row['auction_code'] ?? null, 64) ?? '',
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

        if ($dryRun) {
            $inserted++;
            continue;
        }

        Database::insert('customer_registrations', $data);
        $inserted++;
    }
});

if (!$dryRun) {
    $maxId = (int) (Database::value('SELECT MAX(id) FROM customer_registrations') ?? 0);
    $currentAuto = (int) (Database::value(
        "SELECT AUTO_INCREMENT FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'customer_registrations'"
    ) ?? 0);

    // Only repair a stale auto-increment value; never lower a manually advanced one.
    if ($maxId > 0 && ($currentAuto <= $maxId || $currentAuto === 0)) {
        Database::run('ALTER TABLE customer_registrations AUTO_INCREMENT = ' . ($maxId + 1));
    }
}

fwrite(
    STDOUT,
    ($dryRun ? 'Dry run: ' : 'Import complete: ')
    . $inserted . ' inserted, '
    . $skipped . ' skipped, '
    . $invalid . " invalid. "
    . "Next auto ID is ready.\n"
);
