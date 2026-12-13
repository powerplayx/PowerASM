<?php

declare(strict_types=1);

namespace App;

use App\Models\Role;

/**
 * Session authentication, login throttling and permission checks.
 */
final class Auth
{
    /** @var array<string, mixed>|null */
    private static ?array $user = null;

    private static bool $resolved = false;

    /** @var list<string>|null */
    private static ?array $permissions = null;

    private function __construct()
    {
    }

    /**
     * Verify credentials. Returns ['ok' => bool, 'message' => string, 'user' => ?array].
     *
     * @return array{ok: bool, message: string, user: ?array<string, mixed>}
     */
    public static function attempt(string $login, string $password, string $ip): array
    {
        $login = trim($login);
        $maxAttempts = max(1, (int) config('security.login_max_attempts', 6));
        $windowMinutes = max(1, (int) config('security.login_window_minutes', 15));
        $windowStart = date('Y-m-d H:i:s', time() - $windowMinutes * 60);

        $failedAttempts = (int) Database::value(
            'SELECT COUNT(*) FROM login_attempts
             WHERE success = 0 AND attempted_at >= ? AND (username = ? OR ip = ?)',
            [$windowStart, mb_substr($login, 0, 190), $ip]
        );

        if ($failedAttempts >= $maxAttempts) {
            $lastAttempt = Database::value(
                'SELECT MAX(attempted_at) FROM login_attempts
                 WHERE success = 0 AND attempted_at >= ? AND (username = ? OR ip = ?)',
                [$windowStart, mb_substr($login, 0, 190), $ip]
            );

            $retryAfter = $windowMinutes * 60;
            if (is_string($lastAttempt) && $lastAttempt !== '') {
                $retryAfter = max(1, $windowMinutes * 60 - (time() - (int) strtotime($lastAttempt)));
            }

            return [
                'ok' => false,
                'message' => sprintf(
                    'Too many failed sign-in attempts. Please try again in %d minute(s).',
                    max(1, (int) ceil($retryAfter / 60))
                ),
                'user' => null,
            ];
        }

        $user = Database::fetch(
            'SELECT u.*, r.slug AS role_slug, r.name AS role_name, r.priority AS role_priority
             FROM users u
             INNER JOIN roles r ON r.id = u.role_id
             WHERE u.username = ? OR u.email = ?
             LIMIT 1',
            [$login, $login]
        );

        // Always run a hash comparison to keep the timing uniform for unknown accounts.
        $hash = $user !== null
            ? (string) $user['password_hash']
            : password_hash('asm-placeholder-password', PASSWORD_ARGON2ID);

        $passwordValid = password_verify($password, $hash);
        $active = $user !== null && (int) $user['is_active'] === 1;

        self::recordAttempt($login, $ip, $passwordValid && $active);

        if ($user === null || !$passwordValid) {
            return [
                'ok' => false,
                'message' => 'The username or password you entered is incorrect.',
                'user' => null,
            ];
        }

        if (!$active) {
            return [
                'ok' => false,
                'message' => 'This account has been disabled. Contact an administrator.',
                'user' => null,
            ];
        }

        if (password_needs_rehash($hash, PASSWORD_ARGON2ID)) {
            Database::update(
                'users',
                ['password_hash' => password_hash($password, PASSWORD_ARGON2ID)],
                'id = ?',
                [(int) $user['id']]
            );
        }

        return ['ok' => true, 'message' => '', 'user' => $user];
    }

    /**
     * Start an authenticated session for the given user row.
     *
     * @param array<string, mixed> $user
     */
    public static function login(array $user): void
    {
        self::startSession();

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }

        $_SESSION = [];
        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['auth_time'] = time();
        $_SESSION['last_seen'] = time();

        Csrf::rotate();

        Database::update(
            'users',
            [
                'last_login_at' => now(),
                'last_login_ip' => client_ip(),
                'updated_at' => now(),
            ],
            'id = ?',
            [(int) $user['id']]
        );

        Audit::log(
            'auth.login',
            'Signed in from ' . client_ip(),
            'user',
            (int) $user['id'],
            (int) $user['id']
        );

        self::resetState();
    }

    public static function logout(bool $audit = true): void
    {
        $user = self::user();

        if ($audit && $user !== null) {
            Audit::log(
                'auth.logout',
                'Signed out',
                'user',
                (int) $user['id'],
                (int) $user['id']
            );
        }

        self::startSession();

        $_SESSION = [];

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }

        self::resetState();
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function user(): ?array
    {
        if (self::$resolved) {
            return self::$user;
        }

        self::$resolved = true;

        if (PHP_SAPI === 'cli' || session_status() !== PHP_SESSION_ACTIVE) {
            return null;
        }

        $userId = (int) ($_SESSION['user_id'] ?? 0);
        if ($userId <= 0) {
            return null;
        }

        $idleLimit = max(1, (int) config('session.idle_minutes', 120)) * 60;
        $absoluteLimit = max(1, (int) config('session.absolute_hours', 12)) * 3600;
        $lastSeen = (int) ($_SESSION['last_seen'] ?? 0);
        $authTime = (int) ($_SESSION['auth_time'] ?? 0);

        if ($lastSeen > 0 && time() - $lastSeen > $idleLimit) {
            self::expire('You were signed out after a period of inactivity. Please sign in again.');

            return null;
        }

        if ($authTime > 0 && time() - $authTime > $absoluteLimit) {
            self::expire('Your session reached its maximum age. Please sign in again.');

            return null;
        }

        $user = Database::fetch(
            'SELECT u.*, r.slug AS role_slug, r.name AS role_name, r.priority AS role_priority
             FROM users u
             INNER JOIN roles r ON r.id = u.role_id
             WHERE u.id = ?
             LIMIT 1',
            [$userId]
        );

        if ($user === null) {
            self::clearSessionAuth();
            $_SESSION['_auth_notice'] = 'Your session is no longer valid. Please sign in again.';

            return null;
        }

        if ((int) $user['is_active'] !== 1) {
            self::clearSessionAuth();
            $_SESSION['_auth_notice'] = 'This account has been disabled. Contact an administrator.';

            return null;
        }

        $_SESSION['last_seen'] = time();
        self::$user = $user;

        return $user;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function id(): ?int
    {
        $user = self::user();

        return $user !== null ? (int) $user['id'] : null;
    }

    /**
     * Role slug of the signed-in user (administrator, manager, register, viewer).
     */
    public static function role(): ?string
    {
        $user = self::user();

        return $user !== null ? (string) $user['role_slug'] : null;
    }

    public static function can(string $permission): bool
    {
        if (self::user() === null) {
            return false;
        }

        return in_array($permission, self::permissions(), true);
    }

    /**
     * True when the signed-in user's role priority is >= the given role's.
     */
    public static function atLeast(string $roleSlug): bool
    {
        $user = self::user();
        if ($user === null) {
            return false;
        }

        $target = Role::bySlug($roleSlug);
        if ($target === null) {
            return false;
        }

        return (int) $user['role_priority'] >= (int) $target['priority'];
    }

    public static function requireLogin(): void
    {
        if (self::check()) {
            return;
        }

        $notice = (string) ($_SESSION['_auth_notice'] ?? '');
        unset($_SESSION['_auth_notice']);

        flash('warning', $notice !== '' ? $notice : 'Please sign in to continue.');
        redirect('login.php?next=' . rawurlencode(current_url()));
    }

    public static function requirePermission(string $permission): void
    {
        if (!self::check()) {
            self::requireLogin();
        }

        if (!self::can($permission)) {
            forbidden();
        }
    }

    /**
     * Require a minimum role in the priority ladder.
     */
    public static function requireRole(string $roleSlug): void
    {
        if (!self::check()) {
            self::requireLogin();
        }

        if (!self::atLeast($roleSlug)) {
            forbidden();
        }
    }

    /**
     * @return list<string>
     */
    private static function permissions(): array
    {
        if (self::$permissions !== null) {
            return self::$permissions;
        }

        $user = self::user();
        if ($user === null) {
            return self::$permissions = [];
        }

        $rows = Database::fetchAll(
            'SELECT permission FROM role_permissions WHERE role_id = ?',
            [(int) $user['role_id']]
        );

        return self::$permissions = array_values(array_map(
            static fn (array $row): string => (string) $row['permission'],
            $rows
        ));
    }

    private static function recordAttempt(string $login, string $ip, bool $success): void
    {
        try {
            Database::insert('login_attempts', [
                'username' => mb_substr($login, 0, 190),
                'ip' => $ip,
                'success' => $success ? 1 : 0,
                'attempted_at' => now(),
            ]);

            // Opportunistic clean-up keeps the table small.
            if (random_int(1, 25) === 1) {
                Database::delete('login_attempts', 'attempted_at < ?', [
                    date('Y-m-d H:i:s', time() - 86400),
                ]);
            }
        } catch (\Throwable $e) {
            error_log('[ASM] login attempt log failed: ' . $e->getMessage());
        }
    }

    private static function expire(string $message): void
    {
        self::clearSessionAuth();
        $_SESSION['_auth_notice'] = $message;
        self::resetState();
    }

    private static function clearSessionAuth(): void
    {
        unset($_SESSION['user_id'], $_SESSION['auth_time'], $_SESSION['last_seen']);
    }

    private static function startSession(): void
    {
        if (PHP_SAPI !== 'cli' && session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
    }

    private static function resetState(): void
    {
        self::$user = null;
        self::$resolved = false;
        self::$permissions = null;
    }
}
