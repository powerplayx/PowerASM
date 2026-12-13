<?php

declare(strict_types=1);

/**
 * Area Smart Reservation — application bootstrap.
 *
 * Loads configuration, registers the autoloader, hardens the session and
 * installs security headers. Every web entry point starts here.
 */

define('BASE_PATH', dirname(__DIR__));
define('APP_PATH', __DIR__);
define('VIEW_PATH', BASE_PATH . '/views');
define('STORAGE_PATH', BASE_PATH . '/storage');

$GLOBALS['asm_config'] = require BASE_PATH . '/config/config.php';

spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $relative = substr($class, strlen($prefix));
    $file = APP_PATH . '/' . str_replace('\\', '/', $relative) . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});

require APP_PATH . '/helpers.php';

date_default_timezone_set((string) config('app.timezone', 'Asia/Bangkok'));
mb_internal_encoding('UTF-8');

$debug = (bool) config('app.debug', false);
error_reporting(E_ALL);
ini_set('display_errors', $debug ? '1' : '0');
ini_set('log_errors', '1');

if (PHP_SAPI !== 'cli' && !headers_sent()) {
    header_remove('X-Powered-By');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: same-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    header(
        "Content-Security-Policy: default-src 'self'; img-src 'self' data:; "
        . "style-src 'self' 'unsafe-inline'; script-src 'self'; "
        . "base-uri 'self'; form-action 'self'; frame-ancestors 'none'"
    );
    header('Cross-Origin-Opener-Policy: same-origin');
}

if (PHP_SAPI !== 'cli') {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_trans_sid', '0');
    ini_set('session.cookie_httponly', '1');

    if (session_status() !== PHP_SESSION_ACTIVE) {
        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';

        session_name((string) config('session.name', 'asm_session'));
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => base_path() === '' ? '/' : base_path() . '/',
            'domain' => '',
            'secure' => ($isHttps || (bool) config('session.cookie_secure', false)) && PHP_SAPI !== 'cli',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }
}

set_exception_handler(static function (Throwable $e): void {
    error_log('[ASM] ' . $e::class . ': ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());

    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, $e::class . ': ' . $e->getMessage() . PHP_EOL);
        exit(1);
    }

    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=utf-8');
    }

    $debug = (bool) config('app.debug', false);
    $message = $debug
        ? $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine()
        : 'Something went wrong while processing your request. Please try again.';

    if (is_file(VIEW_PATH . '/errors/500.php')) {
        $errorDetail = $message;
        $showDetail = $debug;
        require VIEW_PATH . '/errors/500.php';
        return;
    }

    echo '<!doctype html><meta charset="utf-8"><title>Server error</title>'
        . '<h1>Server error</h1><p>' . htmlspecialchars($message, ENT_QUOTES, 'UTF-8') . '</p>';
});
