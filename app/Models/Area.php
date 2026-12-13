<?php

declare(strict_types=1);

namespace App\Models;

use App\Database;

final class Area
{
    private function __construct()
    {
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function all(): array
    {
        return Database::fetchAll(
            "SELECT a.*,
                    (SELECT COUNT(*) FROM reservations r
                     WHERE r.area_id = a.id
                       AND r.status IN ('pending','approved','checked_in')
                       AND r.starts_at >= NOW()) AS upcoming_count
             FROM areas a
             ORDER BY a.is_active DESC, a.name ASC"
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function find(int $id): ?array
    {
        return Database::fetch(
            'SELECT a.*,
                    (SELECT COUNT(*) FROM reservations r
                     WHERE r.area_id = a.id
                       AND r.status IN (\'pending\',\'approved\',\'checked_in\')
                       AND r.starts_at >= NOW()) AS upcoming_count
             FROM areas a
             WHERE a.id = ?
             LIMIT 1',
            [$id]
        );
    }

    /**
     * @return array<int, string>
     */
    public static function options(bool $activeOnly = true): array
    {
        $sql = 'SELECT id, name, code FROM areas';
        if ($activeOnly) {
            $sql .= ' WHERE is_active = 1';
        }
        $sql .= ' ORDER BY name ASC';

        $options = [];
        foreach (Database::fetchAll($sql) as $area) {
            $options[(int) $area['id']] = $area['name'] . ' (' . $area['code'] . ')';
        }

        return $options;
    }

    /**
     * @param array{name: string, code: string, location?: ?string, description?: ?string, capacity: int, opens_at: string, closes_at: string, color: string, is_active?: bool} $data
     */
    public static function create(array $data): int
    {
        return Database::insert('areas', [
            'code' => mb_strtoupper(trim((string) $data['code'])),
            'name' => trim((string) $data['name']),
            'location' => self::nullable($data['location'] ?? null),
            'description' => self::nullable($data['description'] ?? null),
            'capacity' => (int) $data['capacity'],
            'opens_at' => self::time($data['opens_at']),
            'closes_at' => self::time($data['closes_at']),
            'color' => (string) $data['color'],
            'is_active' => !empty($data['is_active']) ? 1 : 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * @param array{name: string, code: string, location?: ?string, description?: ?string, capacity: int, opens_at: string, closes_at: string, color: string, is_active?: bool} $data
     */
    public static function update(int $id, array $data): void
    {
        Database::update('areas', [
            'code' => mb_strtoupper(trim((string) $data['code'])),
            'name' => trim((string) $data['name']),
            'location' => self::nullable($data['location'] ?? null),
            'description' => self::nullable($data['description'] ?? null),
            'capacity' => (int) $data['capacity'],
            'opens_at' => self::time($data['opens_at']),
            'closes_at' => self::time($data['closes_at']),
            'color' => (string) $data['color'],
            'is_active' => !empty($data['is_active']) ? 1 : 0,
            'updated_at' => now(),
        ], 'id = ?', [$id]);
    }

    public static function setActive(int $id, bool $active): void
    {
        Database::update('areas', [
            'is_active' => $active ? 1 : 0,
            'updated_at' => now(),
        ], 'id = ?', [$id]);
    }

    public static function codeTaken(string $code, ?int $exceptId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM areas WHERE code = ?';
        $params = [mb_strtoupper(trim($code))];

        if ($exceptId !== null) {
            $sql .= ' AND id <> ?';
            $params[] = $exceptId;
        }

        return (int) Database::value($sql, $params) > 0;
    }

    public static function countActive(): int
    {
        return (int) Database::value('SELECT COUNT(*) FROM areas WHERE is_active = 1');
    }

    public static function upcomingTotal(): int
    {
        return (int) Database::value(
            "SELECT COUNT(*) FROM reservations
             WHERE status IN ('pending','approved','checked_in') AND ends_at >= NOW()"
        );
    }

    private static function nullable(mixed $value): ?string
    {
        $value = trim((string) ($value ?? ''));

        return $value === '' ? null : $value;
    }

    private static function time(mixed $value): string
    {
        $value = (string) ($value ?? '');
        if (preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $value) === 1) {
            return $value . ':00';
        }

        return $value;
    }
}
