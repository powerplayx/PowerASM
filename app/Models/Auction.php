<?php

declare(strict_types=1);

namespace App\Models;

use App\Database;

/**
 * Lucky-draw auction rounds. Each round has selected floor-plan areas and a
 * checked-in customer list waiting on stage.
 */
final class Auction
{
    public const STATUSES = [
        'open' => 'Open',
        'closed' => 'Closed',
    ];

    private function __construct()
    {
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function all(): array
    {
        return Database::fetchAll(
            'SELECT a.*, u.full_name AS created_by_name,
                    (SELECT COUNT(*) FROM auction_areas aa WHERE aa.auction_id = a.id) AS area_count,
                    (SELECT COUNT(*) FROM auction_entries ae WHERE ae.auction_id = a.id) AS entry_count
             FROM auctions a
             INNER JOIN users u ON u.id = a.created_by
             ORDER BY a.created_at DESC, a.id DESC'
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function find(int $id): ?array
    {
        return Database::fetch(
            'SELECT a.*, u.full_name AS created_by_name,
                    (SELECT COUNT(*) FROM auction_areas aa WHERE aa.auction_id = a.id) AS area_count,
                    (SELECT COUNT(*) FROM auction_entries ae WHERE ae.auction_id = a.id) AS entry_count
             FROM auctions a
             INNER JOIN users u ON u.id = a.created_by
             WHERE a.id = ?
             LIMIT 1',
            [$id]
        );
    }

    /**
     * @param list<int> $shapeIds
     */
    public static function create(string $name, string $notes, array $shapeIds, int $floorplanId, int $userId): int
    {
        $name = trim($name);
        if ($name === '') {
            $name = 'Auction round ' . date('d M Y H:i');
        }

        return Database::transaction(function () use ($name, $notes, $shapeIds, $floorplanId, $userId): int {
            $code = '';
            for ($attempt = 0; $attempt < 5; $attempt++) {
                $code = 'AUC-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
                if ((int) Database::value('SELECT COUNT(*) FROM auctions WHERE code = ?', [$code]) === 0) {
                    break;
                }
            }

            $auctionId = Database::insert('auctions', [
                'code' => $code,
                'name' => mb_substr($name, 0, 150),
                'status' => 'open',
                'notes' => trim($notes) !== '' ? mb_substr(trim($notes), 0, 500) : null,
                'created_by' => $userId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            self::replaceAreas($auctionId, $shapeIds, $floorplanId);

            return $auctionId;
        });
    }

    /**
     * Replace this round's ready-area selection with the given shapes.
     *
     * @param list<int> $shapeIds
     */
    public static function syncAreas(int $auctionId, array $shapeIds, int $floorplanId): void
    {
        Database::transaction(function () use ($auctionId, $shapeIds, $floorplanId): void {
            self::replaceAreas($auctionId, $shapeIds, $floorplanId);
        });
    }

    /**
     * @param list<int> $shapeIds
     */
    private static function replaceAreas(int $auctionId, array $shapeIds, int $floorplanId): void
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $shapeIds), static fn (int $id): bool => $id > 0)));

        Database::delete('auction_areas', 'auction_id = ?', [$auctionId]);

        if ($ids === []) {
            return;
        }

        $placeholders = implode(', ', array_fill(0, count($ids), '?'));
        $rows = Database::fetchAll(
            'SELECT s.id, s.label, s.width_m, s.height_m, s.customer_registration_id,
                    cr.company_name_en, cr.company_name_th
             FROM floorplan_shapes s
             LEFT JOIN customer_registrations cr ON cr.id = s.customer_registration_id
             WHERE s.floorplan_id = ? AND s.id IN (' . $placeholders . ')
             ORDER BY s.label ASC',
            array_merge([$floorplanId], $ids)
        );

        foreach ($rows as $row) {
            $width = $row['width_m'] !== null ? (float) $row['width_m'] : null;
            $height = $row['height_m'] !== null ? (float) $row['height_m'] : null;
            $area = $width !== null && $height !== null && $width > 0 && $height > 0
                ? round($width * $height, 2)
                : null;
            $owner = trim((string) ($row['company_name_en'] ?: $row['company_name_th'] ?: ''));

            Database::insert('auction_areas', [
                'auction_id' => $auctionId,
                'shape_id' => (int) $row['id'],
                'label' => (string) $row['label'],
                'owner_customer_id' => $row['customer_registration_id'] !== null ? (int) $row['customer_registration_id'] : null,
                'owner_name' => $owner !== '' ? $owner : null,
                'width_m' => $width,
                'height_m' => $height,
                'area_m2' => $area,
                'created_at' => now(),
            ]);
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function areas(int $auctionId): array
    {
        return Database::fetchAll(
            'SELECT * FROM auction_areas WHERE auction_id = ? ORDER BY label ASC, id ASC',
            [$auctionId]
        );
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function entries(int $auctionId): array
    {
        return Database::fetchAll(
            'SELECT * FROM auction_entries WHERE auction_id = ? ORDER BY entered_at ASC, id ASC',
            [$auctionId]
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function customerByAuctionNo(string $auctionNo): ?array
    {
        $auctionNo = trim($auctionNo);
        if ($auctionNo === '') {
            return null;
        }

        return Database::fetch(
            'SELECT id, reg_no, auction_no, company_name_en, company_name_th, customer_type
             FROM customer_registrations
             WHERE TRIM(auction_no) = ?
             LIMIT 1',
            [$auctionNo]
        );
    }

    /**
     * Add a checked-in customer to the lucky-draw waiting list.
     *
     * @return array<string, mixed>
     */
    public static function addEntry(int $auctionId, string $auctionNo, int $userId): array
    {
        $auctionNo = trim($auctionNo);
        if ($auctionNo === '') {
            throw new \DomainException('Enter the customer Auction No.');
        }

        $customer = self::customerByAuctionNo($auctionNo);
        if ($customer === null) {
            throw new \DomainException('No customer registration has Auction No. "' . $auctionNo . '".');
        }

        $exists = (int) Database::value(
            'SELECT COUNT(*) FROM auction_entries WHERE auction_id = ? AND auction_no = ?',
            [$auctionId, $auctionNo]
        );
        if ($exists > 0) {
            throw new \DomainException('Auction No. "' . $auctionNo . '" is already on this auction list.');
        }

        $company = trim((string) ($customer['company_name_en'] ?: $customer['company_name_th'] ?: $customer['reg_no']));
        $entryId = Database::insert('auction_entries', [
            'auction_id' => $auctionId,
            'customer_registration_id' => (int) $customer['id'],
            'auction_no' => $auctionNo,
            'reg_no' => (string) $customer['reg_no'],
            'company_name' => mb_substr($company, 0, 190),
            'status' => 'waiting',
            'entered_by' => $userId,
            'entered_at' => now(),
        ]);

        return Database::fetch('SELECT * FROM auction_entries WHERE id = ? LIMIT 1', [$entryId]) ?? [];
    }

    public static function removeEntry(int $auctionId, int $entryId): void
    {
        Database::delete('auction_entries', 'id = ? AND auction_id = ?', [$entryId, $auctionId]);
    }

    public static function setStatus(int $auctionId, string $status): void
    {
        if (!isset(self::STATUSES[$status])) {
            throw new \DomainException('Unknown auction status.');
        }

        Database::update('auctions', ['status' => $status, 'updated_at' => now()], 'id = ?', [$auctionId]);
    }

    public static function remove(int $auctionId): void
    {
        Database::delete('auctions', 'id = ?', [$auctionId]);
    }
}
