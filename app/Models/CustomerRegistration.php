<?php

declare(strict_types=1);

namespace App\Models;

use App\Database;

/**
 * Exhibitor / customer registration records for the auction registration desk.
 */
final class CustomerRegistration
{
    public const TYPES = [
        'car' => 'Car',
        'motorcycle' => 'Motorcycle',
        'accessories' => 'Accessories',
        'vehicle' => 'Vehicle',
        'car_display' => 'Car display',
        'contractor' => 'Contractor',
        'other' => 'Other',
    ];

    /** Three-letter customer group code used in the registration number. */
    public const GROUP_CODES = [
        'car' => 'CAR',
        'motorcycle' => 'MTC',
        'accessories' => 'ACC',
        'vehicle' => 'VEH',
        'car_display' => 'CDP',
        'contractor' => 'CON',
        'other' => 'OTH',
    ];

    public const PRODUCT_CATEGORIES = [
        1 => 'Sedans, MPVs, SUVs, cross-over cars',
        2 => 'Pickup trucks, commercial vehicles',
        3 => 'Used cars',
        4 => 'Motorcycles',
        5 => 'Other vehicles',
        6 => 'Vehicle body builders',
        7 => 'Cars with audio system',
        8 => 'Scale model cars & souvenirs',
        9 => 'Tires, Mag wheels',
        10 => 'Shock absorbers, suspensions, brakes',
        11 => 'Batteries & distilled water',
        12 => 'Automotive parts',
        13 => 'Automotive accessory manufacturers & importers',
        14 => 'Automotive accessory shops / installers',
        15 => 'Engine performance gadgets',
        16 => 'Manufacturers & importers of vehicle roof products',
        17 => 'Anti-theft devices',
        18 => 'Tinted films & safety films',
        19 => 'Repair & maintenance tools',
        20 => 'Diesel & gasoline, oil & lubes, various additives',
        21 => 'Car waxes, rust proofing sealants',
        22 => 'Car perfumes',
        23 => 'Car & home audio importers',
        24 => 'Audio shops / installers',
        25 => 'Motorcycle accessory shops / installers',
        26 => 'Motorcycle accessory manufacturers & importers',
        27 => 'Financial, Banking, Insurance',
        28 => 'Cell phones, communication devices',
        29 => 'Outdoor / Camping Merchandise',
        30 => 'Vehicle importers / distributors',
        31 => 'Car care & detailing',
        32 => 'EV & charging systems',
        33 => 'Others (please specify)',
    ];

    private function __construct()
    {
    }

    /**
     * Build the editable database payload shared by create and update.
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private static function payload(array $data): array
    {
        $type = (string) $data['customer_type'];
        $groupCode = self::GROUP_CODES[$type] ?? 'OTH';

        return [
            'auction_no' => (string) $data['auction_no'],
            'customer_type' => $type,
            'customer_group_code' => $groupCode,
            'customer_type_other' => $data['customer_type_other'] ?? null,
            'company_name_th' => $data['company_name_th'] ?? null,
            'company_name_en' => $data['company_name_en'] ?? null,
            'logo_path' => $data['logo_path'] ?? null,
            'address_no' => $data['address_no'] ?? null,
            'address_building' => $data['address_building'] ?? null,
            'address_floor' => $data['address_floor'] ?? null,
            'address_village' => $data['address_village'] ?? null,
            'address_moo' => $data['address_moo'] ?? null,
            'address_soi' => $data['address_soi'] ?? null,
            'address_road' => $data['address_road'] ?? null,
            'address_sub_district' => $data['address_sub_district'] ?? null,
            'address_district' => $data['address_district'] ?? null,
            'address_province' => $data['address_province'] ?? null,
            'address_country' => $data['address_country'] ?? null,
            'address_postal_code' => $data['address_postal_code'] ?? null,
            'tel' => $data['tel'] ?? null,
            'fax' => $data['fax'] ?? null,
            'email' => $data['email'] ?? null,
            'website' => $data['website'] ?? null,
            'contact1_name' => $data['contact1_name'] ?? null,
            'contact1_position' => $data['contact1_position'] ?? null,
            'contact2_name' => $data['contact2_name'] ?? null,
            'contact2_position' => $data['contact2_position'] ?? null,
            'tax_id' => $data['tax_id'] ?? null,
            'customer_no' => $data['customer_no'] ?? null,
            'acc_company_name_th' => $data['acc_company_name_th'] ?? null,
            'acc_company_name_en' => $data['acc_company_name_en'] ?? null,
            'acc_address_no' => $data['acc_address_no'] ?? null,
            'acc_address_building' => $data['acc_address_building'] ?? null,
            'acc_address_floor' => $data['acc_address_floor'] ?? null,
            'acc_address_village' => $data['acc_address_village'] ?? null,
            'acc_address_moo' => $data['acc_address_moo'] ?? null,
            'acc_address_soi' => $data['acc_address_soi'] ?? null,
            'acc_address_road' => $data['acc_address_road'] ?? null,
            'acc_address_sub_district' => $data['acc_address_sub_district'] ?? null,
            'acc_address_district' => $data['acc_address_district'] ?? null,
            'acc_address_province' => $data['acc_address_province'] ?? null,
            'acc_address_country' => $data['acc_address_country'] ?? null,
            'acc_address_postal_code' => $data['acc_address_postal_code'] ?? null,
            'acc_tax_id' => $data['acc_tax_id'] ?? null,
            'acc_customer_no' => $data['acc_customer_no'] ?? null,
            'acc_contact_name' => $data['acc_contact_name'] ?? null,
            'acc_contact_position' => $data['acc_contact_position'] ?? null,
            'product_categories' => json_encode(array_values($data['product_categories'] ?? []), JSON_UNESCAPED_UNICODE),
            'product_details' => is_array($data['product_details'] ?? null) && $data['product_details'] !== []
                ? json_encode($data['product_details'], JSON_UNESCAPED_UNICODE)
                : null,
            'product_other' => $data['product_other'] ?? null,
            'salesperson' => $data['salesperson'] ?? null,
            'sales_contact' => $data['sales_contact'] ?? null,
            'sales_notes' => $data['sales_notes'] ?? null,
        ];
    }

    /**
     * @param array<string, mixed> $data
     * @return array{id: int, reg_no: string}
     */
    public static function create(array $data): array
    {
        $payload = self::payload($data);
        $payload['created_by'] = (int) $data['created_by'];

        // Insert under a temporary unique value first so the database
        // auto-increment ID can become the ID portion of the registration no.
        $payload['reg_no'] = 'PENDING-' . bin2hex(random_bytes(10));

        return Database::transaction(static function () use ($payload): array {
            $id = Database::insert('customer_registrations', $payload);
            $thaiYear = (int) date('Y') + 543;
            $yearPrefix = substr((string) $thaiYear, -2);
            $regNo = sprintf('%s-%d-%06d', $yearPrefix, random_int(0, 9), $id);

            Database::update('customer_registrations', [
                'reg_no' => $regNo,
            ], 'id = ?', [$id]);

            return ['id' => $id, 'reg_no' => $regNo];
        });
    }

    /**
     * Update an existing customer registration.
     *
     * @param array<string, mixed> $data
     */
    public static function update(int $id, array $data): void
    {
        $payload = self::payload($data);
        $payload['updated_at'] = now();

        Database::update('customer_registrations', $payload, 'id = ?', [$id]);
    }

    /**
     * Check whether an auction number is already used by another record.
     */
    public static function auctionExists(string $auctionNo, ?int $excludeId = null): bool
    {
        $auctionNo = trim($auctionNo);
        if ($auctionNo === '') {
            return false;
        }

        $sql = 'SELECT 1 FROM customer_registrations WHERE TRIM(auction_no) = ?';
        $params = [$auctionNo];
        if ($excludeId !== null && $excludeId > 0) {
            $sql .= ' AND id <> ?';
            $params[] = $excludeId;
        }

        return Database::value($sql, $params) !== null;
    }

    /**
     * Compact customer list for renter assignment dropdowns.
     *
     * @return list<array<string, mixed>>
     */
    public static function forSelect(): array
    {
        return Database::fetchAll(
            "SELECT id, reg_no, company_name_th, company_name_en, auction_no, customer_type
             FROM customer_registrations
             WHERE TRIM(auction_no) <> ''
             ORDER BY auction_no, reg_no, COALESCE(NULLIF(company_name_en, ''), company_name_th, reg_no), id"
        );
    }

    /**
     * All customer records for contract selection, including holding companies
     * that may not have an Auction No.
     *
     * @return list<array<string, mixed>>
     */
    public static function allForContractSelect(): array
    {
        return Database::fetchAll(
            "SELECT id, reg_no, company_name_th, company_name_en, auction_no, customer_type
             FROM customer_registrations
             ORDER BY COALESCE(NULLIF(company_name_en, ''), company_name_th, reg_no), id"
        );
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function recent(int $userId, bool $all, int $limit = 6): array
    {
        $limit = max(1, min(20, $limit));
        $sql = 'SELECT cr.*, u.full_name AS created_by_name
                FROM customer_registrations cr
                INNER JOIN users u ON u.id = cr.created_by';
        $params = [];

        if (!$all) {
            $sql .= ' WHERE cr.created_by = ?';
            $params[] = $userId;
        }

        $sql .= ' ORDER BY cr.created_at DESC, cr.id DESC LIMIT ' . $limit;

        return array_map([self::class, 'hydrate'], Database::fetchAll($sql, $params));
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function find(int $id): ?array
    {
        $row = Database::fetch(
            'SELECT cr.*, u.full_name AS created_by_name
             FROM customer_registrations cr
             INNER JOIN users u ON u.id = cr.created_by
             WHERE cr.id = ?
             LIMIT 1',
            [$id]
        );

        return $row === null ? null : self::hydrate($row);
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private static function hydrate(array $row): array
    {
        $products = json_decode((string) ($row['product_categories'] ?? '[]'), true);
        $details = json_decode((string) ($row['product_details'] ?? 'null'), true);

        $row['product_categories'] = is_array($products)
            ? array_values(array_filter(array_map('intval', $products)))
            : [];
        $row['product_labels'] = array_values(array_filter(array_map(
            static fn (int $category): ?string => self::PRODUCT_CATEGORIES[$category] ?? null,
            $row['product_categories']
        )));

        $normalizedDetails = [];
        if (is_array($details)) {
            foreach ($details as $category => $detail) {
                $category = (int) $category;
                $detail = trim((string) $detail);
                if ($category >= 1 && $category <= 33 && $detail !== '') {
                    $normalizedDetails[$category] = $detail;
                }
            }
        }
        $row['product_details'] = $normalizedDetails;
        $row['type_label'] = self::TYPES[(string) ($row['customer_type'] ?? '')]
            ?? (string) ($row['customer_type'] ?? 'Unknown');

        return $row;
    }

    /**
     * @param array{q?: string, type?: string, auction_only?: bool} $filters
     * @return array{rows: list<array<string, mixed>>, total: int, page: int, pages: int, per_page: int}
     */
    public static function paginate(array $filters, int $page, int $perPage = 20): array
    {
        $where = [];
        $params = [];

        $search = trim((string) ($filters['q'] ?? ''));
        if ($search !== '') {
            $like = '%' . $search . '%';
            $where[] = '(cr.reg_no LIKE ? OR cr.auction_no LIKE ? OR cr.company_name_th LIKE ?'
                . ' OR cr.company_name_en LIKE ? OR cr.customer_no LIKE ? OR cr.tax_id LIKE ?'
                . ' OR cr.contact1_name LIKE ? OR cr.email LIKE ?)';
            $params = array_merge($params, array_fill(0, 8, $like));
        }

        $type = trim((string) ($filters['type'] ?? ''));
        if ($type !== '' && isset(self::TYPES[$type])) {
            $where[] = 'cr.customer_type = ?';
            $params[] = $type;
        }

        if (!empty($filters['auction_only'])) {
            $where[] = "TRIM(cr.auction_no) <> ''";
        }

        $clause = $where === [] ? '' : ' WHERE ' . implode(' AND ', $where);
        $total = (int) Database::value('SELECT COUNT(*) FROM customer_registrations cr' . $clause, $params);
        $pages = max(1, (int) ceil($total / max(1, $perPage)));
        $page = min(max(1, $page), $pages);
        $offset = ($page - 1) * $perPage;

        $rows = Database::fetchAll(
            'SELECT cr.*, u.full_name AS created_by_name
             FROM customer_registrations cr
             INNER JOIN users u ON u.id = cr.created_by' . $clause
            . ' ORDER BY cr.created_at DESC, cr.id DESC'
            . ' LIMIT ' . (int) $perPage . ' OFFSET ' . (int) $offset,
            $params
        );

        return [
            'rows' => array_map([self::class, 'hydrate'], $rows),
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
            'per_page' => $perPage,
        ];
    }
}
