<?php

declare(strict_types=1);

namespace App\Models;

use App\Database;

final class User
{
    private function __construct()
    {
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function find(int $id): ?array
    {
        return Database::fetch(
            'SELECT u.*, r.slug AS role_slug, r.name AS role_name, r.priority AS role_priority
             FROM users u
             INNER JOIN roles r ON r.id = u.role_id
             WHERE u.id = ?
             LIMIT 1',
            [$id]
        );
    }

    /**
     * @param array<string, mixed> $filters
     * @return array{rows: list<array<string, mixed>>, total: int, page: int, pages: int, per_page: int}
     */
    public static function paginate(array $filters, int $page = 1, int $perPage = 12): array
    {
        $where = [];
        $params = [];

        $q = trim((string) ($filters['q'] ?? ''));
        if ($q !== '') {
            $like = '%' . addcslashes($q, '\\%_') . '%';
            $where[] = '(u.full_name LIKE ? OR u.username LIKE ? OR u.email LIKE ? OR u.department LIKE ?)';
            array_push($params, $like, $like, $like, $like);
        }

        $roleId = (int) ($filters['role_id'] ?? 0);
        if ($roleId > 0) {
            $where[] = 'u.role_id = ?';
            $params[] = $roleId;
        }

        $status = (string) ($filters['status'] ?? '');
        if ($status === 'active') {
            $where[] = 'u.is_active = 1';
        } elseif ($status === 'inactive') {
            $where[] = 'u.is_active = 0';
        }

        $clause = $where !== [] ? ' WHERE ' . implode(' AND ', $where) : '';

        $total = (int) Database::value('SELECT COUNT(*) FROM users u' . $clause, $params);
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min(max(1, $page), $pages);
        $offset = ($page - 1) * $perPage;

        $rows = Database::fetchAll(
            'SELECT u.*, r.slug AS role_slug, r.name AS role_name, r.priority AS role_priority
             FROM users u
             INNER JOIN roles r ON r.id = u.role_id'
            . $clause
            . ' ORDER BY r.priority DESC, u.full_name ASC'
            . ' LIMIT ' . (int) $perPage . ' OFFSET ' . (int) $offset,
            $params
        );

        return [
            'rows' => $rows,
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
            'per_page' => $perPage,
        ];
    }

    /**
     * @param array{role_id: int, full_name: string, username: string, email: string, phone?: ?string, department?: ?string, password: string, is_active?: bool} $data
     */
    public static function create(array $data): int
    {
        return Database::insert('users', [
            'role_id' => (int) $data['role_id'],
            'full_name' => trim((string) $data['full_name']),
            'username' => mb_strtolower(trim((string) $data['username'])),
            'email' => mb_strtolower(trim((string) $data['email'])),
            'phone' => self::nullable($data['phone'] ?? null),
            'department' => self::nullable($data['department'] ?? null),
            'password_hash' => password_hash((string) $data['password'], PASSWORD_ARGON2ID),
            'is_active' => !empty($data['is_active']) ? 1 : 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * @param array{role_id: int, full_name: string, username: string, email: string, phone?: ?string, department?: ?string, is_active?: bool} $data
     */
    public static function update(int $id, array $data): void
    {
        Database::update('users', [
            'role_id' => (int) $data['role_id'],
            'full_name' => trim((string) $data['full_name']),
            'username' => mb_strtolower(trim((string) $data['username'])),
            'email' => mb_strtolower(trim((string) $data['email'])),
            'phone' => self::nullable($data['phone'] ?? null),
            'department' => self::nullable($data['department'] ?? null),
            'is_active' => !empty($data['is_active']) ? 1 : 0,
            'updated_at' => now(),
        ], 'id = ?', [$id]);
    }

    /**
     * Update only the fields a user is allowed to change on their own profile.
     *
     * @param array{full_name: string, email: string, phone?: ?string, department?: ?string} $data
     */
    public static function updateProfile(int $id, array $data): void
    {
        Database::update('users', [
            'full_name' => trim((string) $data['full_name']),
            'email' => mb_strtolower(trim((string) $data['email'])),
            'phone' => self::nullable($data['phone'] ?? null),
            'department' => self::nullable($data['department'] ?? null),
            'updated_at' => now(),
        ], 'id = ?', [$id]);
    }

    public static function setPassword(int $id, string $password): void
    {
        Database::update('users', [
            'password_hash' => password_hash($password, PASSWORD_ARGON2ID),
            'updated_at' => now(),
        ], 'id = ?', [$id]);
    }

    public static function setActive(int $id, bool $active): void
    {
        Database::update('users', [
            'is_active' => $active ? 1 : 0,
            'updated_at' => now(),
        ], 'id = ?', [$id]);
    }

    public static function usernameTaken(string $username, ?int $exceptId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM users WHERE username = ?';
        $params = [mb_strtolower(trim($username))];

        if ($exceptId !== null) {
            $sql .= ' AND id <> ?';
            $params[] = $exceptId;
        }

        return (int) Database::value($sql, $params) > 0;
    }

    public static function emailTaken(string $email, ?int $exceptId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM users WHERE email = ?';
        $params = [mb_strtolower(trim($email))];

        if ($exceptId !== null) {
            $sql .= ' AND id <> ?';
            $params[] = $exceptId;
        }

        return (int) Database::value($sql, $params) > 0;
    }

    public static function countActive(): int
    {
        return (int) Database::value('SELECT COUNT(*) FROM users WHERE is_active = 1');
    }

    public static function countActiveAdmins(): int
    {
        return (int) Database::value(
            'SELECT COUNT(*) FROM users u INNER JOIN roles r ON r.id = u.role_id
             WHERE u.is_active = 1 AND r.slug = ?',
            ['administrator']
        );
    }

    private static function nullable(mixed $value): ?string
    {
        $value = trim((string) ($value ?? ''));

        return $value === '' ? null : $value;
    }
}
