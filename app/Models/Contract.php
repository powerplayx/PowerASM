<?php

declare(strict_types=1);

namespace App\Models;

use App\Database;

/**
 * Exhibition-space contracts. Values and field positions are stored per
 * contract so they can be aligned to the pre-printed A4 carbon form.
 */
final class Contract
{
    public const DEFAULT_BACKGROUND = 'contract-2026.jpg';

    public const STATUSES = [
        'draft' => 'Draft',
        'final' => 'Final',
        'cancelled' => 'Cancelled',
    ];

    /** @var array<string, array{label: string, x: float, y: float, w: float, align: string, size: float}> */
    /**
     * Fields that hold numbers or money. They always print right-aligned so
     * digits line up inside the pre-printed boxes, even when an older saved
     * layout still says "left".
     *
     * @var list<string>
     */
    public const NUMERIC_FIELDS = [
        'area_size', 'price_per_sqm',
        'display_pct', 'display_area', 'display_amount',
        'other_pct', 'other_area', 'other_amount',
        'commercial_pct', 'commercial_area', 'commercial_amount',
        'discount_1', 'discount_2', 'discount_total',
        'net_amount', 'vat', 'total_amount',
    ];

    public const FIELDS = [
        'contract_no' => ['label' => 'Contract No.', 'x' => 76.5, 'y' => 5.4, 'w' => 20, 'align' => 'left', 'size' => 9],
        'contract_date' => ['label' => 'Contract date', 'x' => 76.5, 'y' => 7.4, 'w' => 20, 'align' => 'left', 'size' => 9],
        'contract_person' => ['label' => 'Contract person', 'x' => 12.5, 'y' => 15.9, 'w' => 74, 'align' => 'left', 'size' => 9],
        'customer_name' => ['label' => 'Contract customer', 'x' => 12.5, 'y' => 17.5, 'w' => 74, 'align' => 'left', 'size' => 9],
        'customer_address' => ['label' => 'Address', 'x' => 12.5, 'y' => 19.7, 'w' => 74, 'align' => 'left', 'size' => 8.5],
        'customer_tax_id' => ['label' => 'Tax ID', 'x' => 55, 'y' => 22.0, 'w' => 32, 'align' => 'left', 'size' => 8.5],
        'customer_phone' => ['label' => 'Telephone', 'x' => 12.5, 'y' => 24.4, 'w' => 30, 'align' => 'left', 'size' => 8.5],
        'customer_fax' => ['label' => 'Fax', 'x' => 55, 'y' => 24.4, 'w' => 32, 'align' => 'left', 'size' => 8.5],
        'customer_products' => ['label' => 'Products displayed', 'x' => 12.5, 'y' => 26.5, 'w' => 74, 'align' => 'left', 'size' => 8.5],
        'area_label' => ['label' => 'Area / booth', 'x' => 55, 'y' => 31.2, 'w' => 22, 'align' => 'left', 'size' => 9],
        'area_size' => ['label' => 'Area size (m²)', 'x' => 55, 'y' => 33.4, 'w' => 18, 'align' => 'right', 'size' => 9],
        'price_per_sqm' => ['label' => 'Price / m²', 'x' => 77, 'y' => 33.4, 'w' => 17, 'align' => 'right', 'size' => 9],
        'display_pct' => ['label' => 'Display %', 'x' => 17, 'y' => 36.1, 'w' => 10, 'align' => 'right', 'size' => 9],
        'display_area' => ['label' => 'Display area', 'x' => 35, 'y' => 36.1, 'w' => 15, 'align' => 'right', 'size' => 9],
        'display_amount' => ['label' => 'Display amount', 'x' => 77, 'y' => 36.1, 'w' => 17, 'align' => 'right', 'size' => 9],
        'other_pct' => ['label' => 'Other %', 'x' => 17, 'y' => 38.9, 'w' => 10, 'align' => 'right', 'size' => 9],
        'other_area' => ['label' => 'Other area', 'x' => 35, 'y' => 38.9, 'w' => 15, 'align' => 'right', 'size' => 9],
        'other_amount' => ['label' => 'Other amount', 'x' => 77, 'y' => 38.9, 'w' => 17, 'align' => 'right', 'size' => 9],
        'commercial_pct' => ['label' => 'Commercial %', 'x' => 17, 'y' => 41.7, 'w' => 10, 'align' => 'right', 'size' => 9],
        'commercial_area' => ['label' => 'Commercial area', 'x' => 35, 'y' => 41.7, 'w' => 15, 'align' => 'right', 'size' => 9],
        'commercial_amount' => ['label' => 'Commercial amount', 'x' => 77, 'y' => 41.7, 'w' => 17, 'align' => 'right', 'size' => 9],
        'discount_1' => ['label' => 'Discount 1', 'x' => 77, 'y' => 45.0, 'w' => 17, 'align' => 'right', 'size' => 9],
        'discount_2' => ['label' => 'Discount 2', 'x' => 77, 'y' => 47.2, 'w' => 17, 'align' => 'right', 'size' => 9],
        'discount_total' => ['label' => 'Discount total', 'x' => 77, 'y' => 49.4, 'w' => 17, 'align' => 'right', 'size' => 9],
        'net_amount' => ['label' => 'Net amount', 'x' => 77, 'y' => 52.9, 'w' => 17, 'align' => 'right', 'size' => 9],
        'vat' => ['label' => 'VAT 7%', 'x' => 77, 'y' => 55.1, 'w' => 17, 'align' => 'right', 'size' => 9],
        'total_amount' => ['label' => 'Total amount', 'x' => 77, 'y' => 57.3, 'w' => 17, 'align' => 'right', 'size' => 9],
    ];

    public const VAT_RATE = 0.07;

    /** How the contract date is printed. */
    public const DATE_STYLES = [
        'thai' => 'Thai date',
        'english' => 'English date',
        'custom' => 'Custom text',
    ];

    public const THAI_MONTHS = [
        1 => 'ม.ค.', 2 => 'ก.พ.', 3 => 'มี.ค.', 4 => 'เม.ย.', 5 => 'พ.ค.', 6 => 'มิ.ย.',
        7 => 'ก.ค.', 8 => 'ส.ค.', 9 => 'ก.ย.', 10 => 'ต.ค.', 11 => 'พ.ย.', 12 => 'ธ.ค.',
    ];

    public const ENGLISH_MONTHS = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'May', 6 => 'Jun',
        7 => 'Jul', 8 => 'Aug', 9 => 'Sep', 10 => 'Oct', 11 => 'Nov', 12 => 'Dec',
    ];

    /** Old SRS defaults for the two special discounts (percent). */
    public const BOOKED_DISCOUNT = 15.0;

    public const RETURNING_DISCOUNT = 10.0;

    private function __construct()
    {
    }

    /**
     * Area types carry the price formula: how much of the booked area is
     * charged at full price, half price or free, and the price per m².
     *
     * @return list<array<string, mixed>>
     */
    public static function areaTypes(bool $activeOnly = true): array
    {
        $sql = 'SELECT * FROM area_types';
        if ($activeOnly) {
            $sql .= ' WHERE is_active = 1';
        }

        return Database::fetchAll($sql . ' ORDER BY sort_order ASC, code ASC');
    }

    /**
     * Label for an area type without repeating the code: the seeded
     * descriptions already start with it ("1.1 หมวด…").
     *
     * @param array<string, mixed> $type
     */
    public static function typeLabel(array $type): string
    {
        $code = trim((string) ($type['code'] ?? ''));
        $description = trim((string) ($type['description'] ?? ''));

        if ($code === '') {
            return $description;
        }
        if ($description === '') {
            return $code;
        }
        if (preg_match('/^' . preg_quote($code, '/') . '(\s|$)/u', $description) === 1) {
            return $description;
        }

        return $code . ' · ' . $description;
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function areaType(?string $code): ?array
    {
        if ($code === null || trim($code) === '') {
            return null;
        }

        return Database::fetch('SELECT * FROM area_types WHERE code = ? LIMIT 1', [trim($code)]);
    }

    /**
     * Square metres for a floor-plan area: use the stored Width/Height when set,
     * otherwise derive them from the drawn outline and the map scale.
     *
     * @param array<string, mixed> $shape
     */
    public static function shapeSquareMetres(array $shape, float $scale = 0.0): ?float
    {
        $width = isset($shape['width_m']) ? (float) $shape['width_m'] : 0.0;
        $height = isset($shape['height_m']) ? (float) $shape['height_m'] : 0.0;
        if ($width > 0 && $height > 0) {
            // Contracts use the same precision the floor plan shows (1 decimal),
            // so the printed total always equals the sum of the area chips.
            return round($width * $height, 1);
        }

        if ($scale <= 0) {
            return null;
        }

        $points = json_decode((string) ($shape['points'] ?? ''), true);
        if (!is_array($points)) {
            return null;
        }

        $xs = [];
        $ys = [];
        foreach ($points as $point) {
            if (is_array($point) && count($point) >= 2) {
                $xs[] = (float) $point[0];
                $ys[] = (float) $point[1];
            }
        }
        if ($xs === []) {
            return null;
        }

        $metresWide = (max($xs) - min($xs)) / $scale;
        $metresTall = (max($ys) - min($ys)) / $scale;
        if ($metresWide <= 0 || $metresTall <= 0) {
            return null;
        }

        return round($metresWide * $metresTall, 1);
    }

    /**
     * The SRS price calculation, ported from srs_contract_edit.php.
     *
     *  - the area type decides the full / half / free percentages and price per m²
     *  - every part is a percentage of the booked area
     *  - the other-discount is deducted from the full-price part first
     *  - the special discounts are applied one after another on the remainder
     *  - net = all parts − discounts, then 7% VAT
     *
     * @param array{total_sqm?: float|int|string, price_per_sqm?: float|int|string, full_percent?: float|int|string, half_percent?: float|int|string, free_percent?: float|int|string, discount_other?: float|int|string, booked_percent?: float|int|string, returning_percent?: float|int|string, extra_percent?: float|int|string} $input
     * @return array<string, float>
     */
    public static function calculatePricing(array $input): array
    {
        $totalSqm = round(max(0.0, (float) ($input['total_sqm'] ?? 0)), 2);
        $price = round(max(0.0, (float) ($input['price_per_sqm'] ?? 0)), 2);
        $fullPercent = self::percent($input['full_percent'] ?? 0);
        $halfPercent = self::percent($input['half_percent'] ?? 0);
        $freePercent = self::percent($input['free_percent'] ?? 0);

        $fullSqm = round($totalSqm * $fullPercent / 100, 2);
        $halfSqm = round($totalSqm * $halfPercent / 100, 2);
        $freeSqm = round($totalSqm * $freePercent / 100, 2);

        $fullAmount = round($fullSqm * $price, 2);
        $halfAmount = round($halfSqm * $price * 0.5, 2);
        $freeAmount = 0.0;

        $discountOther = round(max(0.0, (float) ($input['discount_other'] ?? 0)), 2);
        $bookedPercent = self::percent($input['booked_percent'] ?? 0);
        $returningPercent = self::percent($input['returning_percent'] ?? 0);
        $extraPercent = self::percent($input['extra_percent'] ?? 0);

        $afterOther = $fullAmount - $discountOther;
        $bookedAmount = round($afterOther * $bookedPercent / 100, 2);
        $afterBooked = $afterOther - $bookedAmount;
        $returningAmount = round($afterBooked * $returningPercent / 100, 2);
        $afterReturning = $afterBooked - $returningAmount;
        $extraAmount = round($afterReturning * $extraPercent / 100, 2);

        $discountSpecial = round($bookedAmount + $returningAmount + $extraAmount, 2);
        $discountTotal = round($discountOther + $discountSpecial, 2);
        $net = round($fullAmount + $halfAmount + $freeAmount - $discountTotal, 2);
        $vat = round($net * self::VAT_RATE, 2);

        return [
            'total_sqm' => $totalSqm,
            'price_per_sqm' => $price,
            'full_percent' => $fullPercent,
            'half_percent' => $halfPercent,
            'free_percent' => $freePercent,
            'full_sqm' => $fullSqm,
            'half_sqm' => $halfSqm,
            'free_sqm' => $freeSqm,
            'full_amount' => $fullAmount,
            'half_amount' => $halfAmount,
            'free_amount' => $freeAmount,
            'discount_other' => $discountOther,
            'booked_percent' => $bookedPercent,
            'returning_percent' => $returningPercent,
            'extra_percent' => $extraPercent,
            'discount_special' => $discountSpecial,
            'discount_total' => $discountTotal,
            'net_amount' => $net,
            'vat' => $vat,
            'total_amount' => round($net + $vat, 2),
        ];
    }

    /**
     * Turn a calculation into the printable contract fields.
     *
     * The values line up with the 2026 form: display = free, other = half price,
     * commercial = full price.
     *
     * @param array<string, float> $pricing
     * @return array<string, string>
     */
    public static function pricingData(array $pricing): array
    {
        return [
            'price_per_sqm' => self::money($pricing['price_per_sqm'] ?? 0),
            'display_pct' => self::percentText($pricing['free_percent'] ?? 0),
            'display_area' => self::money($pricing['free_sqm'] ?? 0),
            'display_amount' => self::money($pricing['free_amount'] ?? 0),
            'other_pct' => self::percentText($pricing['half_percent'] ?? 0),
            'other_area' => self::money($pricing['half_sqm'] ?? 0),
            'other_amount' => self::money($pricing['half_amount'] ?? 0),
            'commercial_pct' => self::percentText($pricing['full_percent'] ?? 0),
            'commercial_area' => self::money($pricing['full_sqm'] ?? 0),
            'commercial_amount' => self::money($pricing['full_amount'] ?? 0),
            'discount_1' => self::money($pricing['discount_other'] ?? 0),
            'discount_2' => self::money($pricing['discount_special'] ?? 0),
            'discount_total' => self::money($pricing['discount_total'] ?? 0),
            'net_amount' => self::money($pricing['net_amount'] ?? 0),
            'vat' => self::money($pricing['vat'] ?? 0),
            'total_amount' => self::money($pricing['total_amount'] ?? 0),
        ];
    }

    /**
     * Stored pricing snapshot for a contract (empty when none was calculated).
     *
     * @param array<string, mixed> $contract
     * @return array<string, mixed>
     */
    public static function pricing(array $contract): array
    {
        $stored = json_decode((string) ($contract['pricing_json'] ?? 'null'), true);

        return is_array($stored) ? $stored : [];
    }

    /**
     * Render the contract date for printing.
     *
     *   thai     1 ธ.ค. 2569
     *   english  Dec 1, 2026
     *   custom   the text typed by the user
     */
    public static function formatDate(string $isoDate, string $style, string $custom = ''): string
    {
        $style = array_key_exists($style, self::DATE_STYLES) ? $style : 'thai';
        if ($style === 'custom') {
            return trim($custom);
        }

        $time = strtotime($isoDate);
        if ($time === false) {
            return '';
        }

        $day = (int) date('j', $time);
        $month = (int) date('n', $time);
        $year = (int) date('Y', $time);

        if ($style === 'thai') {
            return $day . ' ' . self::THAI_MONTHS[$month] . ' ' . ($year + 543);
        }

        return self::ENGLISH_MONTHS[$month] . ' ' . $day . ', ' . $year;
    }

    private static function percent(float|int|string $value): float
    {
        return round(max(0.0, min(100.0, (float) $value)), 2);
    }

    private static function money(float|int|string $value): string
    {
        return number_format((float) $value, 2, '.', ',');
    }

    /**
     * How a stored contract value is shown on the sheet. Money and measured
     * values always get two decimals and thousands separators — also for
     * contracts saved before the separator was introduced.
     */
    public static function displayValue(string $key, string $value): string
    {
        $value = trim($value);
        if ($value === '' || !in_array($key, self::NUMERIC_FIELDS, true)) {
            return $value;
        }

        $numeric = str_replace([' ', ','], '', $value);
        if (!is_numeric($numeric)) {
            return $value;
        }

        if (str_ends_with($key, '_pct')) {
            $number = round((float) $numeric, 2);

            return rtrim(rtrim(number_format($number, 2, '.', ''), '0'), '.');
        }

        return number_format((float) $numeric, 2, '.', ',');
    }

    private static function percentText(float|int|string $value): string
    {
        $number = round((float) $value, 2);

        return $number === floor($number) ? (string) (int) $number : number_format($number, 2, '.', '');
    }

    /**
     * Contracts dated inside a calendar range, with their areas summarised for
     * the month view (owner, labels and total m²).
     *
     * @return list<array<string, mixed>>
     */
    public static function forCalendar(string $startDate, string $endDate, ?int $ownerId = null): array
    {
        $params = [$startDate, $endDate];
        $sql = 'SELECT c.* FROM contracts c
                WHERE c.contract_date >= ? AND c.contract_date <= ?
                  AND c.status <> \'cancelled\'';
        if ($ownerId !== null && $ownerId > 0) {
            $sql .= ' AND c.owner_customer_id = ?';
            $params[] = $ownerId;
        }
        $sql .= ' ORDER BY c.contract_date ASC, c.id ASC';

        $rows = Database::fetchAll($sql, $params);
        if ($rows === []) {
            return [];
        }

        $ids = array_map(static fn (array $row): int => (int) $row['id'], $rows);
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $areas = Database::fetchAll(
            "SELECT contract_id, label, owner_name, area_size
             FROM contract_areas WHERE contract_id IN ({$placeholders}) ORDER BY id ASC",
            $ids
        );

        $byContract = [];
        foreach ($areas as $area) {
            $byContract[(int) $area['contract_id']][] = $area;
        }

        foreach ($rows as &$row) {
            $list = $byContract[(int) $row['id']] ?? [];
            $total = 0.0;
            $labels = [];
            $owners = [];
            foreach ($list as $area) {
                $total += (float) ($area['area_size'] ?? 0);
                if (trim((string) $area['label']) !== '') {
                    $labels[] = (string) $area['label'];
                }
                if (trim((string) ($area['owner_name'] ?? '')) !== '') {
                    $owners[] = (string) $area['owner_name'];
                }
            }
            $row['area_rows'] = $list;
            $row['area_labels'] = implode(', ', array_unique($labels));
            $row['area_total'] = $total;
            $row['owner_label'] = implode(', ', array_unique($owners)) ?: (string) ($row['owner_name'] ?? '');
        }
        unset($row);

        return $rows;
    }

    /**
     * Distinct contract owners for the calendar filter.
     *
     * @return list<array{id: int, name: string}>
     */
    public static function calendarOwners(): array
    {
        $rows = Database::fetchAll(
            "SELECT c.owner_customer_id AS id,
                    COALESCE(NULLIF(MAX(c.owner_name), ''), CONCAT('Customer #', c.owner_customer_id)) AS name
             FROM contracts c
             WHERE c.status <> 'cancelled' AND c.owner_customer_id IS NOT NULL
             GROUP BY c.owner_customer_id
             ORDER BY name ASC"
        );

        return array_map(
            static fn (array $row): array => ['id' => (int) $row['id'], 'name' => (string) $row['name']],
            $rows
        );
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function all(): array
    {
        return Database::fetchAll(
            'SELECT c.*, u.full_name AS created_by_name, cu.full_name AS cancelled_by_name
             FROM contracts c
             INNER JOIN users u ON u.id = c.created_by
             LEFT JOIN users cu ON cu.id = c.cancelled_by
             ORDER BY c.contract_date DESC, c.id DESC'
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function find(int $id): ?array
    {
        return Database::fetch(
            'SELECT c.*, u.full_name AS created_by_name, cu.full_name AS cancelled_by_name
             FROM contracts c
             INNER JOIN users u ON u.id = c.created_by
             LEFT JOIN users cu ON cu.id = c.cancelled_by
             WHERE c.id = ?
             LIMIT 1',
            [$id]
        );
    }

    public static function nextNumber(): string
    {
        for ($attempt = 0; $attempt < 8; $attempt++) {
            $number = 'CT-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(2)));
            if ((int) Database::value('SELECT COUNT(*) FROM contracts WHERE contract_no = ?', [$number]) === 0) {
                return $number;
            }
        }

        return 'CT-' . date('Ymd-His');
    }

    /**
     * @param array{contract_no: string, contract_date: string, form_code?: ?string, area_shape_id: ?int, owner_customer_id: ?int, customer_registration_id: ?int, owner_name: ?string, customer_name: ?string, area_label: ?string, area_size: ?string, total_amount: ?float, background_path: ?string, data: array<string, string>, layout: array<string, array<string, mixed>>, areas?: list<array{shape_id: int, label: string, owner_name: ?string, area_size: ?string}>} $data
     */
    public static function create(array $data, int $userId): int
    {
        return Database::transaction(function () use ($data, $userId): int {
            $id = Database::insert('contracts', [
            'contract_no' => $data['contract_no'],
            'contract_date' => $data['contract_date'],
            'date_style' => $data['date_style'] ?? 'thai',
            'date_custom' => $data['date_custom'] ?? null,
            'form_code' => $data['form_code'] ?? null,
            'area_shape_id' => $data['area_shape_id'],
            'owner_customer_id' => $data['owner_customer_id'],
            'customer_registration_id' => $data['customer_registration_id'],
            'owner_name' => $data['owner_name'],
            'customer_name' => $data['customer_name'],
            'area_label' => $data['area_label'],
            'area_size' => $data['area_size'],
            'area_type_code' => $data['area_type_code'] ?? null,
            'total_sqm' => $data['total_sqm'] ?? null,
            'price_per_sqm' => $data['price_per_sqm'] ?? null,
            'total_amount' => $data['total_amount'],
            'pricing_json' => isset($data['pricing']) && is_array($data['pricing'])
                ? json_encode($data['pricing'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
                : null,
            'status' => 'draft',
            'background_path' => $data['background_path'],
            'layout_json' => json_encode($data['layout'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'data_json' => json_encode($data['data'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'created_by' => $userId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            foreach ($data['areas'] ?? [] as $area) {
                self::insertArea($id, $area);
            }

            return $id;
        });
    }

    /**
     * @param array{shape_id: int, label: string, owner_name: ?string, area_size: ?string} $area
     */
    private static function insertArea(int $contractId, array $area): void
    {
        Database::insert('contract_areas', [
            'contract_id' => $contractId,
            'shape_id' => (int) $area['shape_id'] > 0 ? (int) $area['shape_id'] : null,
            'label' => mb_substr((string) $area['label'], 0, 120),
            'owner_name' => $area['owner_name'] !== null ? mb_substr((string) $area['owner_name'], 0, 190) : null,
            'area_size' => $area['area_size'] !== null ? mb_substr((string) $area['area_size'], 0, 80) : null,
            'created_at' => now(),
        ]);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function areas(int $contractId): array
    {
        return Database::fetchAll(
            'SELECT * FROM contract_areas WHERE contract_id = ? ORDER BY id ASC',
            [$contractId]
        );
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function update(int $id, array $data): void
    {
        $allowed = [
            'contract_no', 'contract_date', 'date_style', 'date_custom', 'form_code', 'owner_name', 'customer_name', 'area_label',
            'area_size', 'area_type_code', 'total_sqm', 'price_per_sqm',
            'total_amount', 'pricing_json', 'status', 'background_path', 'layout_json', 'data_json',
            'area_shape_id', 'owner_customer_id', 'customer_registration_id',
        ];
        $changes = [];
        foreach ($allowed as $field) {
            if (array_key_exists($field, $data)) {
                $changes[$field] = $data[$field];
            }
        }
        if ($changes === []) {
            return;
        }
        $changes['updated_at'] = now();
        Database::update('contracts', $changes, 'id = ?', [$id]);
    }

    public static function cancel(int $id, int $userId): void
    {
        Database::update('contracts', [
            'status' => 'cancelled',
            'cancelled_at' => now(),
            'cancelled_by' => $userId,
            'updated_at' => now(),
        ], 'id = ?', [$id]);
    }

    public static function remove(int $id): void
    {
        Database::delete('contracts', 'id = ?', [$id]);
    }

    /**
     * @return array<string, string>
     */
    public static function data(array $contract): array
    {
        $data = json_decode((string) ($contract['data_json'] ?? 'null'), true);
        $result = [];
        foreach (array_keys(self::FIELDS) as $key) {
            $result[$key] = is_array($data) && isset($data[$key]) ? (string) $data[$key] : '';
        }

        // The printed date always follows the contract's date option, even for
        // contracts created before the option existed or when it was changed
        // without touching the stored text.
        $result['contract_date'] = self::formatDate(
            (string) ($contract['contract_date'] ?? ''),
            (string) ($contract['date_style'] ?? 'thai'),
            (string) ($contract['date_custom'] ?? '')
        );

        return $result;
    }

    /**
     * The field layout a user starts a new contract with.
     *
     * Order: the layout saved on their user profile, then the layout of their
     * most recent contract (which is then stored on the profile), then the
     * administrator's saved layout, then the built-in defaults.
     *
     * @return array<string, array{x: float, y: float, w: float, align: string, size: float}>
     */
    public static function layoutForUser(int $userId): array
    {
        $saved = Database::value('SELECT contract_layout_json FROM users WHERE id = ?', [$userId]);
        if (is_string($saved) && trim($saved) !== '') {
            $decoded = json_decode($saved, true);
            if (is_array($decoded)) {
                return self::normalizeLayout($decoded);
            }
        }

        $previous = Database::fetch(
            'SELECT layout_json FROM contracts WHERE created_by = ? ORDER BY id DESC LIMIT 1',
            [$userId]
        );
        if ($previous !== null) {
            $layout = self::normalizeLayout(json_decode((string) ($previous['layout_json'] ?? ''), true));
            self::rememberLayout($userId, $layout);

            return $layout;
        }

        $admin = Database::fetch(
            "SELECT u.contract_layout_json
             FROM users u
             INNER JOIN roles r ON r.id = u.role_id
             WHERE r.slug = 'administrator' AND u.contract_layout_json IS NOT NULL
             ORDER BY u.id ASC
             LIMIT 1"
        );
        if ($admin !== null) {
            $decoded = json_decode((string) $admin['contract_layout_json'], true);
            if (is_array($decoded)) {
                return self::normalizeLayout($decoded);
            }
        }

        return self::normalizeLayout([]);
    }

    /**
     * Store a field layout as the user's default for new contracts.
     *
     * @param array<string, array{x: float, y: float, w: float, align: string, size: float}> $layout
     */
    public static function rememberLayout(int $userId, array $layout): void
    {
        Database::update('users', [
            'contract_layout_json' => json_encode(
                self::normalizeLayout($layout),
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            ),
            'updated_at' => now(),
        ], 'id = ?', [$userId]);
    }

    /**
     * @return array<string, array{x: float, y: float, w: float, align: string, size: float}>
     */
    public static function layout(array $contract, bool $normalize = true): array
    {
        $stored = json_decode((string) ($contract['layout_json'] ?? 'null'), true);
        $layout = [];
        foreach (self::FIELDS as $key => $field) {
            $saved = is_array($stored) && isset($stored[$key]) && is_array($stored[$key]) ? $stored[$key] : [];
            $layout[$key] = [
                'x' => $normalize ? self::clamp(isset($saved['x']) ? (float) $saved['x'] : $field['x'], 0, 96) : (float) ($saved['x'] ?? $field['x']),
                'y' => $normalize ? self::clamp(isset($saved['y']) ? (float) $saved['y'] : $field['y'], 0, 98) : (float) ($saved['y'] ?? $field['y']),
                'w' => $normalize ? self::clamp(isset($saved['w']) ? (float) $saved['w'] : $field['w'], 5, 96) : (float) ($saved['w'] ?? $field['w']),
                'align' => in_array($key, self::NUMERIC_FIELDS, true)
                    ? 'right'
                    : (in_array(($saved['align'] ?? $field['align']), ['left', 'center', 'right'], true) ? ($saved['align'] ?? $field['align']) : $field['align']),
                'size' => $normalize ? self::clamp(isset($saved['size']) ? (float) $saved['size'] : $field['size'], 5, 24) : (float) ($saved['size'] ?? $field['size']),
            ];
        }
        return $layout;
    }

    /**
     * @param mixed $raw
     * @return array<string, string>
     */
    public static function normalizeData(mixed $raw): array
    {
        $input = is_array($raw) ? $raw : [];
        $data = [];
        foreach (array_keys(self::FIELDS) as $key) {
            $data[$key] = mb_substr(trim((string) ($input[$key] ?? '')), 0, 500);
        }
        return $data;
    }

    /**
     * @param mixed $raw
     * @return array<string, array{x: float, y: float, w: float, align: string, size: float}>
     */
    public static function normalizeLayout(mixed $raw): array
    {
        $input = is_array($raw) ? $raw : [];
        $layout = [];
        foreach (self::FIELDS as $key => $field) {
            $item = isset($input[$key]) && is_array($input[$key]) ? $input[$key] : [];
            $layout[$key] = [
                'x' => self::clamp((float) ($item['x'] ?? $field['x']), 0, 96),
                'y' => self::clamp((float) ($item['y'] ?? $field['y']), 0, 98),
                'w' => self::clamp((float) ($item['w'] ?? $field['w']), 5, 96),
                'align' => in_array($key, self::NUMERIC_FIELDS, true)
                    ? 'right'
                    : (in_array(($item['align'] ?? $field['align']), ['left', 'center', 'right'], true) ? ($item['align'] ?? $field['align']) : $field['align']),
                'size' => self::clamp((float) ($item['size'] ?? $field['size']), 5, 24),
            ];
        }
        return $layout;
    }

    /**
     * @param array<string, mixed> $customer
     */
    public static function addressFor(array $customer): string
    {
        $parts = array_filter([
            (string) ($customer['address_no'] ?? ''),
            (string) ($customer['address_building'] ?? ''),
            (string) ($customer['address_floor'] ?? ''),
            (string) ($customer['address_village'] ?? ''),
            trim((string) ($customer['address_moo'] ?? '')) !== '' ? 'Moo ' . $customer['address_moo'] : '',
            (string) ($customer['address_soi'] ?? ''),
            (string) ($customer['address_road'] ?? ''),
            (string) ($customer['address_sub_district'] ?? ''),
            (string) ($customer['address_district'] ?? ''),
            (string) ($customer['address_province'] ?? ''),
            (string) ($customer['address_postal_code'] ?? ''),
        ], static fn (string $part): bool => trim($part) !== '');

        return implode(' ', $parts);
    }

    /**
     * @param array<string, mixed> $customer
     */
    public static function productsFor(array $customer): string
    {
        $labels = is_array($customer['product_labels'] ?? null) ? $customer['product_labels'] : [];
        $details = is_array($customer['product_details'] ?? null) ? $customer['product_details'] : [];
        $parts = [];
        foreach ($labels as $index => $label) {
            if (trim((string) $label) === '') {
                continue;
            }
            $brandText = '';
            foreach ($details as $category => $value) {
                if ((int) $category === $index + 1 && trim((string) $value) !== '') {
                    $brandText = trim((string) $value);
                    break;
                }
            }
            $parts[] = $label . ($brandText !== '' ? ' (' . $brandText . ')' : '');
        }
        return implode('; ', $parts);
    }

    public static function backgroundDirectory(): string
    {
        return STORAGE_PATH . '/contracts/backgrounds';
    }

    private static function clamp(float $value, float $min, float $max): float
    {
        return max($min, min($max, $value));
    }
}
