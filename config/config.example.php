<?php

// Copy this file to config/config.php and fill in your database credentials.
// config/config.php itself is ignored by git, so secrets stay off GitHub.


declare(strict_types=1);

/**
 * Area Smart Reservation (ASM) — application configuration.
 *
 * Defaults match the local MariaDB instance provisioned for this project.
 * The database connection is configured in the `db` block below. Edit the
 * host, port, database name, username and password there for this deployment.
 * Environment variables can still override those values for isolated tests
 * or container deployments.
 */

$dbConfig = [
    'host' => '127.0.0.1',
    'port' => 3306,
    'name' => 'local_ASM',
    'user' => 'your-db-user',
    'pass' => 'your-db-password',
    'charset' => 'utf8mb4',
];

// Optional overrides for isolated test databases and deployment environments.
foreach ([
    'ASM_DB_HOST' => 'host',
    'ASM_DB_PORT' => 'port',
    'ASM_DB_NAME' => 'name',
    'ASM_DB_USER' => 'user',
    'ASM_DB_PASS' => 'pass',
    'ASM_DB_CHARSET' => 'charset',
] as $environmentName => $configKey) {
    $environmentValue = getenv($environmentName);
    if ($environmentValue !== false && $environmentValue !== '') {
        $dbConfig[$configKey] = $configKey === 'port' ? (int) $environmentValue : $environmentValue;
    }
}

return [
    'app' => [
        'name' => 'PowerASM',
        'short_name' => 'PowerASM',
        'version' => '1.17.3',
        'env' => getenv('ASM_ENV') ?: 'development',
        'debug' => filter_var(getenv('ASM_DEBUG') ?: '1', FILTER_VALIDATE_BOOL),
        'timezone' => getenv('ASM_TIMEZONE') ?: 'Asia/Bangkok',
        // Leave empty to auto-detect the web path the app is served from.
        'base_path' => getenv('ASM_BASE_PATH') ?: '',
    ],

    'db' => $dbConfig,

    'session' => [
        'name' => getenv('ASM_SESSION_NAME') ?: 'asm_session',
        'idle_minutes' => (int) (getenv('ASM_SESSION_IDLE') ?: 120),
        'absolute_hours' => (int) (getenv('ASM_SESSION_MAX') ?: 12),
        'cookie_secure' => filter_var(getenv('ASM_COOKIE_SECURE') ?: '0', FILTER_VALIDATE_BOOL),
    ],

    'security' => [
        'login_max_attempts' => (int) (getenv('ASM_LOGIN_MAX_ATTEMPTS') ?: 6),
        'login_window_minutes' => (int) (getenv('ASM_LOGIN_WINDOW') ?: 15),
        'password_min_length' => (int) (getenv('ASM_PASSWORD_MIN') ?: 8),
    ],

    'reservation' => [
        'min_minutes' => (int) (getenv('ASM_RESERVATION_MIN_MINUTES') ?: 15),
        'max_hours' => (int) (getenv('ASM_RESERVATION_MAX_HOURS') ?: 12),
        'advance_days' => (int) (getenv('ASM_RESERVATION_ADVANCE_DAYS') ?: 365),
        'checkin_early_minutes' => (int) (getenv('ASM_CHECKIN_EARLY') ?: 60),
        'code_prefix' => 'RSV',
    ],
];
