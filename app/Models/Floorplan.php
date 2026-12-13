<?php

declare(strict_types=1);

namespace App\Models;

use App\Database;

/**
 * Floor plan map and the area shapes drawn over it.
 *
 * Shape points are stored as JSON pixel coordinates in the coordinate space of
 * the uploaded map image, so they stay aligned at any display size.
 */
final class Floorplan
{
    private function __construct()
    {
    }

    /**
     * The currently managed floor plan (the most recently updated one).
     *
     * @return array<string, mixed>|null
     */
    public static function current(): ?array
    {
        return Database::fetch(
            'SELECT fp.*, u.full_name AS created_by_name
             FROM floorplans fp
             LEFT JOIN users u ON u.id = fp.created_by
             ORDER BY fp.updated_at DESC, fp.id DESC
             LIMIT 1'
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function find(int $id): ?array
    {
        return Database::fetch('SELECT * FROM floorplans WHERE id = ? LIMIT 1', [$id]);
    }

    /**
     * @param array{name: string, image_path: string, image_width: int, image_height: int, width_m?: float|null, height_m?: float|null, px_per_meter?: float|null, calibration?: ?string, created_by: int} $data
     */
    public static function create(array $data): int
    {
        return Database::insert('floorplans', [
            'name' => $data['name'],
            'image_path' => $data['image_path'],
            'image_width' => (int) $data['image_width'],
            'image_height' => (int) $data['image_height'],
            'width_m' => $data['width_m'] ?? null,
            'height_m' => $data['height_m'] ?? null,
            'px_per_meter' => $data['px_per_meter'] ?? null,
            'calibration' => $data['calibration'] ?? null,
            'created_by' => (int) $data['created_by'],
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function update(int $id, array $data): void
    {
        $allowed = ['name', 'image_path', 'image_width', 'image_height', 'width_m', 'height_m', 'px_per_meter', 'calibration'];
        $changes = [];

        foreach ($allowed as $field) {
            if (array_key_exists($field, $data)) {
                $changes[$field] = $data[$field];
            }
        }

        $changes['updated_at'] = now();
        Database::update('floorplans', $changes, 'id = ?', [$id]);
    }

    public static function remove(int $id): void
    {
        Database::delete('floorplans', 'id = ?', [$id]);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function shapes(int $floorplanId): array
    {
        $rows = Database::fetchAll(
            'SELECT s.*, a.name AS area_name, a.code AS area_code, a.capacity AS area_capacity,
                    a.location AS area_location, a.opens_at AS area_opens, a.closes_at AS area_closes,
                    a.is_active AS area_active,
                    cr.reg_no AS renter_reg_no, cr.company_name_th AS renter_company_th,
                    cr.company_name_en AS renter_company_en, cr.auction_no AS renter_auction_no,
                    cr.customer_type AS renter_type, cr.source AS renter_source,
                    cr.logo_path AS renter_logo_path, cr.product_details AS renter_product_details,
                    EXISTS (
                        SELECT 1
                        FROM contract_areas ca
                        INNER JOIN contracts c ON c.id = ca.contract_id
                        WHERE ca.shape_id = s.id AND c.status <> \'cancelled\'
                    ) AS has_contract,
                    (SELECT a2.name FROM auction_areas aa2
                        INNER JOIN auctions a2 ON a2.id = aa2.auction_id
                        WHERE aa2.shape_id = s.id
                        ORDER BY a2.id DESC LIMIT 1) AS auction_round_name,
                    (SELECT a2.created_at FROM auction_areas aa2
                        INNER JOIN auctions a2 ON a2.id = aa2.auction_id
                        WHERE aa2.shape_id = s.id
                        ORDER BY a2.id DESC LIMIT 1) AS auction_round_created_at,
                    (SELECT a2.code FROM auction_areas aa2
                        INNER JOIN auctions a2 ON a2.id = aa2.auction_id
                        WHERE aa2.shape_id = s.id
                        ORDER BY a2.id DESC LIMIT 1) AS auction_round_code
             FROM floorplan_shapes s
             LEFT JOIN areas a ON a.id = s.area_id
             LEFT JOIN customer_registrations cr ON cr.id = s.customer_registration_id
             WHERE s.floorplan_id = ?
             ORDER BY s.id ASC',
            [$floorplanId]
        );

        foreach ($rows as &$row) {
            $row['renter_logo_url'] = self::renterLogoUrl($row);
        }
        unset($row);

        return $rows;
    }

    /**
     * Prefer the uploaded company logo, then the primary product-brand logo.
     *
     * @param array<string, mixed> $row
     */
    private static function renterLogoUrl(array $row): string
    {
        $renterId = (int) ($row['customer_registration_id'] ?? 0);
        if ($renterId <= 0) {
            return '';
        }

        if (trim((string) ($row['renter_logo_path'] ?? '')) !== '') {
            return url('customer-logo.php?id=' . $renterId);
        }

        $details = json_decode((string) ($row['renter_product_details'] ?? 'null'), true);
        if (is_array($details)) {
            foreach ($details as $brandText) {
                $brand = BrandLogo::find((string) $brandText);
                if ($brand !== null) {
                    return $brand['url'];
                }
            }
        }

        return '';
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function shape(int $id): ?array
    {
        return Database::fetch(
            'SELECT s.*, fp.image_width, fp.image_height
             FROM floorplan_shapes s
             INNER JOIN floorplans fp ON fp.id = s.floorplan_id
             WHERE s.id = ?
             LIMIT 1',
            [$id]
        );
    }

    /**
     * @param array{floorplan_id: int, area_id: ?int, customer_registration_id?: ?int, label: string, shape_type: string, points: string, width_m?: float|null, height_m?: float|null, color: string, notes: ?string} $data
     */
    public static function createShape(array $data): int
    {
        return Database::insert('floorplan_shapes', [
            'floorplan_id' => (int) $data['floorplan_id'],
            'area_id' => $data['area_id'],
            'customer_registration_id' => $data['customer_registration_id'] ?? null,
            'label' => $data['label'],
            'shape_type' => $data['shape_type'],
            'points' => $data['points'],
            'width_m' => $data['width_m'] ?? null,
            'height_m' => $data['height_m'] ?? null,
            'color' => $data['color'],
            'notes' => $data['notes'],
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Update metadata and optionally geometry in one write.
     *
     * @param array{area_id: ?int, customer_registration_id?: ?int, label: string, width_m?: float|null, height_m?: float|null, color: string, notes: ?string, points?: string} $data
     */
    public static function updateShape(int $id, array $data): void
    {
        $changes = [
            'area_id' => $data['area_id'],
            'customer_registration_id' => $data['customer_registration_id'] ?? null,
            'label' => $data['label'],
            'width_m' => $data['width_m'] ?? null,
            'height_m' => $data['height_m'] ?? null,
            'color' => $data['color'],
            'notes' => $data['notes'],
            'updated_at' => now(),
        ];

        if (isset($data['points'])) {
            $changes['points'] = $data['points'];
        }

        Database::update('floorplan_shapes', $changes, 'id = ?', [$id]);
    }

    /**
     * Persist a new position for an existing shape (geometry only).
     */
    public static function moveShape(int $id, string $points): void
    {
        Database::update('floorplan_shapes', [
            'points' => $points,
            'updated_at' => now(),
        ], 'id = ?', [$id]);
    }

    /**
     * Persist resized geometry, optionally keeping the stored metre
     * dimensions in sync with the new bounding box.
     */
    public static function resizeShape(int $id, string $points, ?float $widthM, ?float $heightM): void
    {
        $changes = [
            'points' => $points,
            'updated_at' => now(),
        ];

        if ($widthM !== null && $heightM !== null) {
            $changes['width_m'] = $widthM;
            $changes['height_m'] = $heightM;
        }

        Database::update('floorplan_shapes', $changes, 'id = ?', [$id]);
    }

    public static function deleteShape(int $id): void
    {
        Database::delete('floorplan_shapes', 'id = ?', [$id]);
    }

    /**
     * Scale every shape after the map image is replaced with different pixel
     * dimensions, keeping the overlays aligned.
     */
    public static function rescaleShapes(int $floorplanId, float $ratioX, float $ratioY): void
    {
        foreach (self::shapes($floorplanId) as $shape) {
            $points = json_decode((string) $shape['points'], true);
            if (!is_array($points)) {
                continue;
            }

            $scaled = [];
            foreach ($points as $point) {
                if (!is_array($point) || count($point) < 2 || !is_numeric($point[0]) || !is_numeric($point[1])) {
                    continue;
                }
                $scaled[] = [
                    round((float) $point[0] * $ratioX, 2),
                    round((float) $point[1] * $ratioY, 2),
                ];
            }

            if (count($scaled) < 3) {
                continue;
            }

            Database::update('floorplan_shapes', [
                'points' => json_encode($scaled, JSON_UNESCAPED_SLASHES),
                'updated_at' => now(),
            ], 'id = ?', [(int) $shape['id']]);
        }
    }
}
