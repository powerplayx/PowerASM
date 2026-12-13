<?php

declare(strict_types=1);

namespace App;

/**
 * Per-session CSRF token used by every state-changing form and by the
 * X-CSRF-Token header for asynchronous requests.
 */
final class Csrf
{
    private const SESSION_KEY = '_csrf_token';

    private function __construct()
    {
    }

    public static function token(): string
    {
        if (PHP_SAPI === 'cli') {
            return '';
        }

        if (!isset($_SESSION[self::SESSION_KEY]) || !is_string($_SESSION[self::SESSION_KEY])) {
            self::rotate();
        }

        return (string) $_SESSION[self::SESSION_KEY];
    }

    public static function rotate(): void
    {
        if (PHP_SAPI === 'cli') {
            return;
        }
        $_SESSION[self::SESSION_KEY] = bin2hex(random_bytes(32));
    }

    public static function field(): string
    {
        return '<input type="hidden" name="_token" value="' . e(self::token()) . '">';
    }

    /**
     * Validate the submitted token or terminate the request with 419.
     */
    public static function verify(): void
    {
        $submitted = $_POST['_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        $submitted = is_string($submitted) ? $submitted : '';

        if ($submitted === '' || !hash_equals(self::token(), $submitted)) {
            $wantsJson = strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest'
                || str_contains(strtolower((string) ($_SERVER['HTTP_ACCEPT'] ?? '')), 'application/json');

            if ($wantsJson) {
                http_response_code(419);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode([
                    'ok' => false,
                    'message' => 'Your session expired. Reload the page and try again.',
                ]);
                exit;
            }

            http_response_code(419);
            $errorTitle = 'Session expired';
            $errorMessage = 'Your security token is missing or invalid. Please go back, reload the page and try again.';
            require VIEW_PATH . '/errors/419.php';
            exit;
        }
    }
}
