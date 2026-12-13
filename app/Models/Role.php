<?php

declare(strict_types=1);

namespace App\Models;

use App\Database;

/**
 * Roles form a strict priority ladder:
 * Administrator (40) > Manager (30) > Contract (25) > Register (20) > Viewer (10).
 */
final class Role
{
    /** @var list<array<string, mixed>>|null */
    private static ?array $cache = null;

    private function __construct()
    {
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function all(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }

        return self::$cache = Database::fetchAll(
            'SELECT r.*,
                    (SELECT COUNT(*) FROM users u WHERE u.role_id = r.id AND u.is_active = 1) AS active_users
             FROM roles r
             ORDER BY r.priority DESC, r.name ASC'
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function bySlug(string $slug): ?array
    {
        foreach (self::all() as $role) {
            if ((string) $role['slug'] === $slug) {
                return $role;
            }
        }

        return null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function find(int $id): ?array
    {
        foreach (self::all() as $role) {
            if ((int) $role['id'] === $id) {
                return $role;
            }
        }

        return null;
    }

    /**
     * Permission slugs grouped by role id.
     *
     * @return array<int, list<string>>
     */
    public static function permissionsByRole(): array
    {
        $rows = Database::fetchAll('SELECT role_id, permission FROM role_permissions');
        $map = [];

        foreach ($rows as $row) {
            $map[(int) $row['role_id']][] = (string) $row['permission'];
        }

        return $map;
    }

    /**
     * @return array<int, string>
     */
    public static function options(): array
    {
        $options = [];
        foreach (self::all() as $role) {
            $options[(int) $role['id']] = (string) $role['name'];
        }

        return $options;
    }
}
